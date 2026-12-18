<?php

declare(strict_types=1);

use App\Services\SeoFilesGeneratorService;

if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();
if (($argv[1] ?? '') !== '--apply') {
    fwrite(STDERR,"Usage: php bin/publish-vnv-institutional-discovery.php --apply\n");
    exit(2);
}
foreach ((new SeoFilesGeneratorService())->publishVnvInstitutionalDiscovery() as $result) {
    echo $result['file_type'], ': ', $result['status'], ' (', $result['items_count'], ")\n";
    if ($result['status'] !== 'success') exit(1);
}
