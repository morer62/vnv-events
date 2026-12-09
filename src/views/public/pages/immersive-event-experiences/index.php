<?php
declare(strict_types=1);

use App\Utils\LocationUtils;
use App\Utils\SiteContext;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

header('Location: ' . LocationUtils::pathFor('event-branding-printing-south-florida/'), true, 301);
return;
