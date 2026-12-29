<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\PayrollTipAllocation;
use App\Services\PayrollTipService;

$root = dirname(__DIR__);
require $root.'/src/Repositories/Connection.php';
require $root.'/src/Services/EventOrderSettlement.php';
require $root.'/src/Services/PayrollTipAllocation.php';
require $root.'/src/Services/PayrollTipService.php';

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    ++$checks;
};
$reject = static function (callable $operation, string $message) use ($check): void {
    try {
        $operation();
    } catch (DomainException) {
        $check(true, $message);
        return;
    }
    $check(false, $message);
};

$split = static fn(int $cents,array $users,string $mode='equal',array $percent=[]) =>
    array_column(PayrollTipAllocation::split($cents,$users,$mode,$percent),'amount_cents');
$check($split(100,[7,5,6]) === [34,33,33], 'Equal split assigns tied remainder to the smallest ID.');
$check($split(1,[7,5,6],'percent',[5=>'33.33',6=>'33.34',7=>'33.33']) === [0,1,0], 'Largest remainder wins.');
$check($split(10001,[7,5,6],'percent',[5=>'0',6=>'100',7=>'0']) === [0,10001,0], '100% goes to one attendee.');
$check($split(1001,[4,5],'percent',[4=>'10.15',5=>'89.85']) === [102,899], 'Percentage shares preserve every cent.');
$check(PayrollTipAllocation::cents('19.500')===1950, 'Payment decimals are read as exact cents.');
$reject(fn()=>PayrollTipAllocation::cents('10.011'), 'No fractional cents.');
$reject(fn()=>$split(100,[]), 'Attendance is required.');
$reject(fn()=>$split(100,[1,1]), 'Do not count the same person twice.');
$reject(fn()=>$split(100,[1,2],'percent',[1=>'99.99',2=>'0']), 'Under 100% is invalid.');
$reject(fn()=>$split(100,[1,2],'percent',[1=>'99.99',2=>'0.02']), 'Above 100% is invalid.');
$reject(fn()=>$split(100,[1,2],'percent',[1=>'99.999',2=>'0.001']), 'No sub-basis-point precision.');
$reject(fn()=>$split(100,[1,2],'percent',[1=>'101',2=>'-1']), 'No negative shares.');
$reject(fn()=>$split(100,[1,2],'percent',[1=>'100']), 'All selected attendees must have a percentage.');

