<?php

declare(strict_types=1);

use App\Entity\User;
use App\Repositories\Connection;
use App\Services\OrderFeedbackService;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$_SESSION = [];
$_ENV = ['SITE_KEY'=>'vnvevents', 'VNV_EVENTS_OWNER_ID'=>'2', 'VNV_SECRET_KEY'=>bin2hex(random_bytes(32))];
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->sqliteCreateFunction('GREATEST', 'max', 2);
$db = new class($pdo) extends Connection {
    public function __construct(PDO $pdo)
    {
        (new ReflectionProperty(Connection::class, 'dbh'))->setValue($this, $pdo);
    }
    public function query(string $sql): void
    {
        parent::query(preg_replace('/ FOR UPDATE$/', '', $sql));
    }
};
$pdo->exec(<<<'SQL'
CREATE TABLE users (id INT, id_owner INT, level INT, is_active INT, name TEXT, lastname TEXT);
CREATE TABLE orders (id INT, id_owner INT, id_client INT, main_manager_id INT, event_date TEXT, start_time TEXT,
    end_time TEXT, is_archived INT, status_workflow TEXT);
CREATE TABLE orders_services_assigned (id_order INT, id_service INT, unit_price INT, quantity INT, is_variable TEXT, variable_price INT, subtotal INT);
CREATE TABLE orders_services (id INT, price INT);
CREATE TABLE orders_payments (id INT, id_order INT, amount INT, paid_at TEXT, payment_concept TEXT, receipt_pdf TEXT,
    is_refunded INT, refunded_amount INT, loyalty_discount_amount INT, id_suborder INT, is_suborder INT);
CREATE TABLE orders_advances (id_order INT, amount INT, refunded_amount INT, is_suborder INT);
CREATE TABLE orders_staff_invites (id_order INT, id_user INT, is_confirmed INT);
CREATE TABLE orders_team_tasks (id_order INT, id_user INT, id_owner INT);
CREATE TABLE payroll_tip_distributions (id_payment INT, id_owner INT, id_order INT);
CREATE TABLE payroll_tip_shares (id_payment INT, id_user INT);
CREATE TABLE user_institutions (user_id INT, institution_id INT, secondary_institution_id INT, is_active INT);
CREATE TABLE institution_profile (id INT, id_owner INT);
CREATE TABLE vnv_order_feedback (id INTEGER PRIMARY KEY, id_owner INT, id_order INT, id_client INT,
    body TEXT, submission_key TEXT, created_at TEXT, archived_at TEXT, archived_by INT,
    UNIQUE(id_owner,id_order,submission_key));
INSERT INTO users VALUES (2,NULL,1,1,'Admin','A'),(3,2,4,1,'Manager','A'),(4,2,4,1,'Confirmed','A'),
    (5,2,4,1,'Assigned','A'),(6,2,4,1,'Payroll','A'),(7,2,4,1,'Unconfirmed','A'),(8,2,5,1,'Cameron','Rivera'),
    (9,1,4,1,'Other','Team'),(10,1,1,1,'Other','Admin'),(11,2,4,0,'Inactive','User'),(12,2,5,1,'Other','Client');
INSERT INTO orders VALUES (20,2,8,3,'2025-01-01','12:00','14:00',1,'INVOICE_PAID'),
    (21,2,8,3,'2099-01-01','12:00','14:00',0,'INVOICE_READY'),
    (22,2,8,3,'2099-01-01','12:00','14:00',0,'INVOICE_PARTIAL'),
    (30,1,8,9,'2025-01-01','12:00','14:00',1,'INVOICE_PAID');
INSERT INTO orders_services_assigned VALUES (20,1,500,1,NULL,NULL,NULL),(21,1,500,1,NULL,NULL,NULL),
    (22,1,500,1,NULL,NULL,NULL),(30,1,500,1,NULL,NULL,NULL);
INSERT INTO orders_payments VALUES (1,20,500,'2025-01-01','Payment',NULL,0,0,0,NULL,0),
    (2,21,500,'2025-01-01','Payment',NULL,0,0,0,NULL,0),(3,22,250,'2025-01-01','Payment',NULL,0,0,0,NULL,0),
    (4,30,500,'2025-01-01','Payment',NULL,0,0,0,NULL,0);
INSERT INTO orders_staff_invites VALUES (20,4,1),(20,7,0),(20,9,1),(20,11,1);
INSERT INTO orders_team_tasks VALUES (20,5,2),(20,7,1);
INSERT INTO payroll_tip_distributions VALUES (100,2,20);
INSERT INTO payroll_tip_shares VALUES (100,6);
INSERT INTO vnv_order_feedback VALUES (1,1,30,8,'Other tenant','other','2025-01-01',NULL,NULL);
SQL);

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) throw new RuntimeException($message);
    ++$checks;
};
$denied = static function (callable $call, int $status) use ($check): void {
    try {
        $call();
    } catch (DomainException $e) {
        $check($e->getCode() === $status, 'Unexpected error: '.$e->getCode());
        return;
    }
    throw new RuntimeException('Expected rejection: '.$status);
};
$token = static function (int $order, int $client = 8, int $offset = 3600): string {
    $claims = ['order_id'=>$order, 'user_id'=>$client, 'exp'=>time()+$offset];
    $claims['hash'] = hash_hmac('sha256', json_encode($claims), $_ENV['VNV_SECRET_KEY']);
    return base64_encode(json_encode($claims));
};
$staff = static function (int $id, int $level = 4, int $owner = 2): User {
    $_SESSION['vnv_credentials_verified_for'] = $id;
    return $_SESSION['user'] = new User($id, 'Testing', 'User', '', '', null, null, null, $level, null, $owner, [], 0, 'FREE', '1');
};
$service = new OrderFeedbackService($db);
$link = $token(20);
$form = $service->formFor($link);
$check($form !== null && $service->formFor($token(21)) !== null, 'Paid orders before and after an event.');
$check($service->formFor($token(22)) === null, 'Partial payment.');
$check($service->formFor($token(30)) === null, 'Wrong tenant.');
$check($service->formFor($token(20, 12)) === null, 'Wrong client.');
$check($service->formFor($token(20, 8, -1)) === null, 'Expired token.');
$check($service->formFor('bad') === null, 'Invalid token.');
$input = $form + ['token'=>$link, 'body'=>"The staff was great.\nCameron Rivera, (305) 555-0123, test@example.org <script>"];
$denied(fn()=>$service->submit(['token'=>$token(21)] + $input), 403);
$denied(fn()=>$service->submit(['csrf_token'=>'bad'] + $input), 403);
$denied(fn()=>$service->submit(['submission_id'=>str_repeat('a', 32)] + $input), 403);
foreach (['  ', "\u{200B}", str_repeat('é', 2001), "\0invalid", []] as $bad) {
    $denied(fn()=>$service->submit(['body'=>$bad] + $input), 422);
}
$staff(8, 5);
unset($_SESSION['vnv_credentials_verified_for']);
$denied(fn()=>$service->submit($input), 403);
$staff(12, 5);
$denied(fn()=>$service->submit($input), 403);
$staff(8, 5);
$pdo->exec('UPDATE orders_payments SET refunded_amount=1 WHERE id=1');
$denied(fn()=>$service->submit($input), 403);
$pdo->exec('UPDATE orders_payments SET refunded_amount=0 WHERE id=1');
$service->submit($input);
$service->submit($input);
$denied(fn()=>$service->submit(['body'=>'Something else'] + $input), 409);
$service->submit($service->formFor($link) + $input);
$check((int)$pdo->query('SELECT COUNT(*) FROM vnv_order_feedback WHERE id_owner=2')->fetchColumn() === 1, 'Idempotency.');
unset($_SESSION['user'], $_SESSION['vnv_credentials_verified_for']);
foreach (range(2, 5) as $i) {
    $service->submit($service->formFor($link) + ['token'=>$link, 'body'=>'Guest message '.$i]);
}
$denied(fn()=>$service->submit($service->formFor($link) + ['token'=>$link, 'body'=>'Message 6']), 429);
$admin = $staff(2, 1);
$inbox = $service->inbox($admin, false, 1);
$check(count($inbox['messages']) === 5 && $inbox['messages'][4]['order_archived'], 'Only the current tenant, including archived orders.');
$twig = new Twig\Environment(new Twig\Loader\ArrayLoader([
    'templates/base.admin.twig'=>'{% block body %}{% endblock %}',
    'inbox'=>file_get_contents($root.'/src/views/panel/shared/orders/feedback.twig'),
]), ['autoescape'=>'html', 'strict_variables'=>true]);
$twig->addFunction(new Twig\TwigFunction('path', static fn (string $path): string => '/'.$path));
$html = $twig->render('inbox', $inbox);
$check(str_contains($html, '/orders/archived?search=20') && str_contains($html, 'Archive message'), 'Historical order link and archive action.');
$check(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'Plain text only.');
$id = $inbox['messages'][4]['id'];
$denied(fn()=>$service->changeArchive($admin, $id, true, 'bad'), 403);
$service->changeArchive($admin, $id, true, $inbox['csrf_token']);
$check(count($service->inbox($admin, true, 1)['messages']) === 1, 'Archived message.');
$check(count($service->inbox($admin, false, 1)['messages']) === 4, 'Pending messages.');
$service->changeArchive($admin, 1, true, $inbox['csrf_token']);
$check($pdo->query('SELECT archived_at FROM vnv_order_feedback WHERE id=1')->fetchColumn() === null, 'No cross-tenant changes.');
unset($_SESSION['vnv_credentials_verified_for']);
$denied(fn()=>$service->inbox($admin, false, 1), 403);
$denied(fn()=>$service->inbox($staff(10, 1, 1), false, 1), 403);
foreach ([3, 4, 5, 6] as $actor) {
    $team = $staff($actor);
    $view = $service->inbox($team, false, 1);
    $check(count($view['messages']) === 5, 'All messages, including archived: '.$actor);
    $check($view['csrf_token'] === null && !preg_match('/Cameron|Rivera|555|@|client|submission_key|token/i', json_encode($view['messages'])), 'Team privacy.');
    $html = $twig->render('inbox', $view);
    $check(!str_contains($html, '<form') && !str_contains($html, 'Cameron') && !str_contains($html, '<script>'), 'Team view excludes contact data and admin actions.');
    $denied(fn()=>$service->changeArchive($team, $id, false, $inbox['csrf_token']), 403);
}
$check($service->inbox($staff(7), false, 1)['messages'] === [], 'Unconfirmed invitation or wrong owner task.');
$denied(fn()=>$service->inbox($staff(9, 4, 1), false, 1), 403);
$denied(fn()=>$service->inbox($staff(11), false, 1), 403);
$admin = $staff(2, 1);
$service->changeArchive($admin, $id, false, $inbox['csrf_token']);
$check(count($service->inbox($admin, false, 1)['messages']) === 5, 'Restore to pending.');
unset($_SESSION['user'], $_SESSION['vnv_credentials_verified_for']);
$future = $token(21);
$service->submit($service->formFor($future) + ['token'=>$future, 'body'=>'Looking forward to our event.']);
$check(count($service->inbox($staff(3), false, 1)['messages']) === 6, 'Manager sees both events.');
$check(count($service->inbox($staff(4), false, 1)['messages']) === 5, 'Staff cannot access unassigned events.');
$admin = $staff(2, 1);
$check(str_contains($twig->render('inbox', $service->inbox($admin, false, 1)), '/orders/status?id=21'), 'Active order history link.');
$menus = new Twig\Environment(new Twig\Loader\FilesystemLoader($root.'/src/views/templates/layout/sidebars'));
foreach (['path','trans'] as $fn) {
    $menus->addFunction(new Twig\TwigFunction($fn, static fn (string $path): string => '/'.$path));
}
$menuData = ['user'=>$admin, 'env'=>$_ENV, 'vnv_staff_access'=>true];
$check(str_contains($menus->render('1.twig', $menuData), '/management/orders/feedback'), 'Admin navigation.');
$menuData = ['user'=>$staff(3), 'env'=>$_ENV];
$teamMenu = $menus->render('4.twig', $menuData);
foreach (['/team/orders/feedback','/team/payroll/tips','/panel/staff-roles'] as $path) {
    $check(str_contains($teamMenu, $path), 'Team navigation: '.$path);
}
$menuData['env']['SITE_KEY'] = 'other';
$check(!str_contains($menus->render('4.twig', $menuData), '/team/orders/feedback'), 'No other tenant menu.');
$menuData['env'] = $_ENV;
$menuData['user'] = $staff(9, 4, 1);
$check(!str_contains($menus->render('4.twig', $menuData), '/team/orders/feedback'), 'No other owner menu.');
$admin = $staff(2, 1);
$_ENV['SITE_KEY'] = 'another';
$denied(fn()=>$service->inbox($admin, false, 1), 403);
echo "PASS: $checks isolated feedback checks.\n";
