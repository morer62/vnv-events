<?php

require dirname(__DIR__) . '/src/Services/MochiPairingService.php';
require dirname(__DIR__) . '/src/Services/MochiPlayEngine.php';
require dirname(__DIR__) . '/src/Services/MochiLesson.php';
require dirname(__DIR__) . '/src/Services/MochiParentService.php';

use App\Services\MochiPairingService;
use App\Services\MochiPlayEngine;
use App\Services\MochiParentService;

function check(bool $value, string $message): void
{
    if (!$value) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE mochi_child_profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER, display_name TEXT, language TEXT, step TEXT, session_minutes INTEGER, brightness INTEGER DEFAULT 80, motion INTEGER DEFAULT 80, volume INTEGER DEFAULT 70, hint_fade_after INTEGER DEFAULT 5)');
$db->exec("CREATE TABLE mochi_play_sessions (id INTEGER PRIMARY KEY AUTOINCREMENT, profile_id INTEGER, screen_token_hash TEXT, tablet_token_hash TEXT, code_hash TEXT, code_expires_at INTEGER, status TEXT, started_at INTEGER, paired_at INTEGER, paused_at INTEGER, expires_at INTEGER, ended_at INTEGER, end_reason TEXT, phase TEXT DEFAULT 'HOME', game_key TEXT, selection_index INTEGER DEFAULT 0, rounds_completed INTEGER DEFAULT 0, correct_streak INTEGER DEFAULT 0, miss_streak INTEGER DEFAULT 0, hints_enabled INTEGER DEFAULT 1, last_input_at INTEGER, idle_noted_at INTEGER, prompt_started_at INTEGER, state_revision INTEGER DEFAULT 0)");
$db->exec('CREATE TABLE mochi_pair_attempts (source_hash TEXT PRIMARY KEY, failures INTEGER, window_started_at INTEGER, blocked_until INTEGER)');
$db->exec('CREATE TABLE mochi_play_events (id INTEGER PRIMARY KEY AUTOINCREMENT, session_id INTEGER, input_id TEXT, event_type TEXT, game_key TEXT, requested TEXT, pressed TEXT, correct INTEGER, assisted INTEGER, response_ms INTEGER, happened_at INTEGER, UNIQUE(session_id,input_id))');
$now = 1000000;
$service = new MochiPairingService($db, str_repeat('private-test-secret-', 3), static function () use (&$now): int { return $now; });
$profileId = $service->createProfile(12, 'Christopher');
check($profileId === 1, 'Profile created');
check(count($service->profiles(12)) === 1 && count($service->profiles(13)) === 0, 'Profiles isolated by owner');
try {
    $service->openScreen(13, $profileId);
    throw new RuntimeException('Other owner could open a screen');
} catch (DomainException $expected) {
    check($expected->getMessage() === 'Profile unavailable.', 'Cross-owner access refused');
}
$screen = $service->openScreen(12, $profileId);
$code = $screen['state']['code'];
check(preg_match('/^[0-9]{5}$/', $code) === 1, 'Five-digit code');
check($screen['state']['seconds_remaining'] === 60, 'Code starts with 60 seconds');
check($db->query('SELECT screen_token_hash FROM mochi_play_sessions')->fetchColumn() !== $screen['token'], 'Screen token stored only as hash');
$badCode = $code === '11111' ? '22222' : '11111';
for ($i = 1; $i <= 3; $i++) {
    try {
        $service->join($badCode, '192.0.2.1');
        throw new RuntimeException('Incorrect code accepted');
    } catch (DomainException $expected) {
        check($i < 3 ? $expected->getMessage() === "That's not it. Try again." : $expected->getMessage() === 'PAIR_LOCK:600', 'Wrong-attempt state ' . $i);
    }
}
try {
    $service->join($code, '192.0.2.1');
    throw new RuntimeException('Locked source joined');
} catch (DomainException $expected) {
    check($expected->getMessage() === 'PAIR_LOCK:600', 'Server-side lock enforced');
}
$tablet = $service->join($code, '192.0.2.2');
check($tablet['state']['status'] === 'ACTIVE', 'Pair succeeds from another source');
check($service->screenState($screen['token'])['status'] === 'ACTIVE', 'Screen sees connection');
check($db->query('SELECT tablet_token_hash FROM mochi_play_sessions')->fetchColumn() !== $tablet['token'], 'Tablet token stored only as hash');
$engine = new MochiPlayEngine($db, static function () use (&$now): int { return $now; });
$state = $engine->state($screen['token'], 'screen');
check($state['phase'] === 'HOME' && count($state['games']) === 4, 'Shared home has four live games');
$inputId = static function (int $n): string { return sprintf('00000000-0000-4000-8000-%012d', $n); };
$state = $engine->press($tablet['token'], 'green', $inputId(1));
check($state['game']['key'] === 'bouncing-ball' && $state['phase'] === 'GAME', 'Green starts first game');
$duplicate = $engine->press($tablet['token'], 'green', $inputId(1));
check($duplicate['rounds'] === 0, 'Retried input is idempotent');
$now++;
$state = $engine->press($tablet['token'], 'green', $inputId(2));
check($state['rounds'] === 1, 'First jump recorded');
for ($n=3;$n<=6;$n++) {
    $now++;
    $state = $engine->press($tablet['token'], 'green', $inputId($n));
}
check($state['phase'] === 'CONTINUE' && $state['rounds'] === 5 && !$state['hints'], 'Five correct turns reach continue and fade help');
$now++;
$state = $engine->press($tablet['token'], 'green', $inputId(7));
check($state['phase'] === 'GAME', 'Green continues game');
check((int)$db->query("SELECT COUNT(*) FROM mochi_play_events WHERE event_type='attempt' AND correct=1")->fetchColumn() === 5, 'Event log records five correct attempts');
$now += 901;
check($service->tabletState($tablet['token'])['status'] === 'ENDED', 'Session expires');
$screen2 = $service->openScreen(12, $profileId);
$oldCode = $screen2['state']['code'];
$now += 61;
$newCode = $service->screenState($screen2['token'])['code'];
check($newCode !== $oldCode, 'Code rotates after 60 seconds');
try {
    $service->join($oldCode, '192.0.2.3');
    throw new RuntimeException('Expired code accepted');
} catch (DomainException $expected) {
    check($expected->getMessage() === "That's not it. Try again.", 'Old code rejected');
}
$parent = new MochiParentService($db, static function () use (&$now): int { return $now; });
$parent->saveProfile(12,$profileId,['display_name'=>'Christopher','language'=>'es','step'=>'M2','session_minutes'=>15,'brightness'=>70,'motion'=>40,'volume'=>60,'hint_fade_after'=>4]);
check((int)$parent->profiles(12)[0]['hint_fade_after'] === 4, 'Parent settings save');
$tablet2 = $service->join($newCode,'192.0.2.4');
$sessionId2 = (int)$db->query('SELECT MAX(id) FROM mochi_play_sessions')->fetchColumn();
$parent->control(12,$sessionId2,'pause');
check($engine->state($tablet2['token'],'tablet')['status'] === 'PAUSED', 'Parent pauses remote');
$now += 20;
$parent->control(12,$sessionId2,'resume');
check($engine->state($tablet2['token'],'tablet')['status'] === 'ACTIVE', 'Parent resumes remote');
$parent->control(12,$sessionId2,'end');
check($engine->state($tablet2['token'],'tablet')['status'] === 'ENDED', 'Parent ends remote');
$report = $parent->report(12,$profileId,999000,$now + 1,'Played together');
check(str_contains($report,'Played together') && str_contains($report,'Peldaño actual: M2'), 'Parent downloads factual report');
try {
    $parent->report(13,$profileId,999000,$now + 1);
    throw new RuntimeException('Other owner accessed report');
} catch (DomainException $expected) {
    check($expected->getMessage() === 'Choose a valid profile and date range.', 'Report owner isolation');
}
$screen3=$service->openScreen(12,$profileId); $tablet3=$service->join($screen3['state']['code'],'192.0.2.5');
$engine->press($tablet3['token'],'right',$inputId(8)); $now++;
$engine->press($tablet3['token'],'right',$inputId(9)); $now++;
$state=$engine->press($tablet3['token'],'green',$inputId(10));
check($state['game']['key']==='color-balloons' && $state['expected']==='red','M2 color game selected');
$now++; $state=$engine->press($tablet3['token'],'red',$inputId(11));
check($state['rounds']===1 && $state['expected']==='blue','Correct color advances');
$now++; $state=$engine->press($tablet3['token'],'yellow',$inputId(12));
check($state['rounds']===1 && $state['hints'],'Wrong color keeps prompt');
$parent->control(12,(int)$db->query('SELECT MAX(id) FROM mochi_play_sessions')->fetchColumn(),'end');
$screen4=$service->openScreen(12,$profileId);$tablet4=$service->join($screen4['state']['code'],'192.0.2.6');
for($n=13;$n<=15;$n++){$engine->press($tablet4['token'],'right',$inputId($n));$now++;}
$state=$engine->press($tablet4['token'],'green',$inputId(16));
check($state['game']['key']==='lane-run' && $state['expected']==='left','M3 lane game selected');
$now += 21;
$engine->state($screen4['token'],'screen');
$engine->state($tablet4['token'],'tablet');
check((int)$db->query("SELECT COUNT(*) FROM mochi_play_events WHERE event_type='idle'")->fetchColumn() === 1,'Twenty-second inactivity recorded once');
echo "Mochi pairing, games and parent: 31 checks passed.\n";
