<?php

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use PDO;

final class MochiParentService
{
    private PDO $db;
    private \Closure $clock;

    public function __construct(?PDO $db = null, ?\Closure $clock = null)
    {
        $this->db = $db ?? (new Connection())->pdo();
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function profiles(int $ownerId): array
    {
        $q = $this->db->prepare('SELECT id,display_name,language,step,session_minutes,brightness,motion,volume,hint_fade_after FROM mochi_child_profiles WHERE owner_id=? ORDER BY id');
        $q->execute([$ownerId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveProfile(int $ownerId, int $profileId, array $input): void
    {
        $name = trim(strip_tags((string)($input['display_name'] ?? '')));
        $language = (string)($input['language'] ?? '');
        $step = (string)($input['step'] ?? '');
        $minutes = filter_var($input['session_minutes'] ?? null, FILTER_VALIDATE_INT);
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
        $q = $this->db->prepare('UPDATE mochi_child_profiles SET display_name=?,language=?,step=?,session_minutes=?,brightness=?,motion=?,volume=?,hint_fade_after=? WHERE id=? AND owner_id=?');
        $q->execute([$name,$language,$step,$minutes,$brightness,$motion,$volume,$fade,$profileId,$ownerId]);
        if ($q->rowCount() === 0) {
            $verify = $this->db->prepare('SELECT 1 FROM mochi_child_profiles WHERE id=? AND owner_id=?');
            $verify->execute([$profileId,$ownerId]);
            if (!$verify->fetchColumn()) {
                throw new DomainException('Profile unavailable.');
            }
        }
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
        $q = $this->db->prepare('UPDATE mochi_play_sessions SET status=?,paused_at=?,expires_at=?,ended_at=?,end_reason=?,state_revision=state_revision+1 WHERE id=? AND status=?');
        $q->execute([$transition[1],$action === 'pause' ? $now : null,$expiresAt,$action === 'end' ? $now : null,$action === 'end' ? 'PARENT' : null,$sessionId,$status]);
        if ($q->rowCount() !== 1) {
            throw new DomainException('Session changed. Refresh the page.');
        }
        $q = $this->db->prepare('INSERT INTO mochi_play_events (session_id,input_id,event_type,happened_at) VALUES (?,?,?,?)');
        $q->execute([$sessionId,$this->uuid(), 'parent_' . $action,$now]);
    }

    public function report(int $ownerId, int $profileId, int $from, int $to, string $notes = ''): string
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
        $lines = [
            '# Reporte — ' . $profile['display_name'] . ' — ' . date('Y-m-d',$from) . ' a ' . date('Y-m-d',$to),
            '## Resumen',
            '- Sesiones: ' . count($sessions) . ' · Tiempo total: ' . round($seconds/60) . ' min · Promedio por sesión: ' . (count($sessions) ? round($seconds/60/count($sessions)) : 0) . ' min',
            '- Peldaño actual: ' . $profile['step'],
            '## Por peldaño',
            '| Peldaño | Intentos | Aciertos % | Tiempo de respuesta promedio | Con ayuda % | Sin ayuda % |',
            '|---|---:|---:|---:|---:|---:|',
            '| Todos | ' . count($attempts) . ' | ' . (count($attempts) ? round($hits*100/count($attempts)) : 0) . '% | ' . $latency . ' s | ' . (count($attempts) ? round($assisted*100/count($attempts)) : 0) . '% | ' . (count($attempts) ? round((count($attempts)-$assisted)*100/count($attempts)) : 0) . '% |',
            '## Momentos difíciles',
            '- Veces sin respuesta (>20 s): ' . count(array_filter($events, static fn ($e) => $e['event_type'] === 'idle')),
            '- Sesiones terminadas por papá: ' . count(array_filter($sessions, static fn ($s) => $s['end_reason'] === 'PARENT')),
            '## Juegos',
            '| Juego | Veces jugado |',
            '|---|---:|',
        ];
        foreach ($games as $key => $count) {
            $lines[] = '| ' . $key . ' | ' . $count . ' |';
        }
        $lines[] = '## Notas de papá';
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
