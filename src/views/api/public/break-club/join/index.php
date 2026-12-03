<?php
use App\Services\WaterfrontClub;
use App\Utils\SiteContext;
if (SiteContext::siteKey() !== 'vnvevents') { http_response_code(404); return; }
// Cached forms must not create legacy memberships or transfer old consent.
header('Cache-Control: no-store');
header('Location: ' . WaterfrontClub::url() . '#interest', true, 303);
exit;
