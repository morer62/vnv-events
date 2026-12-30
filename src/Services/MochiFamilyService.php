<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use App\Utils\SiteContext;
use DomainException;
use PDO;

final class MochiFamilyService
{
    public const CONSENT_VERSION = 'family-v1';
    public const SIGNUP_PASSWORD_MIN = 8;
    public const CHANGE_PASSWORD_MIN = 12;
    private PDO $db;

    public function __construct(?PDO $db=null)
    {
        $this->db=$db??(new Connection())->pdo();
        if (SiteContext::siteKey()!=='mochi' || (int)($_ENV['SITE_BUSINESS_USER_ID']??0)<1) {
            throw new DomainException('Mochi family access unavailable.');
        }
    }

    public static function enabled(): bool
    {
        return ($_ENV['MOCHI_FAMILIES']??'')==='1';
    }

    public function adult(int $id): int
    {
        $q=$this->db->prepare('SELECT level FROM users WHERE id=? AND id_owner=? AND level IN (1,2) AND is_active=1');
        $q->execute([$id,SiteContext::businessOwnerId()]);
        $level=(int)$q->fetchColumn();
        if (!$level) throw new DomainException('Adult account unavailable.');
        return $level;
    }

    public function limitLogin(string $source): void
    {
        if (empty($_ENV['VNV_SECRET_KEY'])) throw new DomainException('Mochi family access unavailable.');
        $key=hash_hmac('sha256',$source,(string)$_ENV['VNV_SECRET_KEY']);
        $now=time();
        $this->db->prepare('DELETE FROM mochi_login_limits WHERE expires_at<=?')->execute([$now]);
        $q=$this->db->prepare('INSERT INTO mochi_login_limits(source_hash,attempts,expires_at) VALUES(?,1,?)
            ON CONFLICT(source_hash) DO UPDATE SET attempts=attempts+1');
        $q->execute([$key,$now+600]);
        $q=$this->db->prepare('SELECT attempts FROM mochi_login_limits WHERE source_hash=?');
        $q->execute([$key]);
        if ((int)$q->fetchColumn()>15) throw new DomainException('Try again later.',429);
    }

    public function invite(int $adminId): string
    {
        if ($this->adult($adminId)!==1) throw new DomainException('Administrator required.');
        $code=bin2hex(random_bytes(16));
        $q=$this->db->prepare('INSERT INTO mochi_family_invites(code_hash,created_by,expires_at) VALUES(?,?,?)');
        $q->execute([hash('sha256',$code),$adminId,time()+86400]);
        return $code;
    }

    private function password(string $password, int $minimum): string
    {
        if (mb_strlen($password)<$minimum || strlen($password)>72 || trim($password)==='' || str_contains($password,"\0")) {
            throw new DomainException('Invalid password length or content.', 1003);
        }
        return HashService::hashPassword($password);
    }

    public function register(string $email,string $name,string $password,string $invite='',bool $adultConsent=false): void
    {
        if (!self::enabled() || !$adultConsent) throw new DomainException('Adult consent required.');
        $name=trim(strip_tags($name));
        $email=mb_strtolower(trim($email));
        $invite=trim($invite);
        if ($name==='' || mb_strlen($name)>80 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 ||
            ($invite!=='' && !preg_match('/^[a-f0-9]{32}$/D',$invite))) {
            throw new DomainException('Check your details.');
        }
        $password=$this->password($password, self::SIGNUP_PASSWORD_MIN);
        $this->db->beginTransaction();
        try {
            $now=time();
            if ($invite!=='') {
                $hash=hash('sha256',$invite);
                $q=$this->db->prepare('UPDATE mochi_family_invites SET used_at=? WHERE code_hash=? AND used_at IS NULL
                    AND expires_at>? AND created_by IN (SELECT id FROM users WHERE id_owner=? AND level=1 AND is_active=1)');
                $q->execute([$now,$hash,$now,SiteContext::businessOwnerId()]);
                if ($q->rowCount()!==1) throw new DomainException('Invitation unavailable or expired.');
            }
            $q=$this->db->prepare('INSERT INTO users(name,email,password,level,id_owner) VALUES(?,?,?,2,?)');
            $q->execute([$name,$email,$password,SiteContext::businessOwnerId()]);
            $id=$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO mochi_adult_consents(adult_id,accepted_at,version) VALUES(?,?,?)');
            $q->execute([$id,$now,self::CONSENT_VERSION]);
            if ($invite!=='') {
                $q=$this->db->prepare('UPDATE mochi_family_invites SET used_by=? WHERE code_hash=?');
                $q->execute([$id,$hash]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof DomainException) throw $e;
            throw new DomainException('Could not register. Check your email and details.');
        }
    }

    public function changePassword(int $id,string $old,string $new): void
    {
        $this->adult($id);
        $q=$this->db->prepare('SELECT password FROM users WHERE id=? AND id_owner=?');
        $q->execute([$id,SiteContext::businessOwnerId()]);
        $hash=$q->fetchColumn();
        if (!$hash || !HashService::verifyPassword($old,$hash)) throw new DomainException('Check your current password.');
        $q=$this->db->prepare('UPDATE users SET password=?,api_token=NULL WHERE id=? AND password=?');
        $q->execute([$this->password($new, self::CHANGE_PASSWORD_MIN),$id,$hash]);
        if ($q->rowCount()!==1) throw new DomainException('Please sign in again.');
    }

    public function link(int $adult,int $profile,string $name,?string $legacyId=null): int
    {
        $this->adult($adult);
        $q=$this->db->prepare('SELECT id FROM mochi_child_profiles WHERE id=? AND owner_id=?');
        $q->execute([$profile,$adult]);
        if (!$q->fetchColumn()) throw new DomainException('Profile unavailable.');
        // No reusable password or email is issued. A child can only enter through a parent handoff.
        $q=$this->db->prepare('INSERT INTO users(name,password,level,id_owner) VALUES(?,?,5,?)');
        $q->execute([$name,'!',SiteContext::businessOwnerId()]);
        $child=(int)$this->db->lastInsertId();
        $q=$this->db->prepare('INSERT INTO mochi_family_members(profile_id,adult_id,child_id,legacy_id) VALUES(?,?,?,?)');
        $q->execute([$profile,$adult,$child,$legacyId]);
        return $child;
    }

    public function child(int $adult,int $profile): int
    {
        $this->adult($adult);
        $q=$this->db->prepare('SELECT c.id FROM mochi_family_members m JOIN users c ON c.id=m.child_id
            JOIN mochi_child_profiles p ON p.id=m.profile_id AND p.owner_id=m.adult_id
            WHERE m.profile_id=? AND m.adult_id=? AND c.level=5 AND c.is_active=1 AND c.id_owner=?');
        $q->execute([$profile,$adult,SiteContext::businessOwnerId()]);
        $child=(int)$q->fetchColumn();
        if (!$child) throw new DomainException('Profile unavailable.');
        return $child;
    }
}
