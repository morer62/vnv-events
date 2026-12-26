<?php
// Exercise the existing entry point without sending mail or creating live contacts.
namespace {
    class Records { public static array $request = [], $lead = [], $deals = [], $mail = []; }
    class Redirect extends \RuntimeException {}
    function expect($condition, string $message): void { if (!$condition) throw new \RuntimeException($message); }
}
namespace App\Utils {
    class Router {
        public static $submit;
        public function post($fn) { self::$submit = $fn; }
        public function run() {}
    }
    class LocationUtils {
        public static function pathFor($path) { return '/' . $path; }
        public static function redirectTo($path) { throw new \Redirect($path); }
        public static function redirectInternal($path) { throw new \Redirect($path); }
    }
    class MessageUtil { public static array $last = []; public static function setMessage(...$args) { self::$last = $args; } }
}
namespace App\Services {
    class LoginService { public static function getSession() { return null; } }
    class EmailService {
        public function __construct($owner) {}
        public function sendBulkEmail($recipients, $subject, $body) {
            \Records::$mail[] = [$recipients, $subject, $body];
            return array_fill_keys($recipients, true);
        }
    }
}
namespace App\Repositories {
    class EventRequestRepository { public function createFromPublicForm($data) { \Records::$request = $data; return 123; } }
    class LeadIntakeRepository { public function upsert($owner, $data) { \Records::$lead = $data; } }
    class CommercialPartnershipRepository {
        public function createPublicOpportunity($owner, $site, $program, $data) { \Records::$deals[] = [$program, $data]; }
    }
}
namespace {
    $base = dirname(__DIR__);
    require $base . '/src/Services/VnvProductionCatalog.php';
    require $base . '/src/Services/CauseOnCueIntake.php';
    require $base . '/src/Services/VnvCommercialIntake.php';
    require $base . '/src/Services/PublicRequestNotification.php';
    require $base . '/src/Services/PublicEventRequestReceipt.php';
    require $base . '/src/Services/GourmetLandingAttributionService.php';
    require $base . '/src/Services/CateringLandingProductService.php';
    require $base . '/src/views/api/public/event-request/index.php';
    $_SESSION = [];
    $expectReceipt = static function (Redirect $redirect): void {
        expect((bool)preg_match('~^/sucess-request/\?receipt=([a-f0-9]{32})$~',$redirect->getMessage(),$parts),'Expected an opaque success redirect');
        $receipt=\App\Services\PublicEventRequestReceipt::take($_SESSION,$parts[1]);
        expect(($receipt['event_id'] ?? null)==='event-request-123','The saved lead was not tracked');
        expect(\App\Services\PublicEventRequestReceipt::take($_SESSION,$parts[1])===null,'Receipt can be replayed');
    };
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_ENV['VNV_EVENTS_OWNER_ID'] = 2;
    $common = ['event_address'=>'Test venue','event_date'=>'2027-03-02','event_time'=>'18:30',
        'full_name'=>'Example Contact','email'=>'example@example.invalid','phone'=>'3055550100','guest_count'=>75,
        'contact_consent'=>'1','details'=>'Please contact me','organization_name'=>'Sample Organization',
        'budget_range'=>'$12,000','project_event_type'=>'Reception','form_source'=>'production_store'];
    $cases = [
        [['Appetizers','Chairs'],null],
        [['Event Planner','Wedding Planner','Event Coordinator'],null],
        [['Production Essential'],'CORPORATE'],
        [['Full Event Production','Appetizers'],'CORPORATE'],
        [['Full Event Production Plus'],'CORPORATE'],
        [['Advanced Production'],'CORPORATE'],
        [['Brand Activation'],'ACTIVATION'],
        [['Sponsorship Opportunities'],'CORPORATE'],
        [['Event Software Demo'],'CORPORATE'],
    ];
    foreach ($cases as [$categories, $program]) {
        Records::$deals = Records::$mail = [];
        $_POST = $common + ['selected_services'=>json_encode($categories)];
        try { (\App\Utils\Router::$submit)(); throw new \RuntimeException('No redirect'); }
        catch (Redirect $r) { $expectReceipt($r); }
        expect(json_decode(Records::$request['selected_services'],true) === $categories, 'Selected services changed');
        expect(Records::$lead['external_id'] === 'event-request-123', 'Missing CRM lead');
        expect(Records::$lead['contact_name'] === $_POST['full_name'], 'Missing contact');
        expect(count(Records::$mail) === 1 && count(Records::$mail[0][0]) === 3, 'Missing existing notification');
        expect(count(Records::$deals) === (int)($program !== null), 'Unexpected secondary pipeline');
        if ($program) {
            expect(Records::$deals[0][0] === $program && Records::$deals[0][1]['organization_name'] === 'Sample Organization','Wrong partner routing');
            expect(str_contains(Records::$mail[0][2], 'Reception') && str_contains(Records::$request['details'], '$12,000'), 'Missing commercial context');
        } elseif (in_array('Wedding Planner', $categories, true)) {
            expect(str_contains(Records::$request['details'], 'Wedding Planner (Up to 100 guests) — $1,500'), 'Missing wedding guest tier');
            expect(str_contains(Records::$request['details'], 'Day Coordinator (Up to 100 guests) — $850'), 'Missing separate coordinator fee');
            expect(!str_contains(Records::$request['details'], 'Sample Organization'), 'Corporate fields leaked into planning');
        } else expect(Records::$request['details'] === 'Please contact me', 'Corporate fields leaked into traditional request');
    }
    foreach (['gourmet_landing_corporate', 'public_home_modal'] as $source) {
        Records::$request = Records::$lead = Records::$mail = Records::$deals = [];
        $_POST = ['form_source' => $source, 'selected_services' => '["Corporate Catering"]',
            'gourmet_campaign' => ['gbraid' => 'Fixture_123', 'qualified_lead' => true]] + $common;
        try { (\App\Utils\Router::$submit)(); } catch (Redirect $r) { $expectReceipt($r); }
        $payload = json_decode(Records::$lead['payload_json'], true);
        expect(($payload['attribution']['gbraid'] ?? null) === ($source === 'public_home_modal' ? null : 'Fixture_123'), 'Wrong click association');
        expect(Records::$lead['status'] === 'NEW' && !isset($payload['qualified_lead']), 'Form self-qualified');
        expect(!Records::$deals && !str_contains(Records::$mail[0][2], 'Fixture_123'), 'Tracking leaked into production or email');
    }
    foreach ([0=>null,75=>1500,100=>1500,101=>2950,300=>2950,301=>3750,500=>3750] as $guests => $price) {
        $plan = \App\Services\VnvCommercialIntake::project(['Event Planner'], ['guest_count'=>$guests]);
        expect($price === null ? $plan['notes'] === '' : str_contains($plan['notes'], '$'.number_format($price)), 'Incorrect request tier at '.$guests.' guests');
    }
    foreach ([501, 1001] as $guests) {
        foreach (['Event Planner', 'Wedding Planner', 'Event Coordinator', 'Brand Activation'] as $service) {
            $plan = \App\Services\VnvCommercialIntake::project([$service], ['guest_count'=>$guests]);
            expect(str_contains(strtolower($plan['notes']), 'custom quote') && !str_contains($plan['notes'], '$'), 'Expected an unpriced custom quote for '.$service);
            if ($service === 'Event Coordinator') expect(str_contains($plan['notes'], 'two coordinators plus assistants'), 'Missing large-event staffing scope');
        }
    }
    // The requested brochure package is a preference. Sales receives an attendance-based
    // estimate only when the visitor has supplied an actual daily count and duration.
    foreach ([100 => 5350, 101 => 7350, 300 => 7350, 301 => 8500, 500 => 8500, 501 => null] as $guests => $expected) {
        Records::$request = Records::$lead = Records::$mail = Records::$deals = [];
        $_POST = $common + ['selected_services' => json_encode(['Production Essential', 'Event Coordinator', 'Event Planner']),
            'peak_daily_guests' => $guests, 'event_days' => 3, 'sponsor_count' => 45, 'vendor_count' => 65];
        try { (\App\Utils\Router::$submit)(); } catch (Redirect $r) {
            $expectReceipt($r);
        }
        $notes = Records::$request['details'];
        $payload = json_decode(Records::$lead['payload_json'], true);
        expect(Records::$request['guest_count'] === $guests && $payload['peak_daily_guests'] === $guests && $payload['event_days'] === 3, 'Daily details lost by Intake');
        expect(Records::$deals[0][1]['desired_outcomes'] === $notes && str_contains(Records::$mail[0][2], 'Number of event days: 3'), 'Missing quantities in CRM or notification');
        expect(!str_contains($notes, 'Day Coordinator (') && !str_contains($notes, 'Event Planner ('), 'Bundled team double charged');
        expect($expected === null
            ? str_contains($notes, 'custom quote from $6,500') && !str_contains($notes, '$1,500')
            : str_contains($notes, '$'.number_format($expected)) && str_contains($notes, '2 additional days at $1,500 each'),
            'Incorrect three-day estimate at '.$guests.' daily guests');
    }
    foreach ([['guest_count' => 700], ['peak_daily_guests' => 250], ['event_days' => 2]] as $partial) {
        $plan = \App\Services\VnvCommercialIntake::project(['Event Production'], $partial);
        expect(!str_contains($plan['notes'], '$') && !str_contains($plan['notes'], 'custom quote'), 'Estimated an unconfirmed production quantity');
    }
    $standalone = \App\Services\VnvCommercialIntake::project(['Brand Activation'], ['event_days'=>3, 'peak_daily_guests'=>260]);
    expect($standalone['event_days'] === null && $standalone['peak_daily_guests'] === null, 'Production counts leaked into standalone activation');
    foreach ([['event_days'=>0], ['event_days'=>'-1'], ['peak_daily_guests'=>'3.5'], ['peak_daily_guests'=>['500']]] as $invalid) {
        Records::$request = Records::$deals = Records::$mail = [];
        $_POST = $common + ['selected_services'=>'["Full Event Production"]'] + $invalid;
        try { (\App\Utils\Router::$submit)(); } catch (Redirect $r) { expect($r->getMessage() === '/', 'Invalid count accepted'); }
        expect(!Records::$request && !Records::$deals && !Records::$mail, 'Invalid counts persisted');
    }
    $_POST['contact_consent'] = '';
    Records::$request = Records::$mail = [];
    try { (\App\Utils\Router::$submit)(); } catch (Redirect $r) { expect($r->getMessage() === '/', 'Consent error route'); }
    expect(!Records::$request && !Records::$mail, 'Unconsented request saved');
    echo count($cases) . " service routes, six production tier boundaries, partial and invalid counts, and consent checks passed. No external mail or live records.\n";
}
