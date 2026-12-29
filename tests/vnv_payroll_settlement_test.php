<?php
declare(strict_types=1);

// A single local MariaDB connection, temporary tables only, no real credentials or network.
use App\Entity\User;
use App\Repositories\Connection;
use App\Services\VnvPayrollSettlement;
use App\Repositories\PayrollHoursRepository;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '')!=='--local') exit(2);
require dirname(__DIR__).'/vendor/autoload.php';
class FixtureProof {
    public static function store(array $file): string {
        if (!$file) throw new DomainException('Missing proof.');
        return '/proof/test';
    }
    public static function discard(string $url): void {}
}
class FixtureConnect {
    public static ?string $recipient = 'acct_test';
    public static int $balance = 40000;
    public static int $calls = 0;
    public static bool $loseResponse = false;
    public static ?object $transfer = null;
    public static function recipient(int $user,bool $forPayment): ?string { return self::$recipient; }
    public static function platform(): array {
        return ['id'=>'acct_platform','client'=>(object)['balance'=>new self(),'transfers'=>new self()]];
    }
    public function retrieve(): object {
        return (object)['livemode'=>true,'available'=>[(object)['currency'=>'usd','amount'=>self::$balance]]];
    }
    public function create(array $data,array $options): object {
        if ($options['idempotency_key']!=='vnv-payroll-'.$data['metadata']['payroll_id']) throw new LogicException();
        ++self::$calls;
        self::$transfer = (object)($data+['id'=>'tr_test'.self::$calls,'livemode'=>true,'reversed'=>false,'amount_reversed'=>0]);
        if (self::$loseResponse) throw new RuntimeException('Simulated timeout');
        return self::$transfer;
    }
    public function all(array $params): object {
        return (object)['data'=>[$this::$transfer],'has_more'=>false];
    }
}
class_alias(FixtureProof::class,\App\Services\VnvPayrollProof::class);
class_alias(FixtureConnect::class,\App\Services\VnvPayrollConnect::class);
$_ENV['DATABASE_URL']='mysql:host=127.0.0.1;port=3306;dbname=test;charset=utf8mb4;user=root';
$db = new Connection();
$pdo = (new ReflectionProperty(Connection::class,'dbh'))->getValue($db);
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$tables = [
    'users'=>'id INT PRIMARY KEY, name VARCHAR(80), email VARCHAR(80), level INT, is_active INT, id_owner INT',
    'institution_profile'=>'id INT, id_owner INT',
    'user_institutions'=>'user_id INT, institution_id INT, secondary_institution_id INT, is_active INT, hourly_rate DECIMAL(10,2)',
    'user_feature_permissions'=>'id_user INT, feature_slug VARCHAR(30)',
    'payroll_hours'=>'id INT PRIMARY KEY,id_user INT,id_owner INT,start_time DATETIME,end_time DATETIME,is_paid INT,notes TEXT,proof_url TEXT,paid_at DATETIME',
    'payroll_payments'=>'id INT AUTO_INCREMENT PRIMARY KEY,id_user INT,id_owner INT,hours_count INT,hours_ids TEXT,proof_url TEXT,paid_at DATETIME,hourly_rate_snapshot DECIMAL(10,2),aditional_info TEXT',
];
foreach ($tables as $name=>$fields) $pdo->exec("CREATE TEMPORARY TABLE $name ($fields) ENGINE=InnoDB");
$migration = file_get_contents(dirname(__DIR__).'/db/migrations/20261229195000_create_vnv_payroll_settlement.php');
preg_match_all('/CREATE TABLE IF NOT EXISTS vnv_payroll_\w+ \(.+?;/s',$migration,$matches);
if (count($matches[0])!==5) throw new LogicException();
foreach ($matches[0] as $sql) $pdo->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TEMPORARY TABLE',$sql));
$pdo->exec("INSERT INTO users VALUES (2,'Admin','a@example.org',1,1,2),(4,'Employee','e@example.org',4,1,2),
    (5,'Manager','m@example.org',4,1,2),(6,'Other','o@example.org',4,1,7)");
$pdo->exec("INSERT INTO institution_profile VALUES (12,2),(17,7)");
$pdo->exec("INSERT INTO user_institutions VALUES (4,12,NULL,1,20),(5,12,NULL,1,40),(6,17,NULL,1,11)");
$pdo->exec("INSERT INTO user_feature_permissions VALUES (5,'payroll')");
for ($i=1;$i<=8;$i++) $pdo->exec("INSERT INTO payroll_hours VALUES ($i,4,2,'2026-01-01 08:00:00','2026-01-01 08:20:00',0,NULL,NULL,NULL)");
$pdo->exec('UPDATE payroll_hours SET id_owner=7 WHERE id=7');
$pdo->exec('UPDATE payroll_hours SET end_time=NULL WHERE id=8');
$actor = static fn(int $id,int $level)=>new User($id,'Test','','test@example.org','',null,1,null,$level,null,2,[],0,'','1');
$admin = $actor(2,1);
$manager = $actor(5,4);
$_SESSION=['current_institution_id'=>12];
$service = new VnvPayrollSettlement($db);
$checks=0;
$check=static function(bool $ok,string $name) use (&$checks): void {
    if (!$ok) throw new LogicException($name);
    ++$checks;
};
$failure=static function(callable $call,string $name) use ($check): void {
    try { $call(); } catch (DomainException $e) { $check(true,$name); return; }
    throw new LogicException($name);
};

$check(!$service->canApprove($manager,4),'No default grants');
$failure(fn()=>$service->grant($manager,5,true),'No self grant');
$failure(fn()=>$service->grant($admin,6,true),'Other company');
$service->grant($admin,5,true);
$check($service->canApprove($manager,4) && !$service->canApprove($manager,5),'Delegation');
$failure(fn()=>$service->review($admin,4,[1,7],''),'Foreign session');
$failure(fn()=>$service->review($admin,4,[1,8],''),'Unfinished session');
$failure(fn()=>$service->review($admin,4,[1,1],''),'Repeated session');
$review=fn(int $i)=>$service->review($admin,4,[$i],'Test');
$pay=fn(array $q,string $method='stripe',string $reference='',array $file=[])=>$service->pay($admin,4,$method,$reference,$file,$q['nonce']);
$q=$review(1);
$check($q['cents']===667,'Only round at end');
$pdo->exec('UPDATE user_institutions SET hourly_rate=30 WHERE user_id=4');
$failure(fn()=>$pay($q),'Rate changed');
$pdo->exec('UPDATE user_institutions SET hourly_rate=20 WHERE user_id=4');
$q=$review(1);
FixtureConnect::$balance=100;
$failure(fn()=>$pay($q),'Insufficient balance');
$check(FixtureConnect::$calls===0,'No remote request');
$failure(fn()=>$pay($review(1),'manual','ZELLE-1'),'Missing proof');
FixtureConnect::$recipient=null;
$check($pay($review(1),'manual','ZELLE-1',[1])['amount']===6.67,'External payment');
$failure(fn()=>$pay($review(2),'manual','zelle-1',[1]),'Duplicate reference');
$failure(fn()=>$review(1),'Paid hours');
FixtureConnect::$recipient='acct_test';
FixtureConnect::$balance=40000;
$q=$review(2);
$check($pay($q)['amount']===6.67 && FixtureConnect::$calls===1,'Transfer');
$failure(fn()=>$pay($q),'Replay');
$check(FixtureConnect::$calls===1,'Exactly once');
FixtureConnect::$loseResponse=true;
$failure(fn()=>$pay($review(3)),'Timeout after transfer');
$failure(fn()=>$review(3),'Cannot pay by another method');
$check(!(new PayrollHoursRepository($db))->changeVnvHour(3,4,'notes','edit'),'Locked sessions not editable');
$pending=$service->pendingReview($admin,4);
$check(count($pending)===1,'Pending transfer');
$failure(fn()=>$service->reconcile($manager,4,$pending[0]->id),'Level 1 only');
$check($service->reconcile($admin,4,$pending[0]->id)['amount']===6.67,'Reconciled');
$check(FixtureConnect::$calls===2,'No new transfer');
$check((int)$pdo->query('SELECT COUNT(*) FROM payroll_payments')->fetchColumn()===3,'Exactly three payments');
$check((int)$pdo->query('SELECT COUNT(*) FROM payroll_hours WHERE is_paid=1')->fetchColumn()===3,'Exactly three hours records');
$service->grant($admin,5,false);
$check(!$service->canApprove($manager,4),'Revoked');
echo "VNV payroll: $checks checks passed.\n";
