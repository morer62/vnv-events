<?php
use App\Services\WaterfrontClub;
use App\Utils\SiteContext;
if (SiteContext::siteKey() !== 'vnvevents') { http_response_code(404); return; }
// Preserve inbound links without retaining the retired invitation flow.
$query = [];
foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'] as $key) {
    $value = $_GET[$key] ?? '';
    if (is_string($value) && $value !== '') $query[$key] = substr(preg_replace('/[^a-z0-9_.-]/i', '', $value), 0, 100);
}
header('Location: ' . WaterfrontClub::url() . ($query ? '?' . http_build_query($query) : ''), true, 301);
exit;
