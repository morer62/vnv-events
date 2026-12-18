<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Services\SeoFilesGeneratorService;
use App\Services\VnvRecruitment;
use App\Utils\SiteContext;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    fwrite(STDERR, "Expected a VNV Events installation.\n");
    exit(2);
}
if (($argv[1] ?? '') === '--sitemap') {
    $result = (new SeoFilesGeneratorService())->publishVnvRecruitmentSitemap();
    echo 'Work With Us sitemap: ' . $result['status'] . PHP_EOL;
    exit($result['status'] === 'success' ? 0 : 1);
}
if (($argv[1] ?? '') !== '--apply') {
    fwrite(STDERR, "Usage: php bin/apply-vnv-recruitment-migration.php --apply|--sitemap\n");
    exit(2);
}
$db = new Connection();
$db->query('SELECT COUNT(*) AS total FROM users WHERE id=:owner AND level=1 AND is_active=1');
$db->bind(':owner', VnvRecruitment::owner());
if ((int)$db->fetchOne()->total !== 1) {
    fwrite(STDERR, "The configured recruitment owner is not an active Level 1 user.\n");
    exit(1);
}
$definition = file_get_contents($root . '/db/migrations/20261218_vnv_recruitment.sql');
if ($definition === false) {
    fwrite(STDERR, "The recruitment schema file is missing.\n");
    exit(1);
}
$db->query($definition);
$db->execute();
$db->query('SHOW COLUMNS FROM vnv_recruitment_applications');
$existingColumns = array_column($db->fetchAll(), 'Field');
$bartenderColumns = [
    'bartender_age_confirmed' => 'TINYINT(1) NULL',
    'bartender_guest_capacity' => 'SMALLINT UNSIGNED NULL',
];
$addColumns = [];
foreach ($bartenderColumns as $column => $type) {
    if (!in_array($column, $existingColumns, true)) {
        $addColumns[] = "ADD COLUMN `$column` $type";
    }
}
if ($addColumns !== []) {
    $db->query('ALTER TABLE vnv_recruitment_applications ' . implode(', ', $addColumns));
    $db->execute();
}
$db->query('SELECT id, id_owner, user_id, status, training_end, completed_at, notified_at,
    bartender_age_confirmed, bartender_guest_capacity FROM vnv_recruitment_applications LIMIT 0');
$db->execute();
echo "VNV recruitment schema ready.\n";
