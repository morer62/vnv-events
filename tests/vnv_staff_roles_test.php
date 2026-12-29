<?php

declare(strict_types=1);

use App\Services\HashService;
use App\Services\VnvCandidateAccess;
use App\Services\VnvRecruitment;
use App\Services\VnvStaffRoles;
use App\Repositories\VnvStaffRolesRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

function checkStaff(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function denied(callable $case): void
{
    try {
        $case();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Expected a refusal.');
}

$roles = VnvRecruitment::roles();
$sql = file_get_contents(dirname(__DIR__) . '/db/migrations/20261229_vnv_staff_roles.sql');
checkStaff(count(VnvRecruitment::DEPARTMENTS) === 4 && count($roles) === 16, 'Unexpected catalog shape');
foreach ($roles as $key => $role) {
    checkStaff(str_contains($sql, "('$key','{$role['department']}','{$role['label']}',"), "Role mismatch: $key");
}
checkStaff(VnvStaffRolesRepository::subject(50, 2) === 'a2', 'Stable subject across activation');
checkStaff(VnvStaffRolesRepository::subject(2, null) === 'u2', 'Separate legacy identity');
denied(static fn() => VnvStaffRolesRepository::subject(0, null));
$summary = VnvStaffRoles::summary([
    'dj' => (object)['label' => 'DJ'], 'host' => (object)['label' => 'MC'],
    'staff' => (object)['label' => 'Crew'], 'bar' => (object)['label' => 'Bartender'],
], [
    'dj' => (object)['status' => 'approved'], 'host' => (object)['status' => 'requested'],
    'staff' => (object)['status' => 'interview'], 'bar' => (object)['status' => 'revoked'],
]);
checkStaff($summary === ['approved' => ['DJ'], 'pending' => ['MC', 'Crew']], 'Only approved and pending roles');

$weekly = array_fill_keys(array_keys(VnvRecruitment::WEEKDAYS), ['status' => 'unavailable']);
$weekly['mon'] = ['status' => 'available', 'start' => '18:00', 'end' => '02:00'];
$weekly = json_decode(VnvRecruitment::weeklySchedule($weekly), true, 8, JSON_THROW_ON_ERROR);
checkStaff(VnvStaffRoles::covers($weekly, '2027-01-04', '19:00:00', '02:00:00'), 'Overnight shift');
checkStaff(VnvStaffRoles::covers($weekly, '2027-01-05', '00:00', '01:30'), 'Previous night');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-01-04', '17:59', '19:00'), 'Early arrival');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-01-04', '20:00', '02:01'), 'Overrun');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-01-04', '18:00', '18:00'), 'Zero length');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-02-29', '18:00', '20:00'), 'Bad event date');
checkStaff(!VnvStaffRoles::covers([], '2027-01-04', '18:00', '20:00'), 'Missing schedule');
$order = (object)['event_date' => '2027-01-04', 'start_time' => '19:00', 'end_time' => '22:00'];
checkStaff(VnvStaffRoles::matches($order, 'staff', ['dj' => true], 'dj', $weekly), 'Approved staff');
checkStaff(!VnvStaffRoles::matches($order, 'staff', ['dj' => true], 'host', $weekly), 'Other role');
checkStaff(!VnvStaffRoles::matches($order, 'withdrawn', ['dj' => true], 'dj', $weekly), 'Withdrawn');
checkStaff(!VnvStaffRoles::matches($order, 'staff', [], '', $weekly), 'No approved roles');
checkStaff(!VnvStaffRoles::matches($order, 'staff', ['dj' => true], 'dj', null), 'Unspecified availability');
denied(static fn() => VnvRecruitment::weeklySchedule(['mon' => $weekly['mon']]));
$weekly['tue'] = ['status' => 'available', 'start' => '02:00', 'end' => '07:00'];
checkStaff(VnvStaffRoles::covers($weekly, '2027-01-04', '18:00', '07:00'), 'Continuous shifts');
$weekly['tue']['start'] = '02:01';
checkStaff(!VnvStaffRoles::covers($weekly, '2027-01-04', '18:00', '07:00'), 'One minute gap');
$weekly['tue'] = ['status' => 'available', 'start' => '02:00', 'end' => '01:00'];
$weekly['wed'] = ['status' => 'available', 'start' => '01:00', 'end' => '10:00'];
checkStaff(VnvStaffRoles::covers($weekly, '2027-01-04', '19:00', '10:00', '2027-01-06'), 'Continuous multi-day availability');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-01-04', '19:00', '10:01', '2027-01-06'), 'Multi-day overrun');
checkStaff(!VnvStaffRoles::covers($weekly, '2027-03-14', '02:30', '03:30'), 'Nonexistent local time');
$order->id = 1;
$other = (object)['id' => 2, 'event_date' => '2027-01-03', 'start_time' => '18:00', 'end_time' => '19:01',
    'event_end_date' => '2027-01-04'];
