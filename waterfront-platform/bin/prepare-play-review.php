<?php
declare(strict_types=1);
// CLI only. The four random passwords arrive on stdin, never in Git, logs or command arguments.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';

try {
    if (($argv[1] ?? '') === '--add-applicant') {
        PlayReview::select('', 'admin' . PlayReview::DOMAIN);
        PlayReview::addApplicant();
        echo "Sample applicant is available.\n";
        exit;
    }
    $credentials = json_decode(stream_get_contents(STDIN, 4096), true, 4, JSON_THROW_ON_ERROR);
    if (!is_array($credentials) || array_keys($credentials) !== PlayReview::ROLES || count(array_unique($credentials)) !== 4) {
        throw new RuntimeException('Expected four unique passwords.');
    }
    foreach ($credentials as $password) {
        if (!is_string($password) || !preg_match('/\A[a-zA-Z0-9_-]{24,64}\z/D', $password)) {
            throw new RuntimeException('Invalid review password.');
        }
    }
    umask(0077);
    $target = PlayReview::path();
    $dir = dirname($target);
    if (is_link(dirname($dir)) || is_link($dir) || file_exists($target) || is_link($target)
        || (!is_dir($dir) && !mkdir($dir, 0700, true))) {
        throw new RuntimeException('Review already exists or private storage is unavailable.');
    }
    $file = $dir . '/new-' . bin2hex(random_bytes(16)) . '.sqlite';
    PlayReview::prepare($file);
    $db = new PDO('sqlite:' . $file, options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA application_id=0x57465239');
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    WaterfrontIdentityRepository::install($db);
    MembershipBilling::install($db);
    Crm::install($db);
    ServiceArea::install($db);
    $mail = [];
    $club = new Club($db, static function ($email, $purpose, $token) use (&$mail) {
        $mail[$email][$purpose] = $token;
    });
    $names = ['member'=>'Alex Demo', 'partner'=>'Riley Demo', 'admin'=>'Club Demo', 'staff'=>'Jordan Demo'];
    $ids = [];
    foreach ($credentials as $role => $password) {
        $email = $role . PlayReview::DOMAIN;
        $club->signup(['name'=>$names[$role], 'email'=>$email, 'password'=>$password, 'county'=>'Broward',
            'program'=>$role === 'partner' ? 'sponsor' : 'member', 'adult_terms'=>true]);
        $club->confirm(['token'=>$mail[$email]['verify']],true);
        if (in_array($role, ['admin','staff'],true)) {
            $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$email]);
        }
        $ids[$role] = $db->query("SELECT id FROM club_users WHERE email=" . $db->quote($email))->fetchColumn();
    }
    $db->exec('DELETE FROM club_limits');
    $users = [];
    foreach ($credentials as $role => $password) {
        $token = $club->login(['email'=>$role . PlayReview::DOMAIN, 'password'=>$password])['token'];
        $users[$role] = $club->user($token);
        $club->logout($token);
    }
    $admin = $users['admin'];
    $zone = new DateTimeZone('America/New_York');
    $now = new DateTimeImmutable('now', $zone);
    $expiry = $now->modify('+1 year')->format('Y-m-d');
    $club->grantCourtesyTerm($admin, $ids['member'], 'member', $expiry, 'Google Play reviewer access only.');
    $club->sponsors()->save($users['partner'], ['organization'=>'Demo Atelier', 'description'=>'Sample workshop host for app review.']);
    $club->sponsors()->review($admin, $ids['partner'], true);
    $club->grantCourtesyTerm($admin, $ids['partner'], 'sponsor', $expiry, 'Google Play reviewer access only.');
    $member = $users['member'];
    $partner = $users['partner'];
    $member['status'] = $partner['status'] = 'active';
    $community = $club->community();
    $community->setConnectionVisibility($member,true);
    $community->setConnectionVisibility($partner,true);
    $community->requestConnection($member,$partner['id']);
    $community->respondConnection($partner,$member['id'],true);
    $club->memberChat()->send($partner,$member['id'],'Welcome to the demo workshop! This is a sample conversation.');
    $experience = static function (string $name, int $days) use ($now): array {
        $start = $now->modify("+$days days")->setTime(10, 0);
        return ['title'=>'Demo · '.$name, 'description'=>'Fictional event for app review only.', 'category'=>'solo',
            'location'=>'Sample venue, Broward', 'street_address'=>'10 Example Street, Demo City, FL', 'capacity'=>'20', 'starts'=>$start->format('Y-m-d\TH:i'),
            'ends'=>$start->modify('+3 hours')->format('Y-m-d\TH:i'), 'deadline'=>$start->modify('-1 hour')->format('Y-m-d\TH:i')];
    };
    $event = $club->saveHostedExperience($partner, $experience('Waterfront brunch', 3));
    $club->submitHostedExperience($partner,$event);
    $club->publishExperience($admin,$event,true);
    $club->assignStaff($admin,$event,$ids['staff'],true);
    if ($club->reserve($member,$event) !== 'confirmed') throw new RuntimeException('No demo reservation.');
    $proposal = $club->saveHostedExperience($partner,$experience('Studio workshop', 8));
    $club->submitHostedExperience($partner,$proposal);
    $club->publishExperience($admin, $club->newExperience($admin,$experience('Morning yoga', 5)),true);
    if (!$club->sponsors()->active($partner) || !$club->memberAccess()->active($ids['member'])
        || $club->experienceReviewCount($admin) !== 1 || count($club->memberChat()->inbox($member)) !== 1
        || $db->query('PRAGMA foreign_key_check')->fetch() || $db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
        throw new RuntimeException('Review setup verification failed.');
    }
    $db->exec('DELETE FROM club_limits');
    unset($club, $community, $db);
    if (!link($file, $target)) throw new RuntimeException('Cannot activate review database without overwriting an existing one.');
    unlink($file);
    PlayReview::select('', 'admin' . PlayReview::DOMAIN);
    PlayReview::addApplicant();
    echo "Review workspace ready: 4 roles, 2 published experiences, 1 proposal, 1 reservation, 1 conversation.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Review creation stopped: ' . $e::class . ' at ' . basename($e->getFile()) . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}
