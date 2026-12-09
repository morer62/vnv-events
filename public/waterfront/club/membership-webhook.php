<?php
declare(strict_types=1);
$waterfrontRoot = dirname(__DIR__, 3) . '/waterfront-platform';
require_once $waterfrontRoot . '/src/bootstrap.php';
require $waterfrontRoot . '/src/mount.php';
waterfrontMountedRequest(true);
require $waterfrontRoot . '/public/membership-webhook.php';
