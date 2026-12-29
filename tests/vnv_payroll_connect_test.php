<?php
declare(strict_types=1);

use App\Services\VnvPayrollConnect as Connect;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

// Offline only: both database and HTTP are replaced before loading the application.
final class PayrollConnectDb
{
    public static PDO $pdo;
    private PDOStatement $statement;

    public function query(string $sql): void
    {
        $this->statement = self::$pdo->prepare(strtr($sql, [
            'UTC_TIMESTAMP()'=>'CURRENT_TIMESTAMP',
            'ON DUPLICATE KEY UPDATE user_id=user_id'=>'ON CONFLICT DO NOTHING',
        ]));
    }
    public function bind(string $name, mixed $value): void { $this->statement->bindValue($name, $value); }
    public function execute(): void { $this->statement->execute(); }
    public function fetchOne(): object|false { $this->execute(); return $this->statement->fetch(PDO::FETCH_OBJ); }
    public function fetchAll(): array { $this->execute(); return $this->statement->fetchAll(PDO::FETCH_OBJ); }
}
final class PayrollConnectProviders
{
    public function getById(int $id, int $owner): ?object
    {
        $query = PayrollConnectDb::$pdo->prepare('SELECT * FROM payment_providers_credentials WHERE id=? AND id_owner=?');
        $query->execute([$id,$owner]);
        return $query->fetch(PDO::FETCH_OBJ) ?: null;
    }
}
final class PayrollConnectLogin
{
    public static ?object $session = null;
    public static function getSession(): ?object { return self::$session; }
}
class_alias(PayrollConnectDb::class, App\Repositories\Connection::class);
class_alias(PayrollConnectProviders::class, App\Repositories\PaymentProvidersRepository::class);
class_alias(PayrollConnectLogin::class, App\Services\LoginService::class);
require dirname(__DIR__) . '/vendor/autoload.php';
final class PayrollConnectHttp implements ClientInterface
{
    public string $platform = 'acct_platform';
    public array $accounts = [];
    public array $keys = [];
    public int $links = 0;
    public bool $lost = false;
    public string $url = 'https://connect.stripe.com/fixture';

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1'): array
    {
        if ($method === 'get' && $absUrl === 'https://api.stripe.com/v1/account') {
            $data = ['id'=>$this->platform,'object'=>'account'];
        } elseif ($method === 'post' && $absUrl === 'https://api.stripe.com/v1/accounts') {
            if ($params['type'] !== 'express' || !$params['capabilities']['transfers']['requested']) {
                throw new LogicException('Invalid account configuration.');
            }
            $key = preg_grep('/^Idempotency-Key: /i', $headers);
            if (count($key) !== 1) throw new LogicException('Missing idempotency key.');
            $id = $this->keys[reset($key)] ??= 'acct_test' . (count($this->keys) + 1);
            $data = $this->accounts[$id] ??= [
                'id'=>$id, 'object'=>'account', 'type'=>'express', 'metadata'=>$params['metadata'],
                'capabilities'=>['transfers'=>'pending'], 'payouts_enabled'=>false,
                'requirements'=>['disabled_reason'=>'requirements.past_due', 'currently_due'=>['test']],
            ];
            if ($this->lost) throw new RuntimeException('Simulated lost response.');
        } elseif ($method === 'get' && str_starts_with($absUrl, 'https://api.stripe.com/v1/accounts/')) {
            $data = $this->accounts[basename($absUrl)] ?? throw new RuntimeException('Unknown recipient.');
        } elseif ($method === 'post' && $absUrl === 'https://api.stripe.com/v1/account_links') {
            if (!isset($this->accounts[$params['account']]) || $params['type'] !== 'account_onboarding'
                || $params['return_url'] !== 'https://vnvevents.com/' . Connect::PATH
                || $params['refresh_url'] !== $params['return_url'].'?refresh=1') {
                throw new LogicException('Unexpected account link parameters.');
            }
            $this->links++;
            $data = ['object'=>'account_link','url'=>$this->url];
        } else {
            throw new LogicException('Unexpected request.');
        }
        return [json_encode($data, JSON_THROW_ON_ERROR), 200, []];
    }
}
$http = new PayrollConnectHttp();
ApiRequestor::setHttpClient($http);
$_ENV = ['SITE_KEY'=>'vnvevents','VNV_EVENTS_OWNER_ID'=>'2'];
$_SESSION = ['vnv_credentials_verified_for'=>7, 'current_institution_id'=>20];
PayrollConnectLogin::$session = new class {
    public int $level = 4;
    public function getId(): string { return '7'; }
    public function getIsActive(): int { return 1; }
    public function getLevel(): int { return $this->level; }
};
$db = PayrollConnectDb::$pdo = new PDO('sqlite::memory:');
$db->exec("CREATE TABLE users(id INT,id_owner INT,level INT,is_active INT);
    CREATE TABLE user_institutions(user_id INT,institution_id INT,secondary_institution_id INT,is_active INT);
    CREATE TABLE institution_profile(id INT,id_owner INT);
    CREATE TABLE payment_providers_credentials(id INT,id_owner INT,provider_type TEXT,environment TEXT,
        is_verified INT, site_key TEXT,currency TEXT,api_key TEXT);
    CREATE TABLE vnv_payroll_platform(owner_id INT,provider_id INT,platform_id TEXT);
    CREATE TABLE vnv_payroll_recipients(owner_id INT,user_id INT,platform_id TEXT,account_id TEXT UNIQUE,
        created_at TEXT, PRIMARY KEY(owner_id,user_id));
    INSERT INTO users VALUES (7,2,4,1);
    INSERT INTO institution_profile VALUES (20,2),(21,9);
    INSERT INTO user_institutions VALUES (7,20,NULL,1),(7,21,NULL,1);
    INSERT INTO payment_providers_credentials VALUES (3,2,'stripe','production',1,NULL,'USD','sk_live_fixture_only');
    INSERT INTO vnv_payroll_platform VALUES (2,3,'acct_platform');");
$checks = 0;
$check = static function (bool $pass, string $message) use (&$checks): void {
    if (!$pass) throw new LogicException($message);
    $checks++;
};
$reject = static function (callable $operation) use ($check): void {
    try { $operation(); } catch (DomainException|RuntimeException $e) { $check(true, 'Rejected'); return; }
    throw new LogicException('Unexpected success.');
};
$check(Connect::status()==='new' && Connect::recipient(7,true)===null, 'No implicit account.');
$_SESSION['current_institution_id']=21;
$reject(fn()=>Connect::onboarding());
$_SESSION['current_institution_id']=20;
unset($_SESSION['vnv_credentials_verified_for']);
$reject(fn()=>Connect::onboarding());
$_SESSION['vnv_credentials_verified_for']=7;
PayrollConnectLogin::$session->level=5;
$reject(fn()=>Connect::onboarding());
PayrollConnectLogin::$session->level=4;
$_ENV['SITE_KEY']='another';
$reject(fn()=>Connect::onboarding());
$_ENV['SITE_KEY']='vnvevents';
$db->exec("UPDATE payment_providers_credentials SET is_verified=0");
$reject(fn()=>Connect::platform());
$db->exec("UPDATE payment_providers_credentials SET is_verified=1;
    INSERT INTO payment_providers_credentials SELECT 4,id_owner,provider_type,environment,is_verified,site_key,currency,api_key
        FROM payment_providers_credentials WHERE id=3");
$reject(fn()=>Connect::platform());
$db->exec('DELETE FROM payment_providers_credentials WHERE id=4');
$http->platform='acct_wrong';
$reject(fn()=>Connect::platform());
$http->platform='acct_platform';
$check(!$http->keys && !$http->links, 'No external creation on rejection.');
$http->lost=true;
$reject(fn()=>Connect::onboarding());
$check(Connect::recipient(7,true)===null && Connect::status()==='continue', 'Unknown outcomes cannot receive payment.');
$http->lost=false;
$check(Connect::onboarding()===$http->url && Connect::onboarding()===$http->url, 'Onboarding links.');
$check(count($http->keys)===1 && $http->links===2, 'One recipient after retry; fresh links.');
$id=Connect::recipient(7);
$check($id==='acct_test1' && Connect::recipient(7,true)===null, 'Pending transfers are blocked.');
$http->accounts[$id]['capabilities']['transfers']='active';
$check(Connect::recipient(7,true)===null, 'Disabled payouts blocked.');
$http->accounts[$id]['payouts_enabled']=true;
$check(Connect::recipient(7,true)===null, 'Disabled reason blocked.');
$http->accounts[$id]['requirements']['disabled_reason']=null;
$check(Connect::status()==='ready' && Connect::recipient(7,true)===$id, 'Ready after verification.');
$reject(fn()=>Connect::onboarding());
$http->accounts[$id]['metadata']['vnv_payroll_user']='8';
$reject(fn()=>Connect::recipient(7,true));
$http->accounts[$id]['metadata']['vnv_payroll_user']='7';
$db->exec("UPDATE vnv_payroll_recipients SET platform_id='acct_wrong'");
$reject(fn()=>Connect::onboarding());
$db->exec("UPDATE vnv_payroll_recipients SET platform_id='acct_platform'");
$http->accounts[$id]['payouts_enabled']=false;
$http->url='https://connect.stripe.com.example.test/not-stripe';
$reject(fn()=>Connect::onboarding());
$db->exec('DELETE FROM vnv_payroll_recipients');
$http->lost=true;
$reject(fn()=>Connect::onboarding());
$db->exec("UPDATE vnv_payroll_recipients SET created_at=datetime('now','-24 hours')");
$http->lost=false;
$reject(fn()=>Connect::onboarding());
$check(count($http->keys)===1, 'Stale uncertain creation cannot be retried.');

$root = dirname(__DIR__) . '/src/views';
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['templates/base.admin.twig'=>'{% block body %}{% endblock %}']),
    new Twig\Loader\FilesystemLoader($root),
]), ['strict_variables'=>true]);
$twig->addFunction(new Twig\TwigFunction('path', static fn($url)=>'/'.$url));
foreach (['new','continue','ready','review','unavailable'] as $status) {
    $html = $twig->render('panel/level4/planner-hub/team/payroll/pending/index.twig',[
        'status'=>$status,'hours'=>[],'csrf'=>'fixture','failed'=>false,'refresh'=>true,'hoursUnavailable'=>false,
    ]);
    $check(str_contains($html,'team/payroll/paid') && !str_contains($html,'acct_')
        && (str_contains($html,'method="post"') === in_array($status,['new','continue'],true)), 'Non-sensitive setup status.');
}
echo "PASS: $checks isolated payroll onboarding checks. No external connections.\n";
