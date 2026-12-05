<?php
declare(strict_types=1);

use App\Services\HashService;

/** Waterfront PDO adapter for the VNV identity contract. Never opens a VNV database. */
final class WaterfrontIdentityRepository
{
    private const SOURCE = "SELECT id, name, email, password_hash AS password,
        CASE role WHEN 'admin' THEN 1 WHEN 'staff' THEN 4 WHEN 'member' THEN 5 ELSE NULL END AS level,
        CASE WHEN verified_at IS NOT NULL AND status IN ('pending', 'active') THEN 1 ELSE 0 END AS is_active,
        status, verified_at, created_at FROM club_users";
    private const DUMMY = '$2y$10$yhOb9MS0TMf4RzDUoGYSqOrxZSu9BLIn7MdULRBB6T6UaL3ug/RXi';

    public function __construct(private readonly PDO $db) {}

    /** Add the canonical identity projection without copying or rewriting any account. */
    public static function install(PDO $db): void
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $type = $db->query("SELECT type FROM sqlite_master WHERE name='users'")->fetchColumn();
            $view = 'view';
            $create = 'CREATE VIEW users AS ';
        } else {
            $type = $db->query("SELECT TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'")->fetchColumn();
            $view = 'VIEW';
            $create = 'CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW users AS ';
        }
        if ($type !== false && $type !== $view) throw new RuntimeException('Unexpected users object; no changes made.');
        if ($type === false) $db->exec($create . self::SOURCE);
        $db->query('SELECT id, name, email, password, level, is_active, status, verified_at, created_at FROM users WHERE 1=0');
    }

    public static function hash(string $password): string
    {
        return HashService::hashPassword($password);
    }

    public static function matches(string $password, ?string $hash): bool
    {
        return strlen($password) <= 72 && !str_contains($password, "\0")
            && HashService::verifyPassword($password, $hash ?? self::DUMMY) && $hash !== null;
    }

    public function byEmail(string $email): ?array
    {
        return $this->read('SELECT u.id,u.name,u.email,u.password,u.level,u.is_active,u.status,u.verified_at FROM %s u WHERE u.email=?', [$email]);
    }

    public function bySession(string $digest, int $now): ?array
    {
        return $this->read("SELECT u.id,u.name,u.email,u.level,u.is_active,u.status,u.verified_at,u.created_at
            FROM %s u JOIN club_tokens t ON t.user_id=u.id
            WHERE t.digest=? AND t.expires_at>? AND t.purpose='session' AND u.is_active=1", [$digest, $now]);
    }

    private function read(string $query, array $parameters): ?array
    {
        try {
            $result = $this->db->prepare(sprintf($query, 'users'));
            $result->execute($parameters);
        } catch (PDOException $e) {
            // Code can be deployed ahead of the additive migration; fall back only to the same fixed projection.
            if ($e->getCode() !== '42S02' && !str_contains($e->getMessage(), 'no such table: users')) throw $e;
            $result = $this->db->prepare(sprintf($query, '(' . self::SOURCE . ')'));
            $result->execute($parameters);
        }
        $user = $result->fetch();
        if (!$user) return null;
        $user['role'] = match ((int) $user['level']) { 1 => 'admin', 4 => 'staff', 5 => 'member', default => null };
        return $user['role'] === null ? null : $user;
    }
}
