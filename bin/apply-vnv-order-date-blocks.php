<?php
declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\OrderDateBlockService;
use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argv !== [$argv[0], '--apply']) {
    fwrite(STDERR, "Usage: php bin/apply-vnv-order-date-blocks.php --apply\n");
    exit(2);
}
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
try {
    Dotenv\Dotenv::createImmutable($root)->safeLoad();
    $owner = (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? SiteContext::DEFAULT_BUSINESS_OWNER_ID);
    $service = new OrderDateBlockService();
    if (!$service->isEnabledForOwner($owner) || empty($_ENV['DATABASE_URL'])) {
        throw new RuntimeException('Expected VNV Events configuration.');
    }
    $db = new Connection();
    $db->query('SELECT 1 FROM users WHERE id=:owner AND level=1 AND is_active=1');
    $db->bind(':owner', $owner);
    if (!$db->fetchOne()) throw new RuntimeException('No active Level 1 business owner.');
    $db->query('SELECT id_order,id_suborder,is_suborder,paid_at,amount,refunded_amount,is_refunded,payment_concept FROM orders_payments LIMIT 0');
    $db->execute();
    $db->query('SELECT id_order,id_suborder,is_suborder,amount,refunded_amount FROM orders_advances LIMIT 0');
    $db->execute();
    $definition = file_get_contents($root.'/db/migrations/20270101_vnv_order_date_blocks.sql');
    if (!$definition) throw new RuntimeException('Missing date block schema.');
    $db->query($definition);
    $db->execute();
    $db->query("SHOW INDEX FROM vnv_order_date_blocks WHERE Key_name='PRIMARY'");
    $key = array_column($db->fetchAll(),'Column_name','Seq_in_index');
    ksort($key);
    if (array_values($key) !== ['id_owner','event_date']) throw new RuntimeException('Incompatible key.');
    $db->query('SELECT updated_by, updated_at, is_blocked FROM vnv_order_date_blocks LIMIT 0');
    $db->execute();
    $service->isBlocked((object)['id'=>0,'id_owner'=>$owner,'event_date'=>'2000-01-01']);
    echo "VNV order date blocks ready. No orders, payments or dates modified.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Date block setup failed. Check the VNV configuration and database schema before deployment.\n");
    exit(1);
}
