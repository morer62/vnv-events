<?php
declare(strict_types=1);

use App\Entity\User;
use App\Services\LoginService;
use App\Services\VnvPayrollController;
use App\Repositories\Connection;

if (PHP_SAPI !== 'cli') exit(1);
// Run the actual GET controllers without a server, private data or external services.
require dirname(__DIR__).'/vendor/autoload.php';
$_ENV = ['SITE_KEY'=>'vnvevents','VNV_EVENTS_OWNER_ID'=>'2','APP_URL'=>'https://example.test'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = $_POST = $_COOKIE = [];
class PendingTestConnection {
    public static PDO $db;
    private PDOStatement $statement;
    public function query(string $sql): void { $this->statement = self::$db->prepare($sql); }
    public function bind($name, $value, $type = null): void {
        $this->statement->bindValue($name, $value, $type ?? (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR));
    }
    public function fetchAll(): array {
        $this->statement->execute();
        return $this->statement->fetchAll(PDO::FETCH_OBJ);
    }
    public function fetchOne(): object|false { return $this->fetchAll()[0] ?? false; }
}
class PendingTestView {
    public static array $data;
    public static string $html = '';
    public static function render(string $path, array $data): string {
        self::$data = $data;
        $twig = new Twig\Environment(new Twig\Loader\ArrayLoader([
            'templates/base.admin.twig'=>'{% block body %}{% endblock %}',
            'templates/macros.twig'=>'{% macro breadcrumb2() %}{% endmacro %}',
            'pending'=>file_get_contents($path),
        ]));
        $twig->addFunction(new Twig\TwigFunction('path', static fn($path, $params=[])=>$path.'?'.http_build_query($params)));
        self::$html = $twig->render('pending', $data);
        return '';
    }
}
class_alias(PendingTestConnection::class, Connection::class);
class_alias(PendingTestView::class, App\Utils\TemplateResponse::class);
$pdo = PendingTestConnection::$db = new PDO('sqlite::memory:');
$pdo->sqliteCreateFunction('CONCAT', static fn(...$parts)=>implode('', $parts));
$pdo->sqliteCreateFunction('FIND_IN_SET', static fn($id,$ids)=>in_array($id,explode(',',(string)$ids)) ? 1 : 0);
$pdo->exec("CREATE TABLE users (id INT,name TEXT,email TEXT,level INT,is_active INT,id_owner INT,hourly_rate TEXT);
CREATE TABLE institution_profile (id INT,id_owner INT,logo_path TEXT);
CREATE TABLE user_institutions (user_id INT,institution_id INT,secondary_institution_id INT,is_active INT,hourly_rate REAL);
CREATE TABLE user_feature_permissions (id_user INT,feature_slug TEXT);
CREATE TABLE payroll_hours (id INT,id_user INT,id_owner INT,start_time TEXT,end_time TEXT,is_paid INT);
CREATE TABLE payroll_payments (id INT,hours_ids TEXT,paid_at TEXT,proof_url TEXT);
INSERT INTO users VALUES (2,'Admin','admin@example.test',1,1,2,NULL),(4,'Staff','staff@example.test',4,1,2,'invalid'),
    (5,'Manager','manager@example.test',4,1,2,NULL),(6,'Other','other@example.test',4,1,7,NULL);
INSERT INTO institution_profile VALUES (12,2,NULL),(17,7,NULL);
INSERT INTO user_institutions VALUES (4,12,NULL,1,20),(5,17,12,1,40),(6,17,NULL,1,30);
INSERT INTO user_feature_permissions VALUES (5,'payroll');
INSERT INTO payroll_hours VALUES (1,4,2,'2026-01-01 08:00:00','2026-01-01 09:15:00',0),
    (2,4,2,'2026-01-01 08:00:00','2026-01-01 09:15:00',1),(3,6,7,'2026-01-01 08:00:00','2026-01-01 09:15:00',0)");
$actor = static fn(int $id,int $level,?int $owner=2)=>new User($id,'Test','','test@example.test','',null,1,null,$level,null,$owner,[],0,'','1');
$admin = $actor(2,1);
$manager = $actor(5,4);
$checks = 0;
$check = static function(bool $pass,string $message) use (&$checks): void {
    if (!$pass) throw new LogicException($message);
    ++$checks;
};
$get = static function(User $actor, bool $verified = true) use ($check): array {
    $_SESSION = $verified ? ['vnv_credentials_verified_for'=>$actor->getId()] : [];
    LoginService::setSession($actor);
    PendingTestView::$data = [];
    http_response_code(200);
    ob_start();
    require dirname(__DIR__).'/src/views/panel/level'.$actor->getLevel().'/planner-hub/management/payroll/pending/index.php';
    $output = ob_get_clean();
    $check(http_response_code() === ($verified ? 200 : 401), 'Expected access status');
    if (!$verified) {
        $check(str_contains($output,'logout') && !PendingTestView::$data, 'Only a sign-in prompt');
    }
    return PendingTestView::$data;
};
foreach ([$admin,$manager] as $user) {
    $get($user,false);
    $data = $get($user);
    $check(count($data['records']) === 1 && $data['records'][0]['user_id'] === 4, 'Pending only, correct owner');
    $check($data['records'][0]['total_payment'] === 25.0, 'Institution rate only');
    $check($data['approvalUnavailable'] && !$data['allEmployees'], 'No actions when authorization lookup fails');
    $html = PendingTestView::$html;
    $_GET = ['id'=>4];
    require dirname(__DIR__).'/src/views/panel/level'.$user->getLevel().'/planner-hub/management/payroll/pending/details/index.php';
    $_GET = [];
    $detail = PendingTestView::$data;
    $check(!$detail['canApprove'] && $detail['approvalUnavailable'] && !$detail['recipientReady'], 'Details fail closed');
    $check($detail['total_amount'] === 25.0 && str_contains(PendingTestView::$html, 'temporarily unavailable'), 'View details');
    $check(!$detail['hasCard'] && !$detail['cards'], 'No legacy card data');
    $check(str_contains($html, 'staff@example.test') && str_contains($html, '$25.00')
        && str_contains($html, 'temporarily unavailable') && !str_contains($html, 'Allow approvals')
        && !str_contains($html, 'other@example.test'), 'Read-only HTML with a warning');
}
$pdo->exec('CREATE TABLE vnv_payroll_approvers (owner_id INT,user_id INT,enabled INT)');
$data = $get($admin);
$check(count($data['approvers']) === 1 && count($data['allEmployees']) === 2, 'Admin can see eligible staff');
$check(str_contains(PendingTestView::$html, 'Allow approvals'), 'Administrator controls restored');
$pdo->exec("INSERT INTO users VALUES (8,'Office','office@example.test',1,1,2,NULL)");
$office = $actor(8,1);
$get($office,false);
$listed = $get($office);
$check($listed['vnv'] && count($listed['records']) === 1 && $listed['records'][0]['user_id'] === 4, 'Level 1 uses business owner, not login ID');
$check(!$listed['canManageApprovers'] && !$listed['allEmployees'] && !$listed['approvers']
    && !str_contains(PendingTestView::$html,'Allow approvals'), 'No authority granted by listing access');
$_GET = ['id'=>4];
require dirname(__DIR__).'/src/views/panel/level1/planner-hub/management/payroll/pending/details/index.php';
$_GET = [];
$check(!PendingTestView::$data['canApprove'] && PendingTestView::$data['total_amount'] === 25.0, 'Read-only details');
$db = new Connection();
$pdo->exec('UPDATE users SET id_owner=7 WHERE id=8');
$check(VnvPayrollController::pendingAccess($office,12,false,$db) === 403, 'Owner mismatch in database');
$pdo->exec('UPDATE users SET id_owner=2,is_active=0 WHERE id=8');
$check(VnvPayrollController::pendingAccess($office,12,false,$db) === 403, 'Inactive administrator');
$get($actor(2,1,null));
$check(str_contains(PendingTestView::$html,'Allow approvals'), 'Owner with no parent account');
$data = $get($manager);
$check(!$data['allEmployees'] && !$data['approvalUnavailable'], 'Read-only without approval grant');
$pdo->exec('INSERT INTO vnv_payroll_approvers VALUES (2,5,1)');
$data = $get($manager);
$check(array_column($data['allEmployees'],'id') === [4], 'Cannot approve own pay');
$db = new Connection();
$check(VnvPayrollController::pendingAccess($manager,17,true,$db) === 403, 'Wrong institution');
$pdo->exec('UPDATE user_institutions SET secondary_institution_id=NULL WHERE user_id=5');
$_SESSION = ['vnv_credentials_verified_for'=>5];
LoginService::setSession($manager);
PendingTestView::$data = [];
ob_start();
require dirname(__DIR__).'/src/views/panel/level4/planner-hub/management/payroll/pending/index.php';
ob_end_clean();
$check(http_response_code() === 403 && !PendingTestView::$data && !isset($_SESSION['current_institution_id']), 'No fallback to another employer');
$pdo->exec('UPDATE user_institutions SET secondary_institution_id=12 WHERE user_id=5');
$pdo->exec('INSERT INTO user_institutions VALUES (5,17,NULL,1,10)');
$check(VnvPayrollController::soleInstitution($manager,$db) === 0, 'No guess between institutions');
$pdo->exec('DELETE FROM user_feature_permissions');
$check(VnvPayrollController::pendingAccess($manager,12,true,$db) === 403, 'Revoked module');
echo "Pending payroll: $checks checks passed.\n";
