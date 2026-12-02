<?php

use App\Utils\LocationUtils;
use App\Utils\SiteContext;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    return;
}

$query = $_GET;
unset($query['url']);
$target = LocationUtils::pathFor('store-categories/');
header('Location: ' . $target . ($query ? '?' . http_build_query($query) : ''), true, 301);
exit;
