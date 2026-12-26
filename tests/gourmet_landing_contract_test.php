<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\CateringLandingProductService;
use App\Services\GourmetLandingAttributionService;
use App\Services\GourmetLeadRateLimiter;
use App\Services\GourmetOfflineConversionExporter;

$assertions = 0;
$assert = static function (bool $condition, string $message) use (&$assertions): void {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$variable = (object)['product_type' => 'VARIABLE', 'price' => 0];
$pastaVariations = [
    (object)['name' => 'Pasta Station', 'price' => 19.00, 'promo_price' => 19.00],
    (object)['name' => 'Additional Topping', 'price' => 3.00, 'promo_price' => 3.00],
    (object)['name' => 'Pasta Station + Appetizers', 'price' => 35.00, 'promo_price' => 35.00],
];
$assert(CateringLandingProductService::resolveBasePrice($variable, $pastaVariations, ['fallback_price' => 19.00, 'base_variations' => ['Pasta Station']]) === 19.0, 'Pasta add-on changed the base price.');

$appetizerVariations = [
    (object)['name' => 'THE SIGNATURE COLLECTION (Classic Variety)', 'price' => 21.77, 'promo_price' => 21.77],
    (object)['name' => 'THE OCEAN BLUE COLLECTION (Sushi Experience)', 'price' => 21.77, 'promo_price' => 21.77],
    (object)['name' => 'Extra Bite (+1 appetizer per person)', 'price' => 3.00, 'promo_price' => 3.00],
];
$appetizerConfig = ['fallback_price' => 21.77, 'base_variations' => [
    'THE SIGNATURE COLLECTION (Classic Variety)',
    'THE OCEAN BLUE COLLECTION (Sushi Experience)',
]];
$assert(CateringLandingProductService::resolveBasePrice($variable, $appetizerVariations, $appetizerConfig) === 21.77, 'Extra Bite changed the appetizer base price.');

$fixed = (object)['product_type' => 'FIXED', 'price' => 19.00];
$assert(CateringLandingProductService::resolveBasePrice($fixed, [], ['fallback_price' => 17, 'base_variations' => []]) === 19.0, 'Fixed Store price was not used.');

$message = CateringLandingProductService::buildWhatsappMessage([
    'service_name' => 'Pasta Station',
    'store_price_label' => 'From $19 per guest',
    'ref_code' => 'GA-PASTA-7K3',
], ['event_date' => '2026-12-20', 'guest_count' => '41-75', 'zip' => '33351']);
foreach (['Pasta Station', 'GA-PASTA-7K3', '33351', '2026-12-20'] as $needle) {
    $assert(str_contains($message, $needle), 'WhatsApp message is missing: ' . $needle);
}

$assert(GourmetLandingAttributionService::guestBucketMinimum('25-40') === 25, 'Guest bucket parsing failed.');
$assert(GourmetLandingAttributionService::guestBucketMinimum('fewer-than-25') === 1, 'Under-minimum bucket parsing failed.');
$assert(GourmetLandingAttributionService::classifyZip('33351')['in_area'] === true, 'Broward ZIP should qualify.');
$campusZip = GourmetLandingAttributionService::classifyZip('33199');
$assert($campusZip['in_area'] === true && $campusZip['county'] === 'Miami-Dade County', 'FIU campus ZIP should be in Miami-Dade.');
$assert(GourmetLandingAttributionService::isQualified(
    GourmetLandingAttributionService::minimumEventDate(), '25-40', 25, '33199', 'planner@example.com', ''
), 'An otherwise qualified FIU event should pass the service-area check.');
foreach (['33040', '33455', '33440'] as $zip) {
    $assert(GourmetLandingAttributionService::classifyZip($zip)['in_area'] === false, $zip . ' must be a verified external ZIP.');
}
$assert(GourmetLandingAttributionService::classifyZip('90210')['status'] === 'unknown', 'Unreviewed ZIP must remain unknown.');
$assert(GourmetLandingAttributionService::safeLandingPath('https://vnvevents.com/pasta-station-catering-south-florida/?x=1') === '/pasta-station-catering-south-florida/', 'Safe landing path failed.');
$assert(GourmetLandingAttributionService::safeLandingPath('https://evil.example/') === '/vnv-gourmet/', 'Foreign landing host did not use the hub fallback.');

$controlledNow = new DateTimeImmutable('2026-11-06 12:00:00', GourmetLandingAttributionService::eventTimezone());
$assert(GourmetLandingAttributionService::minimumEventDate($controlledNow) === '2026-11-07', 'Minimum event date must be tomorrow in Eastern Time.');
$assert(!GourmetLandingAttributionService::isFutureEventDate('2026-11-06', $controlledNow), 'Today must not be accepted as a future event date.');
$assert(GourmetLandingAttributionService::isFutureEventDate('2026-11-07', $controlledNow), 'Tomorrow must be accepted.');
$assert(str_ends_with(GourmetLandingAttributionService::conversionTime($controlledNow), '-05:00'), 'Conversion time must include the Eastern offset.');
$assert(GourmetLandingAttributionService::isValidEventTime('18:30'), 'Valid event time was rejected.');
$assert(!GourmetLandingAttributionService::isValidEventTime('25:10'), 'Invalid event time was accepted.');
$assert(GourmetLandingAttributionService::normalizeUsPhone('(754) 332-9259') === '+17543329259', 'US phone normalization failed.');
$assert(GourmetLandingAttributionService::formatUsPhone('17543329259') === '+1 (754) 332-9259', 'US phone formatting failed.');

$assert(GourmetLeadRateLimiter::decision(4, 19)['allowed'], 'Limiter blocked a request before either threshold.');
$assert(!GourmetLeadRateLimiter::decision(5, 5)['allowed'], 'Ten-minute threshold was not enforced.');
$assert(GourmetLeadRateLimiter::decision(5, 5)['reason'] === 'ten_minute_limit', 'Ten-minute reason mismatch.');
$assert(GourmetLeadRateLimiter::decision(0, 20)['reason'] === 'daily_limit', 'Daily threshold was not enforced.');
$assert(GourmetLeadRateLimiter::resolveClientIp(['REMOTE_ADDR' => '198.51.100.2', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9']) === '198.51.100.2', 'Untrusted forwarded IP must be ignored.');

$qualifiedPayload = json_encode([
    'qualified_lead' => true,
    'conversion_time' => '2026-11-06 10:00:00-05:00',
    'attribution' => ['gclid' => 'QA-GCLID'],
]);
$recentLeadTime = new DateTimeImmutable('now', GourmetLandingAttributionService::eventTimezone());
$leads = [
    ['id' => 11, 'status' => 'NEW', 'availability_status' => 'QUALIFIED', 'payload_json' => $qualifiedPayload, 'created_at' => $recentLeadTime->format('Y-m-d H:i:s'), 'converted_order_id' => 501],
    ['id' => 12, 'status' => 'TEST', 'availability_status' => 'QUALIFIED', 'payload_json' => $qualifiedPayload, 'created_at' => $recentLeadTime->format('Y-m-d H:i:s')],
    ['id' => 13, 'status' => 'NEW', 'availability_status' => 'QUALIFIED', 'payload_json' => $qualifiedPayload, 'created_at' => (new DateTimeImmutable('-91 days'))->format('Y-m-d H:i:s')],
    ['id' => 14, 'status' => 'NEW', 'availability_status' => 'QUALIFIED', 'payload_json' => json_encode(['qualified_lead' => true, 'attribution' => []]), 'created_at' => $recentLeadTime->format('Y-m-d H:i:s')],
];
$snapshot = static fn(int $orderId): array => [
    'order' => (object)['id' => $orderId, 'status' => 'CONFIRMED'],
    'payments' => [(object)['net_amount' => 500, 'paid_at' => '2026-11-06 11:30:00']],
    'totals' => ['net_paid' => 500, 'total' => 950],
];
$rows = GourmetOfflineConversionExporter::candidates($leads, $snapshot);
$assert(count($rows) === 2, 'Exporter must create qualified and booked rows while excluding test, expired and unattributed leads.');
$assert($rows[0]['click_id_type'] === 'gclid' && $rows[0]['click_id'] === 'QA-GCLID', 'Exporter lost the click identifier.');
$assert((float)$rows[1]['value'] === 950.0, 'Booked conversion must carry the order value.');
$existing = [$rows[0]['conversion_action'] . '|' . $rows[0]['order_id'] => true, $rows[1]['conversion_action'] . '|' . $rows[1]['order_id'] => true];
$assert(GourmetOfflineConversionExporter::candidates([$leads[0]], $snapshot, $existing) === [], 'Exporter is not idempotent.');
$csv = GourmetOfflineConversionExporter::csv($rows);
foreach (['Google Click ID', 'Conversion Name', 'Conversion Currency', 'QA-GCLID'] as $needle) {
    $assert(str_contains($csv, $needle), 'Offline CSV is missing: ' . $needle);
}

$modalSource = 'gourmet_landing_corporate';
$modalServices = ['Corporate Catering'];
$modalClick = ['gclid' => 'ABC_Fixture-001', 'utm_source' => 'google', 'qualified_lead' => '1', 'phone' => 'test'];
$meta = GourmetLandingAttributionService::modalMetadata($modalSource, $modalServices, $modalClick);
$assert(isset($meta['conversion_time']) && $meta['attribution']['gclid'] === 'ABC_Fixture-001', 'Missing corporate click or timestamp.');
$assert(!isset($meta['qualified_lead']) && !isset($meta['attribution']['phone']), 'User-supplied qualification or unknown details leaked.');
foreach (['public_home_modal', 'corporate_events', 'gourmet_landing_unknown'] as $source) {
    $assert(GourmetLandingAttributionService::modalMetadata($source, $modalServices, $modalClick) === [], 'Unrelated form attributed.');
}
foreach ([[], ['Wedding Planner']] as $services) {
    $assert(GourmetLandingAttributionService::modalMetadata($modalSource, $services, $modalClick) === [], 'Unrelated service attributed.');
}
foreach ([[], ['gclid' => ['array']], ['gclid' => '=invalid'], ['wbraid' => 'X', 'gclid' => 'Y'], ['gclid' => 'Z', 'utm_source' => 'facebook']] as $invalid) {
    $assert(GourmetLandingAttributionService::modalMetadata($modalSource, $modalServices, $invalid) === [], 'Invalid or ambiguous click recorded.');
}
$assert(GourmetLandingAttributionService::modalMetadata($modalSource, $modalServices, ['vnv_test' => '1'] + $modalClick) === ['is_test' => true], 'Test clicks must be excluded.');
foreach (['gbraid', 'wbraid'] as $type) {
    $other = GourmetLandingAttributionService::modalMetadata('gourmet_comparison_landing', ['Crepes Station'], [$type => 'ID_other']);
    $assert($other['attribution'][$type] === 'ID_other', 'Comparison page lost its click.');
}
$modalPayload = ['source' => $modalSource, 'selected_services' => $modalServices] + $meta;
$request = ['id' => 202, 'source' => 'public_multistep', 'status' => 'NEW', 'payload_json' => json_encode($modalPayload)];
$qualified = ['status' => 'QUALIFIED', 'availability_checked_at' => '2026-12-21 15:00:00+00:00'] + $request;
$booked = ['id' => 203, 'converted_order_id' => 502] + $request;
$candidateRows = GourmetOfflineConversionExporter::candidates([
    $request,
    $qualified,
    $booked,
    ['id' => 204] + $booked,
    ['id' => 205, 'source' => 'manychat'] + $qualified,
    ['id' => 206, 'payload_json' => json_encode(['source' => 'corporate_events'] + $modalPayload)] + $qualified,
    ['id' => 207, 'payload_json' => json_encode(['qualified_lead' => true] + $modalPayload)] + $request,
    ['id' => 208, 'payload_json' => json_encode(['is_test' => true] + $modalPayload)] + $qualified,
], $snapshot);
$assert(array_column($candidateRows, 'order_id') === ['lead-202-qualified', 'order-502-booked'], 'Wrong CRM eligibility or duplicate paid order.');
$assert(array_column($candidateRows, 'lead_id') === [202, 203], 'Wrong lead attributed.');
$assert($candidateRows[0]['conversion_time'] === '2026-12-21 10:00:00-05:00', 'Qualification time was replaced by the form submission time.');
$assert(GourmetOfflineConversionExporter::candidates([$booked], static fn(int $id): array => ['totals' => ['net_paid' => 0]]) === [], 'Unpaid order exported.');
$assert(GourmetOfflineConversionExporter::candidates([$booked], static fn(int $id): array => ['order' => ['status' => 'CANCELLED'], 'totals' => ['net_paid' => 500]]) === [], 'Cancelled order exported.');

$campaign = file_get_contents(dirname(__DIR__) . '/src/views/templates/components/gourmetCampaign.js.twig');
foreach (['gclid', 'gbraid', 'wbraid', 'SameSite=Lax', 'vnv_ads_session', 'gourmet_campaign['] as $needle) {
    $assert(str_contains($campaign, $needle), 'Missing Gourmet campaign contract: ' . $needle);
}
$template = file_get_contents(dirname(__DIR__) . '/src/views/templates/pages/cateringServiceLanding.twig');
foreach (['call_click', 'whatsapp_click', 'gourmetCampaign.js.twig', 'data-vnv-open-request'] as $needle) {
    $assert(str_contains($template, $needle), 'Landing template missing contract: ' . $needle);
}
$assert(!str_contains($template, 'data-cl-form') && !str_contains($template, '/api/public/gourmet-lead'), 'Catering landings must not render the retired short form.');
$assert(str_contains($template, "'burger': 'artisan-burger-station'") && str_contains($template, "'brunch': 'brunch-stations'"), 'Every station must route to New Request.');
$assert(!str_contains($template, "submit',function(event){const phone=form.phone.value.replace(/\\D/g,''),email=form.email.value.trim();if(phone.length<10&&!email){event.preventDefault();alert('Please enter a phone number or email address.');return;}track('generate_lead')"), 'Lead conversion is still emitted before persistence.');
$assert(
    str_contains($template, 'templates/components/publicEventRequestModal.html.twig')
    && str_contains($template, "request_form_source: 'gourmet_landing_' ~ page.service_key"),
    'Organic Gourmet landings must load the New Request modal used by the shared header.'
);
$comparison = file_get_contents(dirname(__DIR__) . '/src/views/public/pages/catering-stations-south-florida/index.twig');
foreach (['data-vnv-open-request', 'gourmetCampaign.js.twig', 'vnvRequestModal'] as $needle) {
    $assert(str_contains($comparison, $needle), 'Comparison Ads mode missing contract: ' . $needle);
}
$assert(!str_contains($comparison, 'data-cs-form') && !str_contains($comparison, '/api/public/gourmet-lead'), 'Comparison landing must not render the retired short form.');
$assert(
    str_contains($comparison, 'templates/components/publicEventRequestModal.html.twig')
    && str_contains($comparison, "request_form_source: large_event|default(false) ? 'gourmet_large_events' : 'gourmet_comparison_landing'"),
    'Organic comparison landing must load the New Request modal used by the shared header.'
);
$assert(is_file(dirname(__DIR__) . '/src/views/public/pages/appetizer-catering-south-florida/index.php'), 'Appetizer landing is missing.');

$assert(CateringLandingProductService::isGourmetRequest('gourmet_large_events', ['Catering']), 'Missing large event attribution.');
$assert(!CateringLandingProductService::isGourmetRequest('gourmet_large_events', ['DJ & Karaoke']), 'Mismatched attribution.');
$levelOneHome = file_get_contents(dirname(__DIR__) . '/src/views/panel/level1/home/index.php');
foreach (["metadata['conversion_time']", "DateTimeZone('America/New_York')", " . ' ET'"] as $needle) {
    $assert(str_contains($levelOneHome, $needle), 'Level 1 request timestamps must use the authoritative Eastern Time conversion: ' . $needle);
}

$leadEndpoint = file_get_contents(dirname(__DIR__) . '/src/views/api/public/gourmet-lead/index.php');
foreach (['beginTransaction', 'commit()', 'rollback()', 'GourmetLeadRateLimiter', 'http_response_code(429)', "'setup_minutes' => 0", "'is_test' =>", "'lead_id' => \$requestId", "'lead_form' => 'gourmet_short_form'", "'lead_qualified' => \$qualified"] as $needle) {
    $assert(str_contains($leadEndpoint, $needle), 'Lead endpoint missing contract: ' . $needle);
}
$assert(str_contains($leadEndpoint, 'isValidEventTime($eventTime)'), 'Lead endpoint does not validate event time.');
$assert(str_contains($leadEndpoint, "'event_address' => \$eventAddress . ' · ZIP ' . \$zip"), 'Lead endpoint does not persist the full event location.');
$baseTemplate = file_get_contents(dirname(__DIR__) . '/src/views/templates/base.twig');
foreach (['vnvTrackMarketingEvent', "window.gtag('event', eventName, payload)", "window.vnvTrackMarketingEvent('generate_lead'"] as $needle) {
    $assert(str_contains($baseTemplate, $needle), 'Global marketing measurement missing contract: ' . $needle);
}
$eventRequestEndpoint = file_get_contents(dirname(__DIR__) . '/src/views/api/public/event-request/index.php');
foreach (['PublicEventRequestReceipt::issue($_SESSION, $requestId, $formSource)', '?receipt=', 'GourmetLandingAttributionService::modalMetadata(', "'source' => 'public_multistep'"] as $needle) {
    $assert(str_contains($eventRequestEndpoint, $needle), 'Public event request conversion redirect missing contract: ' . $needle);
}
$clickEndpoint = file_get_contents(dirname(__DIR__) . '/src/views/api/public/gourmet-track/index.php');
$assert(str_contains($clickEndpoint, "'setup_minutes' => 0"), 'WhatsApp tracking must satisfy Ophyra setup_minutes.');
$assert(str_contains($clickEndpoint, "'is_test' =>"), 'WhatsApp tracking must preserve the test marker.');
$purgeCommand = file_get_contents(dirname(__DIR__) . '/bin/purge-gourmet-test-leads.php');
foreach (["status='TEST'", "empty(\$payload['is_test'])", '--confirm=PURGE-GOURMET-TEST-LEADS', 'beginTransaction', 'rollback'] as $needle) {
    $assert(str_contains($purgeCommand, $needle), 'Safe test-lead purge is missing: ' . $needle);
}

$serviceSource = file_get_contents(dirname(__DIR__) . '/src/Services/CateringLandingProductService.php');
$assert(str_contains($serviceSource, "'canonical' => (string)(\$page['canonical_url']"), 'Landing SEO view data must provide the canonical URL explicitly.');
$assert(!str_contains($serviceSource, "'meal_box_price' => 12.50"), 'Corporate meal-box price remains hardcoded in PHP.');

$seoSources = file_get_contents(dirname(__DIR__) . '/src/Services/PublicSeoService.php')
    . file_get_contents(dirname(__DIR__) . '/src/views/public/pages/faq/index.php');
$assert(!str_contains($seoSources, "'@type' => 'AggregateRating'"), 'Self-published AggregateRating remains in global schema.');
$assert(!str_contains($seoSources, "'@type' => 'Review'"), 'Self-published Review remains in global schema.');

echo "Gourmet landing contract OK: {$assertions} assertions\n";
