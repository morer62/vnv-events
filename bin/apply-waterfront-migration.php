<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
if (array_slice($argv, 1) !== ["--apply"]) {
    exit("Usage: php bin/apply-waterfront-migration.php --apply\n");
}
$root = dirname(__DIR__);
require $root . "/vendor/autoload.php";
Dotenv\Dotenv::createImmutable($root)->load();
if (App\Utils\SiteContext::siteKey() !== "vnvevents") {
    exit("This migration belongs to VNV Events.\n");
}
$db = new App\Repositories\Connection();
$sql = file_get_contents($root . "/db/20261202_waterfront_club.sql");
foreach (
    preg_split('/;\s*(?:\r?\n|$)/', trim($sql), -1, PREG_SPLIT_NO_EMPTY)
    as $statement
) {
    if (
        !preg_match(
            "/^CREATE TABLE IF NOT EXISTS vnv_waterfront_(applications|events|club_events)\s*\(/",
            $statement,
        )
    ) {
        throw new RuntimeException("Unexpected migration statement.");
    }
    $db->query($statement);
    $db->execute();
}
foreach (["vnv_waterfront_applications", "vnv_waterfront_events", "vnv_waterfront_club_events"] as $table) {
    $db->query("SELECT COUNT(*) AS n FROM $table");
    $db->fetchOne();
}
echo "Waterfront application and event tables are available. Historical club records preserved.\n";
