<?php

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use PDO;

final class MochiParentService
{
    public const AVATARS=['bear'=>'Mochi con oso','panda'=>'Mochi con panda','fox'=>'Mochi con zorro','rabbit'=>'Mochi con conejo','cat'=>'Mochi con gato','lion'=>'Mochi con león','koala'=>'Mochi con koala','frog'=>'Mochi','penguin'=>'Mochi con pingüino'];
    public const COMMUNICATION=['sounds'=>'Sonidos','words'=>'Palabras sueltas','short'=>'Dos o tres palabras','sentences'=>'Frases'];
    private PDO $db;
    private \Closure $clock;

    public function __construct(?PDO $db = null, ?\Closure $clock = null)
    {
        $this->db = $db ?? (new Connection())->pdo();
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function profiles(int $ownerId): array
    {
        $family=class_exists(MochiFamilyService::class) && MochiFamilyService::enabled();
        if ($family) (new MochiFamilyService($this->db))->adult($ownerId);
        $q = $this->db->prepare($family
            ? 'SELECT p.*,u.username FROM mochi_child_profiles p JOIN mochi_family_members m ON m.profile_id=p.id AND m.adult_id=p.owner_id
               JOIN users u ON u.id=m.child_id WHERE p.owner_id=? ORDER BY p.id'
            : 'SELECT id,display_name,language,step,session_minutes,brightness,motion,volume,hint_fade_after FROM mochi_child_profiles WHERE owner_id=? ORDER BY id');
        $q->execute([$ownerId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveProfile(int $ownerId, int $profileId, array $input): void
    {
        $name = trim(strip_tags((string)($input['display_name'] ?? '')));
        $language = (string)($input['language'] ?? '');
        $step = (string)($input['step'] ?? '');
        $minutes = filter_var($input['session_minutes'] ?? 15, FILTER_VALIDATE_INT);
        $brightness = filter_var($input['brightness'] ?? null, FILTER_VALIDATE_INT);
        $motion = filter_var($input['motion'] ?? null, FILTER_VALIDATE_INT);
        $volume = filter_var($input['volume'] ?? null, FILTER_VALIDATE_INT);
        $fade = filter_var($input['hint_fade_after'] ?? null, FILTER_VALIDATE_INT);
        if ($ownerId < 1 || $profileId < 1 || $name === '' || mb_strlen($name) > 80
            || !in_array($language, ['es','en'], true) || !in_array($step, ['M1','M2','M3'], true)
            || $minutes === false || $minutes < 5 || $minutes > 30
            || $brightness === false || $brightness < 20 || $brightness > 100
            || $motion === false || $motion < 0 || $motion > 100
            || $volume === false || $volume < 0 || $volume > 100
            || $fade === false || $fade < 2 || $fade > 12) {
            throw new DomainException('Please check the profile settings.');
        }
        $family=class_exists(MochiFamilyService::class) && MochiFamilyService::enabled();
        $transaction=$family && !$this->db->inTransaction();
        if ($transaction) $this->db->beginTransaction();
        try {
            $child=$family?(new MochiFamilyService($this->db))->child($ownerId,$profileId):null;
            $q = $this->db->prepare('UPDATE mochi_child_profiles SET display_name=?,language=?,step=?,session_minutes=?,brightness=?,motion=?,volume=?,hint_fade_after=? WHERE id=? AND owner_id=?');
            $q->execute([$name,$language,$step,$minutes,$brightness,$motion,$volume,$fade,$profileId,$ownerId]);
            if ($q->rowCount() === 0) {
                $verify = $this->db->prepare('SELECT 1 FROM mochi_child_profiles WHERE id=? AND owner_id=?');
                $verify->execute([$profileId,$ownerId]);
                if (!$verify->fetchColumn()) throw new DomainException('Profile unavailable.');
            }
            if ($family) {
                $this->db->prepare('UPDATE users SET name=? WHERE id=? AND level=5')->execute([$name,$child]);
                if (isset($input['username'])) {
                    $year=filter_var($input['birth_year']??null,FILTER_VALIDATE_INT);
                    $daily=filter_var($input['sessions_per_day']??2,FILTER_VALIDATE_INT);
                    $avatar=(string)($input['avatar']??'');
                    $communication=(string)($input['communication']??'');
                    $interests=trim((string)($input['interests']??''));
                    if ($year===false || $year<1900 || $year>(int)date('Y') || $daily===false || $daily<1 || $daily>24
                        || !isset(self::AVATARS[$avatar],self::COMMUNICATION[$communication]) || mb_strlen($interests)>400) {
                        throw new DomainException('Please check the profile settings.');
                    }
                    (new MochiFamilyService($this->db))->updateChildLogin($ownerId,$profileId,(string)$input['username'],(string)($input['child_password']??''));
                    $color=$input['color']??'blue';
                    $familyWord=trim($input['family_word']??'papá');
                    if (!in_array($color,['blue','lavender','sage','coral'],true) || !preg_match('/^[\p{L} ]{1,20}$/uD',$familyWord)) throw new DomainException('Please check the profile settings.');
                    $this->db->prepare('UPDATE mochi_child_profiles SET color=?,family_word=? WHERE id=? AND owner_id=?')
                        ->execute([$color,$familyWord,$profileId,$ownerId]);
                    $reading=filter_var($input['read_aloud']??1,FILTER_VALIDATE_INT);
                    if (!in_array($reading,[0,1,2],true)) throw new DomainException('Invalid reading mode.');
                    $this->db->prepare('UPDATE mochi_child_profiles SET calm=?,microphone=?,read_aloud=?,bedtime_music=?,writing_level=? WHERE id=? AND owner_id=?')
                        ->execute([(int)isset($input['calm']),(int)isset($input['microphone']),$reading,(int)isset($input['bedtime_music']),max(1,min(3,(int)($input['writing_level']??1))),$profileId,$ownerId]);
                    $this->db->prepare('UPDATE mochi_child_profiles SET birth_year=?,avatar=?,communication=?,interests=?,sessions_per_day=?,bedtime=?
                        WHERE id=? AND owner_id=?')->execute([$year,$avatar,$communication,$interests,$daily,(int)isset($input['bedtime']),$profileId,$ownerId]);
                }
                if (isset($input['guide_voice'])) {
                    if (!in_array($input['guide_voice'],['0','1',0,1],true)) throw new DomainException('Invalid guide setting.');
                    $this->db->prepare('UPDATE mochi_child_profiles SET guide_voice=? WHERE id=? AND owner_id=?')
                        ->execute([(int)$input['guide_voice'],$profileId,$ownerId]);
                }
                if (isset($input['challenge_mode'])) {
                    if (!in_array($input['challenge_mode'],['easy','challenge'],true)) throw new DomainException('Invalid game mode.');
                    $this->db->prepare('UPDATE mochi_child_profiles SET challenge_mode=?,show_arrows=? WHERE id=? AND owner_id=?')
                        ->execute([$input['challenge_mode'],(int)isset($input['show_arrows']),$profileId,$ownerId]);
                }
                foreach (['math','reading'] as $skill) {
                    $key=$skill.'_level';
                    if (!isset($input[$key])) continue;
                    $level=filter_var($input[$key],FILTER_VALIDATE_INT);
                    if (!$level || $level>5) throw new DomainException('Invalid starting level.');
                    $this->db->prepare("UPDATE mochi_child_profiles SET $key=? WHERE id=? AND owner_id=? AND $key<>?")
                        ->execute([$level,$profileId,$ownerId,$level]);
                    if ($this->db->query('SELECT changes()')->fetchColumn()) {
                        $this->db->prepare('DELETE FROM mochi_skills WHERE profile_id=? AND skill=?')->execute([$profileId,$skill]);
                    }
                }
                if (isset($input['plan'])) $this->savePlan($ownerId,$profileId,$input['plan'],false);
                if ($transaction) $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($transaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function savePlan(int $owner,int $profile,array $input,bool $copy): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $plan=json_encode(MochiTimeService::plan($input),JSON_THROW_ON_ERROR);
        $filter=$copy?'id IN (SELECT profile_id FROM mochi_family_members WHERE adult_id=?)':'id=?';
        $this->db->prepare("UPDATE mochi_child_profiles SET time_plan=? WHERE owner_id=? AND $filter")
            ->execute([$plan,$owner,$copy?$owner:$profile]);
    }

    public function addTime(int $owner,int $profile): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $q=$this->db->prepare("SELECT time_plan FROM mochi_child_profiles WHERE id=? AND owner_id=?");
        $q->execute([$profile,$owner]);
        $plan=json_decode($q->fetchColumn(),true,512,JSON_THROW_ON_ERROR);
        $day=MochiTimeService::day(($this->clock)());
        if (empty($plan['enabled']) || !array_sum(MochiTimeService::limits($plan,$day,0))) {
            throw new DomainException('Enable time limits first.');
        }
        $this->db->prepare("INSERT INTO mochi_usage_days(profile_id,day,extra_seconds) VALUES(?,?,900)
            ON CONFLICT(profile_id,day) DO UPDATE SET extra_seconds=extra_seconds+900")->execute([$profile,$day]);
    }

    public function live(int $ownerId): array
    {
        $q = $this->db->prepare("SELECT s.id,s.profile_id,s.status,s.phase,s.game_key,s.rounds_completed,s.paired_at,s.expires_at,p.display_name FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE p.owner_id=? AND s.status IN ('PAIRING','ACTIVE','PAUSED') ORDER BY s.id DESC LIMIT 20");
        $q->execute([$ownerId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function control(int $ownerId, int $sessionId, string $action): void
    {
        $transition = match ($action) {
            'pause' => ['ACTIVE','PAUSED'],
            'resume' => ['PAUSED','ACTIVE'],
            'end' => [null,'ENDED'],
            default => throw new DomainException('Unknown action.'),
        };
        $now = ($this->clock)();
        $q = $this->db->prepare('SELECT s.status FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.id=? AND p.owner_id=?');
        $q->execute([$sessionId,$ownerId]);
        $status = $q->fetchColumn();
        if (!$status || $status === 'ENDED' || ($transition[0] !== null && $status !== $transition[0])) {
            throw new DomainException('Session unavailable or already changed.');
        }
        $q = $this->db->prepare('SELECT expires_at,paused_at FROM mochi_play_sessions WHERE id=?');
        $q->execute([$sessionId]);
        $current = $q->fetch(PDO::FETCH_ASSOC);
        $expiresAt = (int)$current['expires_at'] + ($action === 'resume' ? max(0,$now - (int)$current['paused_at']) : 0);
        $revoke=$action==='end' && class_exists(MochiFamilyService::class) && MochiFamilyService::enabled() ? ',device_access=0' : '';
        $q = $this->db->prepare('UPDATE mochi_play_sessions SET status=?,paused_at=?,expires_at=?,ended_at=?,end_reason=?,state_revision=state_revision+1'.$revoke.' WHERE id=? AND status=?');
        $q->execute([$transition[1],$action === 'pause' ? $now : null,$expiresAt,$action === 'end' ? $now : null,$action === 'end' ? 'PARENT' : null,$sessionId,$status]);
        if ($q->rowCount() !== 1) {
            throw new DomainException('Session changed. Refresh the page.');
        }
        $q = $this->db->prepare('INSERT INTO mochi_play_events (session_id,input_id,event_type,happened_at) VALUES (?,?,?,?)');
        $q->execute([$sessionId,$this->uuid(), 'parent_' . $action,$now]);
    }

    public function learning(int $owner,int $profileId,?int $from=null,?int $to=null,?string $locale=null): array
    {
        $q=$this->db->prepare('SELECT language FROM mochi_child_profiles WHERE id=? AND owner_id=?');
        $q->execute([$profileId,$owner]);
        $language=$q->fetchColumn();
        if (!$language) throw new DomainException('Profile unavailable.');
        $language=$locale??$language;
        $q=$this->db->prepare("SELECT e.event_type,e.correct,e.requested,e.pressed,e.happened_at
            FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
            JOIN mochi_child_profiles p ON p.id=s.profile_id
            WHERE p.id=? AND p.owner_id=? AND e.game_key=? AND e.happened_at BETWEEN ? AND ?
            ORDER BY e.id DESC");
        $q->execute([$profileId,$owner,MochiLesson::UNIT,$from??0,$to??PHP_INT_MAX]);
        $result=['independent'=>0,'assisted'=>0,'repeated'=>0,'explored'=>0,'attempts'=>0,'completed'=>0,
            'day'=>1,'recent'=>[],'recommendation'=>''];
        $items=MochiLesson::unit()['items'];
        $review=null;
        $lastDay=null;
        while ($event=$q->fetch(PDO::FETCH_ASSOC)) {
            $type=$event['event_type'];
            if ($type==='lesson_complete') {
                $result['completed']++;
                $lastDay??=min(7,max(1,(int)substr($event['pressed'],4)));
                continue;
            }
            if ($type==='lesson_explore') {
                $result['explored']++;
                continue;
            }
            if ($event['correct']===null || !isset($items[$event['requested']])) continue;
            $result['attempts']++;
            $key=substr($type,7);
            if (!in_array($key,['independent','assisted','repeated'],true)) continue;
            $hit=(int)$event['correct']===1;
            if ($hit) $result[$key]++;
            $word=$items[$event['requested']][$language==='en'?'en':'es'];
            if (!$lastDay && (!$hit || $key!=='independent')) $review??=$word;
            if (count($result['recent'])<8) {
                $result['recent'][]=['label'=>$word,'result'=>$hit?$key:'practice','at'=>(int)$event['happened_at']];
            }
        }
        $result['day']=min(7,($lastDay??0)+1);
        $result['recommendation']=$review
            ? ($language==='en'?"Practice “{$review}” with a real object or picture.":"Practiquen «{$review}» con un objeto o una imagen.")
            : ($language==='en'?'Try the next story together.':'Exploren juntos la siguiente historia.');
        return $result;
    }

    public function report(int $ownerId, int $profileId, int $from, int $to, string $notes = '', string $language = 'es'): string
    {
        $q = $this->db->prepare('SELECT display_name,step FROM mochi_child_profiles WHERE id=? AND owner_id=?');
        $q->execute([$profileId,$ownerId]);
        $profile = $q->fetch(PDO::FETCH_ASSOC);
        if (!$profile || $to < $from || $to - $from > 366 * 86400) {
            throw new DomainException('Choose a valid profile and date range.');
        }
        $q = $this->db->prepare('SELECT id,paired_at,ended_at,expires_at,game_key,end_reason FROM mochi_play_sessions WHERE profile_id=? AND paired_at BETWEEN ? AND ? ORDER BY paired_at');
        $q->execute([$profileId,$from,$to]);
        $sessions = $q->fetchAll(PDO::FETCH_ASSOC);
        $ids = array_map(static fn ($s) => (int)$s['id'], $sessions);
        $events = [];
        if ($ids) {
            $placeholders = implode(',', array_fill(0,count($ids),'?'));
            $q = $this->db->prepare("SELECT event_type,game_key,correct,assisted,response_ms,happened_at FROM mochi_play_events WHERE session_id IN ($placeholders) ORDER BY happened_at,id");
            $q->execute($ids);
            $events = $q->fetchAll(PDO::FETCH_ASSOC);
        }
        $seconds = 0;
        foreach ($sessions as $s) {
            $seconds += max(0,min((int)($s['ended_at'] ?: $s['expires_at']),$to) - (int)$s['paired_at']);
        }
        $attempts = array_values(array_filter($events, static fn ($e) => $e['event_type'] === 'attempt'));
        $hits = count(array_filter($attempts, static fn ($e) => (int)$e['correct'] === 1));
        $assisted = count(array_filter($attempts, static fn ($e) => (int)$e['assisted'] === 1));
        $latency = count($attempts) ? round(array_sum(array_map(static fn ($e) => (int)$e['response_ms'],$attempts)) / count($attempts) / 1000,1) : 0;
        $games = [];
        foreach ($events as $event) {
            if ($event['event_type'] === 'game_start') {
                $key = (string)$event['game_key'];
                $games[$key] = ($games[$key] ?? 0) + 1;
            }
        }
        $safeNotes = trim(mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',$notes),0,2000));
        $en=$language==='en';
        $t=static fn(string $es,string $english): string => $en?$english:$es;
        $path=class_exists(MochiFamilyService::class) && MochiFamilyService::enabled()?(new MochiPath($this->db))->progress($profileId):null;
        $lines = [
            $t('# Reporte — ','# Report — ') . $profile['display_name'] . ' — ' . date('Y-m-d',$from) . $t(' a ',' to ') . date('Y-m-d',$to),
            $t('## Resumen','## Summary'),
            $t('- Sesiones: ','- Sessions: ') . count($sessions) . $t(' · Tiempo total: ',' · Total time: ') . round($seconds/60) . $t(' min · Promedio por sesión: ',' min · Average per session: ') . (count($sessions) ? round($seconds/60/count($sessions)) : 0) . ' min',
            $path?$t('- Nivel ','- Level ').$path['level'].$t(' de 10',' of 10').' · '.$path['percent'].'% · '.MochiPath::curriculum()['N'][$path['level']-1]['m'][(int)$en]:$t('- Etapa actual: ','- Current stage: ') . $profile['step'],
            $t('## Por etapa','## By stage'),
            $t('| Etapa | Intentos | Aciertos % | Tiempo de respuesta promedio | Con ayuda % | Sin ayuda % |',
                '| Stage | Attempts | Correct % | Average response time | With help % | Independently % |'),
            '|---|---:|---:|---:|---:|---:|',
            $t('| Todos | ','| All | ') . count($attempts) . ' | ' . (count($attempts) ? round($hits*100/count($attempts)) : 0) . '% | ' . $latency . ' s | ' . (count($attempts) ? round($assisted*100/count($attempts)) : 0) . '% | ' . (count($attempts) ? round((count($attempts)-$assisted)*100/count($attempts)) : 0) . '% |',
            $t('## Momentos difíciles','## Challenging moments'),
            $t('- Veces sin respuesta (>20 s): ','- No response (>20 s): ') . count(array_filter($events, static fn ($e) => $e['event_type'] === 'idle')),
            $t('- Sesiones terminadas por un adulto: ','- Sessions ended by a grown-up: ') . count(array_filter($sessions, static fn ($s) => $s['end_reason'] === 'PARENT')),
            $t('## Juegos','## Games'),
            $t('| Juego | Veces jugado |','| Game | Times played |'),
            '|---|---:|',
        ];
        foreach ($games as $key => $count) {
            $name=MochiGameLevels::NAMES[$key][(int)$en]??$key;
            $lines[] = '| ' . $name . ' | ' . $count . ' |';
        }
        $lesson = $this->learning($ownerId,$profileId,$from,$to,$language);
        $lines[] = $t('## La merienda','## Snack time');
        $lines[] = $t('- Historias completadas: ','- Stories completed: ').$lesson['completed'].$t(' · Respuestas: ',' · Answers: ').$lesson['attempts'];
        $lines[] = $t('- Aciertos sin ayuda: ','- Correct independently: ').$lesson['independent'].$t(' · Con ayuda: ',' · With help: ').$lesson['assisted'].$t(' · Después de repetir: ',' · After repeating: ').$lesson['repeated'];
        $lines[] = $t('- Exploración sin puntuar: ','- Unscored exploration: ').$lesson['explored'];
        $labels=['independent'=>$t('Sin ayuda','Independently'),'assisted'=>$t('Con ayuda','With help'),
            'repeated'=>$t('Después de repetir','After repeating'),'practice'=>$t('Por practicar','To practice')];
        foreach ($lesson['recent'] as $response) {
            $lines[] = '- '.date('Y-m-d H:i',$response['at']).' · '.$response['label'].' · '.$labels[$response['result']];
        }
        $lines[] = $lesson['recommendation'];
        $lines[] = $t('## Notas de la familia','## Family notes');
        $lines[] = $safeNotes;
        $lines[] = '';
        return implode("\n",$lines);
    }

    private function uuid(): string
    {
        $hex = bin2hex(random_bytes(16));
        return substr($hex,0,8).'-'.substr($hex,8,4).'-4'.substr($hex,13,3).'-8'.substr($hex,17,3).'-'.substr($hex,20,12);
    }
}