// Never instantiate the production connection. SQLite lacks MySQL's row lock syntax.
$pdo = new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db = new class($pdo) extends Connection {
    public function __construct(PDO $pdo) {
        (new ReflectionProperty(Connection::class,'dbh'))->setValue($this,$pdo);
    }
    public function query(string $sql): void {
        parent::query(preg_replace('/ FOR UPDATE$/','',$sql));
    }
};
$pdo->exec(<<<'SQL'
CREATE TABLE users (id INT, id_owner INT, level INT, is_active INT, name TEXT, lastname TEXT);
CREATE TABLE user_institutions (user_id INT, institution_id INT, secondary_institution_id INT, is_active INT);
CREATE TABLE institution_profile (id INT, id_owner INT);
CREATE TABLE orders (id INT, id_owner INT, event_date TEXT, main_manager_id INT);
CREATE TABLE orders_payments (id INT, id_order INT, paid_at TEXT, amount NUMERIC, is_refunded INT, refunded_amount NUMERIC,
    is_suborder INT, id_suborder INT, payment_concept TEXT, receipt_pdf TEXT);
CREATE TABLE document_logs (id_order INT, doc_type TEXT, file_path TEXT);
CREATE TABLE orders_staff_invites (id_order INT, id_user INT, is_confirmed INT);
CREATE TABLE orders_team_tasks (id_order INT, id_owner INT, id_user INT);
CREATE TABLE payroll_tip_distributions (id_payment INT PRIMARY KEY, id_owner INT, id_order INT, event_date TEXT, amount_cents INT,
    split_mode TEXT, confirmed_by INT, confirmed_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE payroll_tip_shares (id_payment INT, id_user INT, weight INT, amount_cents INT, paid_at TEXT, paid_by INT, PRIMARY KEY(id_payment,id_user));
INSERT INTO users VALUES (1,NULL,1,1,'Admin','A'), (2,NULL,1,1,'Admin','B'), (3,1,4,1,'Member','One'),
    (4,1,4,1,'Member','Two'), (5,1,4,1,'Late','Addition'), (6,2,4,1,'Other','Team'), (7,1,4,0,'Inactive','User'),
    (8,1,5,1,'Client','Test'), (9,2,4,1,'Secondary','Member'), (10,1,4,1,'Revoked','User');
INSERT INTO institution_profile VALUES (101,1),(102,2);
INSERT INTO user_institutions VALUES (3,101,NULL,1),(9,102,101,1),(10,101,NULL,0);
INSERT INTO orders VALUES (20,1,'2026-12-01',3),(30,2,'2026-12-09',6);
INSERT INTO orders_staff_invites VALUES (20,3,1),(20,4,1),(20,6,1);
INSERT INTO orders_team_tasks VALUES (20,1,4),(20,2,5);
INSERT INTO document_logs VALUES (20,'tip_receipt','tip.pdf'),(20,'tip_receipt','tip.pdf'),(30,'tip_receipt','other.pdf');
INSERT INTO orders_payments VALUES
    (1,20,'2026-12-01',100.01,0,0,0,NULL,'Gratuity/Tip',NULL),
    (2,20,'2026-12-01',10.01,0,0,0,NULL,'💝 Tip Receipt',NULL),
    (3,20,'2026-12-01',8.51,0,0,0,NULL,'Other','tip.pdf'),
    (4,20,'2026-12-01',220,0,0,0,NULL,'Order payment','invoice.pdf'),
    (5,20,'2026-12-01',9,0,0,0,NULL,'Other','other.pdf'),
    (6,20,NULL,5,0,0,0,NULL,'Tip Receipt',NULL),
    (7,20,'2026-12-01',5,0,1,0,NULL,'Gratuity/Tip',NULL),
    (8,20,'2026-12-01',5,1,0,0,NULL,'Gratuity/Tip',NULL),
    (9,30,'2026-12-01',9,0,0,0,NULL,'Gratuity/Tip',NULL),
    (10,20,'2026-12-01',5,0,0,1,10,'Gratuity/Tip',NULL),
    (11,20,'2026-12-01',0,0,0,0,NULL,'Gratuity/Tip',NULL);
SQL);
$service = new PayrollTipService($db);
$check($service->ownerFor(1,1)===1 && $service->ownerFor(3,1)===0, 'Only live Level 1 accounts can administer.');
$check($service->ownerFor(3,4,101)===1 && $service->ownerFor(3,4,102)===0, 'An institution must belong to the signed-in team member.');
$check(!$service->ownerFor(3,4) && !$service->ownerFor(5,4,-1) && !$service->ownerFor(8,5,101), 'No fallback from a missing or invalid institution to another company.');
$check($service->ownerFor(9,4,101)===1 && $service->ownerFor(9,4,102)===0, 'Secondary institution is the working institution.');
$check($service->ownerFor(5,4)===1 && !$service->ownerFor(10,4,101) && !$service->ownerFor(7,4), 'Inactive memberships and accounts cannot access tips.');
$check(array_column($service->pending(1),'id_payment')===[3,2,1], 'Paid tips only; not unrelated receipts, refunds or suborders.');
$check(array_column($service->pending(2),'id_payment')===[9], 'Another company sees only its own payment.');
$check($service->confirmedAttendeeIds(1,20)===null, 'Before distribution, callers can use the assigned team.');
$roster = $service->detail(1,1)['roster'];
$check(array_keys($roster)===[5,3,4,9] && $roster[3]->manager && $roster[4]->invited && $roster[4]->assigned && !$roster[5]->assigned,
    'The roster separates assignment suggestions from other eligible members.');
$reject(fn()=>$service->detail(2,1),'Cross-company detail is forbidden.');
$reject(fn()=>$service->confirm(3,1,10001,[3],'equal',[]), 'Only Level 1 can distribute.');
$reject(fn()=>$service->confirm(2,1,10001,[6],'equal',[]), 'Another company cannot distribute this payment.');
$reject(fn()=>$service->confirm(1,1,10000,[3],'equal',[]), 'Stale amount cannot be confirmed.');
foreach ([6,7,8,10] as $id) {
    $reject(fn()=>$service->confirm(1,1,10001,[3,$id],'equal',[]),'Invalid recipient '.$id);
}
$service->confirm(1,1,10001,[3,4,5],'equal',[]);
$reject(fn()=>$service->confirm(1,1,10001,[3],'equal',[]),'The same payment cannot be distributed twice.');
$check(array_column($service->detail(1,1)['shares'],'amount_cents')===[3334,3334,3333], 'Saved shares match cents calculation.');
$check(count($service->history(1))===1 && !$service->history(2) && count($service->pending(1))===2, 'Distributed payment moved to scoped history.');
$service->confirm(1,2,1001,[5,9],'percent',[5=>'100',9=>'0']);
$check($service->confirmedAttendeeIds(1,20)===[3,4,5,9] && $service->confirmedAttendeeIds(2,20)===null, 'Attendance includes the 0% attendee without cross-company access.');
$check(!$service->personal(1,9) && !$service->personal(2,5), 'No zero-dollar or cross-company allocation appears.');
$mine = $service->personal(1,3);
$check(count($mine)===1 && array_keys((array)$mine[0])===['id_order','event_date','tip_received_at','amount_cents','status']
    && $mine[0]->tip_received_at==='2026-12-01'
    && $mine[0]->amount_cents===3334 && $mine[0]->status==='Pending', 'Level 4 receives only personal amount, date, order and status.');
$reject(fn()=>$service->recordPaid(1,2,9), 'Zero-dollar shares cannot be marked paid.');
$reject(fn()=>$service->recordPaid(2,1,3), 'Another admin cannot mark this payment.');
$reject(fn()=>$service->recordPaid(3,1,3), 'A team member cannot record payouts.');
$service->recordPaid(1,1,3);
$reject(fn()=>$service->recordPaid(1,1,3), 'No duplicate manual payout records.');
$check($service->personal(1,3)[0]->status==='Paid' && $service->personal(1,4)[0]->status==='Pending', 'Only the selected recipient is marked paid.');
$pdo->exec('UPDATE orders_payments SET refunded_amount=1 WHERE id=1');
$reject(fn()=>$service->recordPaid(1,1,4),'A refunded payment cannot generate a payout.');
$check($service->detail(1,1)['review'] && $service->personal(1,4)[0]->status==='Under review','A refund flags remaining shares, preserving history.');
$check((int)$pdo->query('SELECT COUNT(*) FROM orders_payments')->fetchColumn()===11, 'No new charges or transfers.');
if (is_file($root.'/vendor/autoload.php')) {
    require $root.'/vendor/autoload.php';
    $paths=['admin'=>'level1/planner-hub/management/payroll/pending-tips', 'personal'=>'level4/planner-hub/team/payroll/tips'];
    $templates = ['templates/base.admin.twig'=>'{% block body %}{% endblock %}'];
    foreach ($paths as $key=>$path) {
        $templates[$key]=file_get_contents($root.'/src/views/panel/'.$path.'/index.twig');
    }
    $twig = new Twig\Environment(new Twig\Loader\ArrayLoader($templates),['strict_variables'=>true]);
    $twig->addFunction(new Twig\TwigFunction('path',static fn(string $path,array $params=[])=>$path.'?'.http_build_query($params)));
    $html = $twig->render('personal',['tips'=>$service->personal(1,3),'error'=>null]);
    $check(str_contains($html,'$33.34') && !str_contains($html,'$100.01') && !str_contains($html,'Member Two') && !str_contains($html,'mark-paid'),
        'Personal template never exposes the team total or actions.');
    $admin=['error'=>null,'csrf_token'=>'demo-token'];
    $view = $twig->render('admin',$admin + $service->detail(1,3) + ['expected_cents'=>851]);
    $check(str_contains($view,'name="csrf_token"') && str_contains($view,'Additional team member') && str_contains($view,'name="confirmed"'),
        'Attendance is explicit, protected and includes late additions.');
    $view = $twig->render('admin',$admin + $service->detail(1,2));
    $check(str_contains($view,'100.00%') && str_contains($view,'No payment due') && substr_count($view,'value="mark-paid"')===1,
        'Only positive, outstanding amounts can be recorded as paid.');
    $check(!str_contains($twig->render('admin',$admin + $service->detail(1,1)),'value="mark-paid"'),'Refunded shares cannot be marked paid via UI.');
    $check(str_contains($twig->render('admin',$admin + ['pending'=>$service->pending(1)]),'$8.51')
        && str_contains($twig->render('admin',$admin + ['history'=>$service->history(1)]),'$100.01'),'Pending and history each show original amount.');
}
echo "$checks payroll tip checks passed (isolated SQLite).\n";
