<?php

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use PDO;

/** Server-authoritative, low-motion phase-0 game state shared by screen and remote. */
final class MochiPlayEngine
{
    public const GAMES = [
        ['key' => 'bouncing-ball', 'name' => 'Pelota saltarina', 'step' => 'M1', 'group' => 'Saltar'],
        ['key' => 'jumping-car', 'name' => 'Carrito saltador', 'step' => 'M1', 'group' => 'Saltar'],
        ['key' => 'color-balloons', 'name' => 'Globos de colores', 'step' => 'M2', 'group' => 'Colores'],
        ['key' => 'lane-run', 'name' => 'Carrera de carriles', 'step' => 'M3', 'group' => 'Carreras y vuelo'],
    ];

    private PDO $db;
    private \Closure $clock;

    public function __construct(?PDO $db = null, ?\Closure $clock = null)
    {
        $this->db = $db ?? (new Connection())->pdo();
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function state(string $token, string $role): array
    {
        $row = $this->session($token, $role);
        $now = ($this->clock)();
        if (in_array($row['status'], ['PAIRING','ACTIVE'], true) && $now >= (int)$row['expires_at']) {
            $q = $this->db->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=?,end_reason='TIME',state_revision=state_revision+1 WHERE id=? AND status<>'ENDED'");
            $q->execute([$now, $row['id']]);
            $row['status'] = 'ENDED';
        }
        if ($row['status'] === 'ACTIVE'
            && $now - (int)($row['last_input_at'] ?: $row['paired_at']) > 20
            && $row['idle_noted_at'] === null) {
            $q = $this->db->prepare('UPDATE mochi_play_sessions SET idle_noted_at=? WHERE id=? AND idle_noted_at IS NULL');
            $q->execute([$now,$row['id']]);
            if ($q->rowCount() === 1) {
                $q = $this->db->prepare('INSERT INTO mochi_play_events (session_id,input_id,event_type,game_key,happened_at) VALUES (?,?,?,?,?)');
                $q->execute([$row['id'],$this->uuid(),'idle',$row['game_key'],$now]);
            }
            $row['idle_noted_at'] = $now;
        }
        return $this->publicState($row, $now);
    }

    public function press(string $tabletToken, string $key, string $inputId): array
    {
        if (!in_array($key, ['green', 'left', 'right', 'up', 'red', 'blue', 'yellow'], true)
            || !preg_match('/^[a-f0-9-]{36}$/D', $inputId)) {
            throw new DomainException('Invalid input.');
        }
        $now = ($this->clock)();
        $this->db->beginTransaction();
        try {
            $row = $this->session($tabletToken, 'tablet', true);
            if ($row['status'] !== 'ACTIVE' || $now >= (int)$row['expires_at']) {
                throw new DomainException('Session is not active.');
            }
            $q = $this->db->prepare('SELECT id FROM mochi_play_events WHERE session_id=? AND input_id=?');
            $q->execute([$row['id'], $inputId]);
            if ($q->fetchColumn()) {
                $this->db->commit();
                return $this->publicState($row, $now);
            }
            if ((int)($row['last_input_at'] ?? 0) === $now) {
                $this->db->commit();
                return $this->publicState($row, $now);
            }
            $event = 'ignored';
            $requested = null;
            $correct = null;
            $assisted = (int)$row['hints_enabled'];
            $promptStarted = (int)($row['prompt_started_at'] ?? $now);
            if ($row['phase'] === 'HOME') {
                if ($key === 'left' || $key === 'right') {
                    $delta = $key === 'left' ? -1 : 1;
                    $row['selection_index'] = ((int)$row['selection_index'] + $delta + count(self::GAMES)) % count(self::GAMES);
                    $event = 'home_navigation';
                } elseif ($key === 'green') {
                    $row['game_key'] = self::GAMES[(int)$row['selection_index']]['key'];
                    $row['phase'] = 'GAME';
                    $row['rounds_completed'] = 0;
                    $row['correct_streak'] = 0;
                    $row['miss_streak'] = 0;
                    $row['hints_enabled'] = 1;
                    $row['prompt_started_at'] = $now;
                    $event = 'game_start';
                }
            } elseif ($row['phase'] === 'CONTINUE') {
                if ($key === 'green') {
                    $row['phase'] = 'GAME';
                    $row['prompt_started_at'] = $now;
                    $event = 'continue';
                }
            } else {
                $requested = $this->expected($row);
                $correct = $key === $requested ? 1 : 0;
                $event = 'attempt';
                if ($correct) {
                    $row['rounds_completed'] = (int)$row['rounds_completed'] + 1;
                    $row['correct_streak'] = (int)$row['correct_streak'] + 1;
                    $row['miss_streak'] = 0;
                    if ((int)$row['correct_streak'] >= (int)$row['hint_fade_after']) {
                        $row['hints_enabled'] = 0;
                    }
                    if ((int)$row['rounds_completed'] % 5 === 0) {
                        $row['phase'] = 'CONTINUE';
                    }
                    $row['prompt_started_at'] = $now;
                } else {
                    $row['miss_streak'] = (int)$row['miss_streak'] + 1;
                    $row['correct_streak'] = 0;
                    if ((int)$row['miss_streak'] >= 3) {
                        $row['hints_enabled'] = 1;
                    }
                }
            }
            $responseMs = $requested === null ? null : max(0, min(600000, ($now - $promptStarted) * 1000));
            $q = $this->db->prepare('INSERT INTO mochi_play_events (session_id,input_id,event_type,game_key,requested,pressed,correct,assisted,response_ms,happened_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$row['id'], $inputId, $event, $row['game_key'], $requested, $key, $correct, $requested === null ? null : $assisted, $responseMs, $now]);
            $q = $this->db->prepare('UPDATE mochi_play_sessions SET phase=?,game_key=?,selection_index=?,rounds_completed=?,correct_streak=?,miss_streak=?,hints_enabled=?,last_input_at=?,idle_noted_at=NULL,prompt_started_at=?,state_revision=state_revision+1 WHERE id=?');
            $q->execute([$row['phase'], $row['game_key'], $row['selection_index'], $row['rounds_completed'], $row['correct_streak'], $row['miss_streak'], $row['hints_enabled'], $now, $row['prompt_started_at'], $row['id']]);
            $row['last_input_at'] = $now;
            $row['state_revision'] = (int)$row['state_revision'] + 1;
            $this->db->commit();
            return $this->publicState($row, $now);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function publicState(array $row, int $now): array
    {
        $game = null;
        foreach (self::GAMES as $item) {
            if ($item['key'] === $row['game_key']) {
                $game = $item;
                break;
            }
        }
        return [
            'status' => $row['status'],
            'profile' => $row['display_name'],
            'language' => $row['language'],
            'step' => $row['step'],
            'settings' => ['brightness' => (int)$row['brightness'], 'motion' => (int)$row['motion'], 'volume' => (int)$row['volume']],
            'phase' => $row['phase'],
            'games' => self::GAMES,
            'selected' => (int)$row['selection_index'],
            'game' => $game,
            'expected' => $row['phase'] === 'GAME' ? $this->expected($row) : null,
            'rounds' => (int)$row['rounds_completed'],
            'hints' => (bool)$row['hints_enabled'],
            'seconds_remaining' => max(0, (int)$row['expires_at'] - ($row['status'] === 'PAUSED' ? (int)$row['paused_at'] : $now)),
            'revision' => (int)$row['state_revision'],
        ];
    }

    private function expected(array $row): string
    {
        return self::expectedKey($row['game_key'], (int)$row['rounds_completed']);
    }

    public static function expectedKey(string $key,int $rounds): string
    {
        return match ($key) {
            'color-balloons' => ['red', 'blue', 'yellow'][$rounds % 3],
            'lane-run' => ['left', 'right'][$rounds % 2],
            default => 'green',
        };
    }

    private function session(string $token, string $role, bool $lock = false): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token) || !in_array($role, ['screen', 'tablet'], true)) {
            throw new DomainException('Session unavailable.');
        }
        $column = $role === 'screen' ? 'screen_token_hash' : 'tablet_token_hash';
        $suffix = $lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $q = $this->db->prepare("SELECT s.*,p.display_name,p.language,p.step,p.brightness,p.motion,p.volume,p.hint_fade_after FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.$column=? AND s.code_expires_at>0 LIMIT 1" . $suffix);
        $q->execute([hash('sha256', $token)]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Session unavailable.');
        }
        return $row;
    }

    private function uuid(): string
    {
        $hex = bin2hex(random_bytes(16));
        return substr($hex,0,8).'-'.substr($hex,8,4).'-4'.substr($hex,13,3).'-8'.substr($hex,17,3).'-'.substr($hex,20,12);
    }
}
