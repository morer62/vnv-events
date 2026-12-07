<?php

declare(strict_types=1);

use App\Services\VnvFoodStationSetupPolicy;
use App\Utils\SiteContext;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$mode = $argv[1] ?? '--dry-run';
if (!in_array($mode, ['--dry-run', '--apply'], true)) {
    fwrite(STDERR, "Usage: php bin/vnv-station-setup-copy.php [--dry-run|--apply]\n");
    exit(2);
}
if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    fwrite(STDERR, "Refusing to run outside the VNV Events tenant.\n");
    exit(1);
}

$slugs = [
    'pasta-station',
    'taco-station',
    'paella-tapas-station-from-27-77-per-guest-min-25',
    'salad-station-19-77-per-guest-minimum-25-guests',
];
$pdo = new PDO((string)($_ENV['DATABASE_URL'] ?? ''), null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec("SET NAMES utf8mb4");
$ownerId = SiteContext::businessOwnerId();
$holders = implode(',', array_fill(0, count($slugs), '?'));
$query = $pdo->prepare("SELECT id, id_owner, site_key, slug, description FROM store_products WHERE id_owner = ? AND site_key IN ('vnvevents','shared','global','all_sites') AND slug IN ($holders) ORDER BY slug, id");
$query->execute([$ownerId, ...$slugs]);
$rows = $query->fetchAll();
$bySlug = [];
foreach ($rows as $row) {
    $slug = (string)$row['slug'];
    if (isset($bySlug[$slug])) {
        throw new RuntimeException("Multiple VNV product rows match $slug; no changes made.");
    }
    $bySlug[$slug] = $row;
}

$pending = [];
foreach ($slugs as $slug) {
    $row = $bySlug[$slug] ?? null;
    if ($row === null) {
        throw new RuntimeException("Missing VNV product $slug; no changes made.");
    }
    $description = (string)$row['description'];
    $legacyCount = substr_count($description, VnvFoodStationSetupPolicy::LEGACY_SETUP_SENTENCE);
    $newCount = substr_count($description, VnvFoodStationSetupPolicy::PUBLIC_MESSAGE);
    if ($legacyCount === 1 && $newCount === 0) {
        $pending[] = $row;
        echo "$slug: replace legacy 2-hour sentence (product #{$row['id']}).\n";
    } elseif ($legacyCount === 0 && $newCount === 1) {
        echo "$slug: already updated (product #{$row['id']}).\n";
    } else {
        throw new RuntimeException("Unexpected setup wording for $slug; no changes made.");
    }
}

echo "OLD: " . VnvFoodStationSetupPolicy::LEGACY_SETUP_SENTENCE . "\n";
echo "NEW: " . VnvFoodStationSetupPolicy::PUBLIC_MESSAGE . "\n";
echo 'Rows pending: ' . count($pending) . "\n";
if ($mode === '--dry-run' || $pending === []) {
    exit(0);
}

$backupDir = dirname(__DIR__) . '/storage/backups/station-setup-copy';
if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
    throw new RuntimeException('Could not create the private product-description backup directory.');
}
$backupPath = $backupDir . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
$backup = json_encode(['created_at_utc' => gmdate(DATE_ATOM), 'owner_id' => $ownerId, 'rows' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$handle = fopen($backupPath, 'x');
if ($handle === false || fwrite($handle, $backup) !== strlen($backup)) {
    if (is_resource($handle)) fclose($handle);
    throw new RuntimeException('Could not write the private product-description backup; no changes made.');
}
fclose($handle);
chmod($backupPath, 0600);

$pdo->beginTransaction();
try {
    $update = $pdo->prepare('UPDATE store_products SET description = :next_description, updated_at = NOW() WHERE id = :id AND id_owner = :owner_id AND site_key = :site_key AND description = :previous_description');
    foreach ($pending as $row) {
        $previous = (string)$row['description'];
        $update->execute([
            ':next_description' => VnvFoodStationSetupPolicy::replaceLegacySetupText($previous),
            ':id' => (int)$row['id'],
            ':owner_id' => $ownerId,
            ':site_key' => (string)$row['site_key'],
            ':previous_description' => $previous,
        ]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException("Product {$row['slug']} changed during the update; transaction rolled back.");
        }
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}

echo 'Updated ' . count($pending) . ' product descriptions. Private backup: ' . $backupPath . "\n";
