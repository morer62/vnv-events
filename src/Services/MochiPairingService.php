<?php

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use PDO;

/** Pairing is local to the Mochi tenant database; child profiles are not login users. */
final class MochiPairingService
{
    private PDO $db;
    private string $secret;
    private \Closure $clock;

    public function __construct(?PDO $db = null, ?string $secret = null, ?\Closure $clock = null)
    {
        $this->db = $db ?? (new Connection())->pdo();
        $this->secret = $secret ?? (string)($_ENV['MOCHI_PAIRING_SECRET'] ?? '');
        if (strlen($this->secret) < 32) {
            throw new \RuntimeException('Mochi pairing secret is not configured.');
        }
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function profiles(int $ownerId): array
    {
        $q = $this->db->prepare('SELECT id,display_name,language,step,session_minutes FROM mochi_child_profiles WHERE owner_id=? ORDER BY id');
        $q->execute([$ownerId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createProfile(int $ownerId, string $name, string $language = 'es', array $options = []): int
    {
        $name = trim(strip_tags($name));
        if ($ownerId < 1 || $name === '' || mb_strlen($name) > 80 || !in_array($language, ['es', 'en'], true)) {
            throw new DomainException('Check the profile name and language.');
        }
        $family = class_exists(MochiFamilyService::class) && MochiFamilyService::enabled();
        if ($family) $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('INSERT INTO mochi_child_profiles (owner_id,display_name,language,step,session_minutes) VALUES (?, ?, ?, ?, ?)');
            $q->execute([$ownerId, $name, $language, 'M1', 15]);
            $profile = (int)$this->db->lastInsertId();
            if ($family) {
                (new MochiFamilyService($this->db))->link($ownerId,$profile,$name);
                if ($options) {
                    (new MochiParentService($this->db))->saveProfile($ownerId,$profile,$options + [
                        'step'=>'M1','brightness'=>80,'motion'=>80,'volume'=>70,'hint_fade_after'=>5
                    ]);
                }
                $this->db->commit();
            }
            return $profile;
        } catch (\Throwable $e) {
            if ($family && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** @return array{token:string,state:array} */
    public function openScreen(int $ownerId, int $profileId): array
    {
        $q = $this->db->prepare('SELECT id FROM mochi_child_profiles WHERE id=? AND owner_id=?');
        $q->execute([$profileId, $ownerId]);
        if (!$q->fetchColumn()) {
            throw new DomainException('Profile unavailable.');
        }
        $now = ($this->clock)();
        $token = bin2hex(random_bytes(32));
        $code = $this->code($token, 0);
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=? WHERE profile_id=? AND status IN ('PAIRING','ACTIVE','PAUSED')");
            $q->execute([$now, $profileId]);
            $q = $this->db->prepare("INSERT INTO mochi_play_sessions (profile_id,screen_token_hash,code_hash,code_expires_at,status,started_at,expires_at) VALUES (?,?,?,?,?,?,?)");
            $q->execute([$profileId, hash('sha256', $token), $this->codeHash($code), $now + 60, 'PAIRING', $now, $now + 3600]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['token' => $token, 'state' => $this->screenState($token)];
    }

    public function screenState(string $token): array
    {
        $row = $this->sessionForToken('screen_token_hash', $token);
        $now = ($this->clock)();
        $this->expireIfNeeded($row, $now);
        if ($row['status'] === 'PAIRING') {
            $generation = max(0, intdiv($now - (int)$row['started_at'], 60));
            $code = $this->code($token, $generation);
            $codeExpires = (int)$row['started_at'] + ($generation + 1) * 60;
            if ((int)$row['code_expires_at'] !== $codeExpires) {
                $q = $this->db->prepare("UPDATE mochi_play_sessions SET code_hash=?,code_expires_at=? WHERE id=? AND status='PAIRING'");
                $q->execute([$this->codeHash($code), $codeExpires, $row['id']]);
            }
            return ['status' => 'PAIRING', 'code' => $code, 'seconds_remaining' => $codeExpires - $now, 'profile' => $row['display_name']];
        }
        return ['status' => $row['status'], 'profile' => $row['display_name']];
    }

    /** @return array{token:string,state:array} */
    public function join(string $code, string $source): array
    {
        if (!preg_match('/^[0-9]{5}$/D', $code)) {
            throw new DomainException("That's not it. Try again.");
        }
        $now = ($this->clock)();
        $sourceHash = hash_hmac('sha256', $source, $this->secret);
        $this->db->beginTransaction();
        try {
            $attempt = $this->attempt($sourceHash);
            if ($attempt && (int)$attempt['blocked_until'] > $now) {
                throw new DomainException('PAIR_LOCK:' . ((int)$attempt['blocked_until'] - $now));
            }
            $q = $this->db->prepare("SELECT s.id,p.session_minutes FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.code_hash=? AND s.status='PAIRING' AND s.code_expires_at>? AND s.expires_at>? ORDER BY s.id DESC LIMIT 1" . $this->forUpdate());
            $q->execute([$this->codeHash($code), $now, $now]);
            $match = $q->fetch(PDO::FETCH_ASSOC);
            if (!$match) {
                $blocked = $this->failedAttempt($sourceHash, $attempt, $now);
                $this->db->commit();
                throw new DomainException($blocked ? 'PAIR_LOCK:600' : "That's not it. Try again.");
            }
            $token = bin2hex(random_bytes(32));
            $q = $this->db->prepare("UPDATE mochi_play_sessions SET tablet_token_hash=?,status='ACTIVE',paired_at=?,prompt_started_at=?,expires_at=? WHERE id=? AND status='PAIRING'");
            $q->execute([hash('sha256', $token), $now, $now, $now + max(5, min(30, (int)$match['session_minutes'])) * 60, $match['id']]);
            if ($q->rowCount() !== 1) {
                throw new DomainException('Please try pairing again.');
            }
            $q = $this->db->prepare('DELETE FROM mochi_pair_attempts WHERE source_hash=?');
            $q->execute([$sourceHash]);
            $this->db->commit();
            return ['token' => $token, 'state' => $this->tabletState($token)];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function tabletState(string $token): array
    {
        $row = $this->sessionForToken('tablet_token_hash', $token);
        $this->expireIfNeeded($row, ($this->clock)());
        return ['status' => $row['status'], 'profile' => $row['display_name']];
    }

    private function sessionForToken(string $column, string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw new DomainException('Session unavailable.');
        }
        $q = $this->db->prepare("SELECT s.*,p.display_name FROM mochi_play_sessions s JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.$column=? LIMIT 1");
        $q->execute([hash('sha256', $token)]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Session unavailable.');
        }
        return $row;
    }

    private function expireIfNeeded(array &$row, int $now): void
    {
        if ($now < (int)$row['expires_at'] || in_array($row['status'], ['ENDED','PAUSED'], true)) {
            return;
        }
        $q = $this->db->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=?,end_reason=? WHERE id=? AND status<>'ENDED'");
        $q->execute([$now, $row['status'] === 'PAIRING' ? 'PAIR_TIMEOUT' : 'TIME', $row['id']]);
        $row['status'] = 'ENDED';
    }

    private function attempt(string $hash): ?array
    {
        $q = $this->db->prepare('SELECT * FROM mochi_pair_attempts WHERE source_hash=?' . $this->forUpdate());
        $q->execute([$hash]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function failedAttempt(string $hash, ?array $previous, int $now): bool
    {
        $failures = !$previous || $now - (int)$previous['window_started_at'] >= 600 ? 1 : (int)$previous['failures'] + 1;
        $started = $failures === 1 ? $now : (int)$previous['window_started_at'];
        $blocked = $failures >= 3 ? $now + 600 : 0;
        if ($previous) {
            $q = $this->db->prepare('UPDATE mochi_pair_attempts SET failures=?,window_started_at=?,blocked_until=? WHERE source_hash=?');
            $q->execute([$failures, $started, $blocked, $hash]);
        } else {
            $q = $this->db->prepare('INSERT INTO mochi_pair_attempts (source_hash,failures,window_started_at,blocked_until) VALUES (?,?,?,?)');
            $q->execute([$hash, $failures, $started, $blocked]);
        }
        return $blocked > 0;
    }

    private function code(string $token, int $generation): string
    {
        $hex = substr(hash_hmac('sha256', $token . ':' . $generation, $this->secret), 0, 8);
        return sprintf('%05d', 10000 + hexdec($hex) % 90000);
    }

    private function codeHash(string $code): string
    {
        return hash_hmac('sha256', $code, $this->secret);
    }

    private function forUpdate(): string
    {
        return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }
}
