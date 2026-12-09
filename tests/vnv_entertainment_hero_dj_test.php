<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Services/VnvCommercialCatalog.php';

use App\Services\VnvCommercialCatalog;

$hero = VnvCommercialCatalog::divisionLanding('entertainment-media')['editorial'];
assert($hero['hero_image'] === 'assets/images/case-studies/victoria-venezuela-2026-P4049.webp');
assert($hero['hero_alt'] === 'VNV Events DJ mixing music at the Victoria Venezuela Foundation golf tournament');
$imageSize = getimagesize(dirname(__DIR__) . '/public/' . $hero['hero_image']);
assert($imageSize !== false);
assert($imageSize[0] === 1600 && $imageSize[1] === 1066 && $imageSize[2] === IMAGETYPE_WEBP);

echo "Entertainment & Media hero uses the verified DJ photo.\n";
