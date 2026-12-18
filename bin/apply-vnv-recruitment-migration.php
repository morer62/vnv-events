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
$additionalColumns = [
    'bartender_age_confirmed' => 'TINYINT(1) NULL',
    'bartender_guest_capacity' => 'SMALLINT UNSIGNED NULL',
    'reference_contacts' => 'TEXT NULL',
    'availability_schedule' => 'TEXT NULL',
    'additional_roles' => 'TEXT NULL',
    'english_confirmed' => 'TINYINT(1) NULL',
    'expected_hourly_min' => 'DECIMAL(8,2) UNSIGNED NULL',
    'expected_hourly_max' => 'DECIMAL(8,2) UNSIGNED NULL',
];
$addColumns = [];
foreach ($additionalColumns as $column => $type) {
    if (!in_array($column, $existingColumns, true)) {
        $addColumns[] = "ADD COLUMN `$column` $type";
    }
}
if ($addColumns !== []) {
    $db->query('ALTER TABLE vnv_recruitment_applications ' . implode(', ', $addColumns));
    $db->execute();
}
$db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS vnv_recruitment_resumes (
    application_id BIGINT UNSIGNED NOT NULL,
    file_extension VARCHAR(4) NOT NULL,
    file_data MEDIUMBLOB NOT NULL,
    PRIMARY KEY (application_id),
    CONSTRAINT recruitment_resume_application FOREIGN KEY (application_id)
        REFERENCES vnv_recruitment_applications (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$db->execute();
$db->query('SELECT id, id_owner, user_id, status, training_end, completed_at, notified_at,
    bartender_age_confirmed, bartender_guest_capacity, reference_contacts, availability_schedule,
    additional_roles, english_confirmed, expected_hourly_min, expected_hourly_max FROM vnv_recruitment_applications LIMIT 0');
$db->execute();
$db->query('SELECT application_id, file_extension, file_data FROM vnv_recruitment_resumes LIMIT 0');
$db->execute();
$db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS vnv_staff_roster_status (
    id_owner INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('staff','archived','withdrawn') NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_owner, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$db->execute();
echo "VNV recruitment schema ready.\n";