checkStaff(VnvStaffRoles::overlaps($order, $other), 'Multi-day overlap');
$other->end_time = '19:00';
checkStaff(!VnvStaffRoles::overlaps($order, $other), 'Touching endpoints are not overlapping');
$other->id = 1;
$other->end_time = '19:01';
checkStaff(!VnvStaffRoles::overlaps($order, $other), 'Own order is excluded');

$request = (object)['status' => 'requested'];
VnvStaffRoles::confirmExisting('u42',null,'approved',true,2);
denied(static fn() => VnvStaffRoles::confirmExisting('a42',null,'approved',true,2));
denied(static fn() => VnvStaffRoles::confirmExisting('u42',null,'approved',false,42));
denied(static fn() => VnvStaffRoles::confirmExisting('u42',$request,'approved',true,2));
denied(static fn() => VnvStaffRoles::confirmExisting('u42',(object)['status'=>'revoked'],'approved',true,2));
$interview = (object)['status' => 'interview', 'interview_at' => '2020-01-01 12:00:00'];
$future = (new DateTimeImmutable('+1 day', new DateTimeZone('America/New_York')))->format('Y-m-d\TH:i');
checkStaff(VnvStaffRoles::next(null, 'requested', null, false, false) === null, 'Request allowed');
denied(static fn() => VnvStaffRoles::next($request, 'approved', null, true, true));
denied(static fn() => VnvStaffRoles::next($request, 'interview', $future, false, true));
denied(static fn() => VnvStaffRoles::next($interview, 'approved', null, false, true));
denied(static fn() => VnvStaffRoles::next($interview, 'approved', null, true, false));
denied(static fn() => VnvStaffRoles::next($request, 'interview', '2020-01-01T00:00', true, true));
checkStaff(VnvStaffRoles::next($interview, 'approved', null, true, true) === $interview->interview_at, 'Past interview');
checkStaff(VnvStaffRoles::next((object)['status' => 'revoked'], 'requested', null, false, true) === null, 'Reapply');
denied(static fn() => VnvStaffRoles::next((object)['status' => 'approved'], 'requested', null, false, true));

$secret = bin2hex(random_bytes(16));
$hash = VnvCandidateAccess::passwordHash($secret, $secret);
checkStaff(HashService::verifyPassword($secret, $hash), 'Existing password service');
denied(static fn() => VnvCandidateAccess::passwordHash('short', 'short'));
denied(static fn() => VnvCandidateAccess::passwordHash($secret, $secret . 'x'));
denied(static fn() => VnvCandidateAccess::verificationHash('bad-token'));
$_SESSION = [];
checkStaff(VnvCandidateAccess::currentId() === 0, 'Anonymous');
$_SESSION['vnv_candidate_session'] = ['id' => 7, 'until' => time() + 100];
checkStaff(VnvCandidateAccess::currentId() === 7 && !isset($_SESSION['user']), 'Isolated applicant');
$_SESSION['user'] = new stdClass();
checkStaff(VnvCandidateAccess::currentId() === 0, 'No mixed user sessions');
unset($_SESSION['user']);
$_SESSION['vnv_candidate_session'] = ['id' => 7, 'until' => time() - 1];
checkStaff(VnvCandidateAccess::currentId() === 0, 'Expired session');

$views = dirname(__DIR__) . '/src/views';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($views));
foreach (['path','asset_for','trans','csrf_token','get_csrf','contain_permission'] as $function) {
    $twig->addFunction(new Twig\TwigFunction($function, static fn(string $value = '') => $value));
}
foreach ([
    'public/work-with-us/candidate/index.twig', 'public/pages/work-with-us/index.twig',
    'panel/level4/staff-roles/index.twig', 'panel/shared/staff/_roles.twig', 'panel/level1/staff/index.twig',
    'panel/shared/staff/_invite_filter.twig',
] as $template) {
    $twig->load($template);
}
$html = $twig->render('public/work-with-us/candidate/index.twig', [
    'account' => (object)['first_name' => '<script>', 'last_name' => 'Example', 'status' => 'new'],
    'stages' => VnvRecruitment::STAGES, 'choices' => ['dj'], 'catalog' => $roles, 'reviews' => [], 'csrf' => 'test',
]);
checkStaff(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'Applicant escaping');
checkStaff(!str_contains($html, 'panel/'), 'No internal panel links');
echo "VNV staff roles: catalog, transitions, availability, candidate isolation and templates passed.\n";
