<?php
declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\OrderAccessLink;
use App\Services\OrderDateBlockService;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

require dirname(__DIR__) . '/vendor/autoload.php';
$_ENV['SITE_KEY'] = 'vnvevents';
$_ENV['VNV_EVENTS_OWNER_ID'] = '2';
$_ENV['VNV_SECRET_KEY'] = 'date-block-fixture-only';
$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) throw new RuntimeException($label);
    ++$checks;
};

// Use an isolated in-memory database. No real order, gateway, or credential is loaded.
$db = new class extends Connection {
    public PDO $pdo;
    private PDOStatement $statement;
    public function __construct() {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->sqliteCreateFunction('HEX', static fn($s) => strtoupper(bin2hex($s)));
    }
    public function query(string $sql): void {
        $sql = str_replace('ON DUPLICATE KEY UPDATE', 'ON CONFLICT(id_owner,event_date) DO UPDATE SET', $sql);
        $this->statement = $this->pdo->prepare(preg_replace('/VALUES\((\w+)\)/', 'excluded.$1', $sql));
    }
    public function bind($param, $value, $type = null): void {
        $this->statement->bindValue($param, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    public function execute(): void { $this->statement->execute(); }
    public function fetchOne(): object|bool { $this->execute(); return $this->statement->fetchObject(); }
    public function fetchAll(): array { $this->execute(); return $this->statement->fetchAll(PDO::FETCH_OBJ); }
};
$db->pdo->exec('CREATE TABLE vnv_order_date_blocks (id_owner INT,event_date TEXT,is_blocked INT,updated_by INT,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id_owner,event_date));
    CREATE TABLE orders_payments (id_order INT,id_suborder INT,is_suborder INT,paid_at TEXT,amount REAL,
    refunded_amount REAL,is_refunded INT,payment_concept TEXT,loyalty_discount_amount REAL);
    CREATE TABLE orders_advances (id_order INT,id_suborder INT,is_suborder INT,amount REAL,refunded_amount REAL)');
$service = new OrderDateBlockService($db);
$order = (object)['id'=>42,'id_owner'=>2,'event_date'=>'2027-03-12','status_workflow'=>'INVOICE_DRAFT'];
$check(!$service->isBlocked($order), 'Open date');
$service->setBlocked(2,'2027-03-12',true,17);
$check($service->isBlocked($order), 'Unsigned and unpaid');
$order->status_workflow = 'INVOICE_READY';
$check($service->isBlocked($order), 'Signed but unpaid');
$order->status_workflow = 'INVOICE_PARTIAL';
$check($service->isBlocked($order), 'Status alone does not prove receipt');
$check(!$service->isBlocked((object)['id'=>44,'id_owner'=>2,'event_date'=>'2027-03-13']), 'Different date');
$check(!$service->isBlocked((object)['id'=>42,'id_owner'=>8,'event_date'=>'2027-03-12']), 'Different owner');
$check(!$service->isBlocked((object)(['is_gourmet_to_go'=>1]+(array)$order)), 'Food delivery exclusion');
$_ENV['SITE_KEY'] = 'avomeal';
$check(!$service->isBlocked($order), 'Different brand');
$_ENV['SITE_KEY'] = 'vnvevents';
$check($service->isBlocked((object)(['event_date'=>'2027-03-11','event_end_date'=>'2027-03-13']+(array)$order)), 'Date within event');
$db->pdo->exec("INSERT INTO orders_payments VALUES
    (42,NULL,0,NULL,100,0,0,'Pending',0),(42,NULL,0,'2027-01-01',20,20,1,'Refunded',0),
    (42,NULL,0,'2027-01-01',10,0,0,'Gratuity/Tip',0),(42,NULL,0,'2027-01-01',0,0,0,'Points',5),
    (43,NULL,0,'2027-01-01',500,0,0,'First',0),(42,9,1,'2027-01-01',25,0,0,'First',0)");
$check($service->isBlocked($order), 'Unpaid, refunded, tips, points and unrelated payments do not unlock');
$check(!$service->isBlocked($order,9) && $service->isBlocked($order,10), 'Own suborder deposit only');
$db->pdo->exec('INSERT INTO orders_advances VALUES (42,NULL,0,20,20),(NULL,10,1,35,0)');
$check($service->isBlocked($order) && !$service->isBlocked($order,10), 'Advance scoped to suborder');
$db->pdo->exec('INSERT INTO orders_advances VALUES (42,NULL,0,10,0)');
$check(!$service->isBlocked($order), 'Manual advance');
$db->pdo->exec("UPDATE orders_advances SET refunded_amount=amount");
$db->pdo->exec("INSERT INTO orders_payments VALUES (42,NULL,0,'2027-01-01',50,0,0,'First',0)");
$check(!$service->isBlocked($order) && !$service->isBlocked($order,11), 'First installment allows remaining payments');
$db->pdo->exec("UPDATE orders_payments SET refunded_amount=amount WHERE id_order=42");
$check($service->isBlocked($order), 'No net deposit');
$service->setBlocked(2,'2027-03-12',false,17);
$check(!$service->isBlocked($order) && count($service->dates(2))===1, 'Reopen without changing order');
$service->setBlocked(2,'2027-03-12',true,17);
$check($service->isBlocked($order) && count($service->dates(2))===1, 'Block again');
foreach (['2027-02-29','2027-03-12 09:00','2027-13-01'] as $bad) {
    try { $service->setBlocked(2,$bad,true,17); throw new RuntimeException('Invalid input accepted'); }
    catch (DomainException) { ++$checks; }
}
$claims = ['suborder_id'=>'9','user_id'=>'45','exp'=>time()+60];
$claims['hash'] = hash_hmac('sha256',json_encode($claims),$_ENV['VNV_SECRET_KEY']);
$check(OrderAccessLink::verifySuborder(base64_encode(json_encode($claims)))['suborder_id'] === 9, 'Valid suborder link');
$claims['suborder_id']='10';
$check(OrderAccessLink::verifySuborder(base64_encode(json_encode($claims)))===null, 'Reject changed suborder link');

$twig = new Environment(new ChainLoader([new ArrayLoader(['templates/base.twig'=>'{% block body %}{% endblock %}{% block scripts %}{% endblock %}']),
    new FilesystemLoader(dirname(__DIR__).'/src/views')]));
foreach (['trans','path','asset_for'] as $fn) $twig->addFunction(new TwigFunction($fn,static fn($x)=>$x));
foreach (['index.twig','suborder/index.twig'] as $view) {
    foreach ([false,true] as $signed) {
        $html = $twig->render('public/commerce/order-access/'.$view, [
            'order'=>$order,'parentOrder'=>$order,'suborder'=>(object)['id'=>9], 'hasSigned'=>$signed,
            'signed'=>1,'dateBlocked'=>true,'current_status'=>$signed?'INVOICE_READY':'INVOICE_DRAFT',
            'isPaymentReady'=>true,'paymentStatus'=>'pending_first','activeProvider'=>(object)['provider_type'=>'stripe'],
            'stripe_publishable_key'=>'fixture', 'services'=>[], 'payments'=>[], 'docs'=>[], 'token'=>'fixture',
        ]);
        $check(str_contains($html,'tel:+13052045427') && str_contains($html,'Office hours') && str_contains($html,'disabled'), 'Contact details');
        $check(!str_contains($html,'id="signButton"') && !str_contains($html,'id="payment-pay-button"')
            && !str_contains($html,'js.stripe.com') && !str_contains($html,'Contract Signed Successfully!')
            && !str_contains($html,'contract_signed_proceed_payment') && !str_contains($html,'w-100 payment-button'), 'No forms or misleading prompts');
    }
}
echo "PASS: $checks date-block checks.\n";
