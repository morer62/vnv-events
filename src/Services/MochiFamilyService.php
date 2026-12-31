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
    public const CHILD_PASSWORD_MIN = 4;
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

    public function limitLogin(string $source,int $max=15): void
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
        if ((int)$q->fetchColumn()>$max) throw new DomainException('Try again later.',429);
    }

    public function families(int $administrator): array
    {
        if ($this->adult($administrator)!==1) throw new DomainException('Administrator required.');
        $q=$this->db->prepare('SELECT u.id,u.name,u.email,u.is_active,fp.registered_at,plan.label,
            (SELECT count(*) FROM mochi_family_members WHERE adult_id=u.id) AS children,
            (SELECT max(COALESCE(s.last_input_at,s.started_at)) FROM mochi_play_sessions s
                JOIN mochi_family_members m ON m.profile_id=s.profile_id WHERE m.adult_id=u.id) AS last_use
            FROM users u JOIN mochi_family_plans fp ON fp.adult_id=u.id JOIN mochi_plans plan ON plan.code=fp.plan_code
            WHERE u.id_owner=? AND u.level IN (1,2) ORDER BY u.level,u.name');
        $q->execute([SiteContext::businessOwnerId()]);
        $families=$q->fetchAll(PDO::FETCH_ASSOC);
        // The directory only needs a name and language, never credentials or progress.
        $q=$this->db->prepare('SELECT p.owner_id,p.id,p.display_name,p.language
            FROM mochi_child_profiles p JOIN mochi_family_members m ON m.profile_id=p.id AND m.adult_id=p.owner_id
            JOIN users c ON c.id=m.child_id WHERE c.id_owner=? AND c.level=5 AND c.is_active=1 ORDER BY p.id');
        $q->execute([SiteContext::businessOwnerId()]);
        $profiles=[];
        foreach ($q as $profile) $profiles[$profile['owner_id']][]=$profile;
        foreach ($families as &$account) $account['profiles']=$profiles[$account['id']]??[];
        unset($account);
        return $families;
    }

    public function setProfileLanguage(int $actor,int $adult,int $profile,string $language): void
    {
        if ($this->adult($actor)!==1 && $actor!==$adult) throw new DomainException('Profile unavailable.');
        if (!in_array($language,['es','en'],true)) throw new DomainException('Check the profile name and language.');
        $this->child($adult,$profile);
        $q=$this->db->prepare('UPDATE mochi_child_profiles SET language=? WHERE id=? AND owner_id=?');
        $q->execute([$language,$profile,$adult]);
    }

    public function setActive(int $administrator,int $adult,bool $active): void
    {
        if ($this->adult($administrator)!==1) throw new DomainException('Administrator required.');
        $q=$this->db->prepare('UPDATE users SET is_active=? WHERE id=? AND id_owner=? AND level=2');
        $q->execute([(int)$active,$adult,SiteContext::businessOwnerId()]);
        if (!$q->rowCount()) throw new DomainException('Adult account unavailable.');
    }

    public function childLogin(string $username,string $password): array
    {
        $rate='child:'.strtolower(trim($username));
        $this->checkAttempts($rate);
        $q=$this->db->prepare('SELECT u.password,m.adult_id,m.profile_id FROM users u
            JOIN mochi_family_members m ON m.child_id=u.id
            WHERE u.username=? AND u.id_owner=? AND u.level=5 AND u.is_active=1 AND u.email IS NULL');
        $q->execute([trim($username),SiteContext::businessOwnerId()]);
        $user=$q->fetch(PDO::FETCH_ASSOC);
        if (!$user || strlen($password)>72 || !HashService::verifyPassword($password,$user['password'])) {
            $this->limitLogin($rate,4);
            throw new DomainException('Invalid credentials.');
        }
        $owner=(int)$user['adult_id'];
        $profile=(int)$user['profile_id'];
        $this->child($owner,$profile);
        $this->clearAttempts($rate);
        return [$owner,$profile];
    }

    public function checkAttempts(string $source): void
    {
        $q=$this->db->prepare('SELECT attempts FROM mochi_login_limits WHERE source_hash=? AND expires_at>?');
        $q->execute([hash_hmac('sha256',$source,(string)$_ENV['VNV_SECRET_KEY']),time()]);
        if ((int)$q->fetchColumn()>=5) throw new DomainException('Try again later.',429);
    }

    public function clearAttempts(string $source): void
    {
        $this->db->prepare('DELETE FROM mochi_login_limits WHERE source_hash=?')
            ->execute([hash_hmac('sha256',$source,(string)$_ENV['VNV_SECRET_KEY'])]);
    }

    public function confirmAdult(int $owner,string $password): void
    {
        $this->adult($owner);
        $rate='parent:'.$owner;
        $this->checkAttempts($rate);
        $q=$this->db->prepare('SELECT password FROM users WHERE id=? AND id_owner=?');
        $q->execute([$owner,SiteContext::businessOwnerId()]);
        $hash=$q->fetchColumn();
        if (!$hash || strlen($password)>72 || !HashService::verifyPassword($password,$hash)) {
            $this->limitLogin($rate,4);
            throw new DomainException('Incorrect adult password.',1004);
        }
        $this->clearAttempts($rate);
    }

    public function updateChildLogin(int $owner,int $profile,string $username,string $password): void
    {
        $child=$this->child($owner,$profile);
        $username=trim($username);
        if (!preg_match('/^[a-zA-Z0-9._-]{3,40}$/D',$username)) throw new DomainException('Invalid username.');
        $q=$this->db->prepare('SELECT username FROM users WHERE id=?');
        $q->execute([$child]);
        if ($password==='' && !$q->fetchColumn()) throw new DomainException('Child password required.');
        $hash=$password==='' ? null : $this->password($password,self::CHILD_PASSWORD_MIN);
        try {
            $q=$this->db->prepare('UPDATE users SET username=?,password=COALESCE(?,password) WHERE id=? AND level=5 AND email IS NULL');
            $q->execute([$username,$hash,$child]);
        } catch (\PDOException $e) {
            if ($e->getCode()==='23000') throw new DomainException('Username already in use.');
            throw $e;
        }
    }

    private function password(string $password, int $minimum): string
    {
        if (mb_strlen($password)<$minimum || strlen($password)>72 || trim($password)==='' || str_contains($password,"\0")) {
            throw new DomainException('Invalid password length or content.', 1003);
        }
        return HashService::hashPassword($password);
    }

    public function register(string $email,string $name,string $password,bool $adultConsent=false): void
    {
        if (!self::enabled() || !$adultConsent) throw new DomainException('Adult consent required.');
        $name=trim(strip_tags($name));
        $email=mb_strtolower(trim($email));
        if ($name==='' || mb_strlen($name)>80 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) {
            throw new DomainException('Check your details.');
        }
        $password=$this->password($password, self::SIGNUP_PASSWORD_MIN);
        $this->db->beginTransaction();
        try {
            $now=time();
            $q=$this->db->prepare('INSERT INTO users(name,email,password,level,id_owner) VALUES(?,?,?,2,?)');
            $q->execute([$name,$email,$password,SiteContext::businessOwnerId()]);
            $id=$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO mochi_adult_consents(adult_id,accepted_at,version) VALUES(?,?,?)');
            $q->execute([$id,$now,self::CONSENT_VERSION]);
            $this->db->prepare("INSERT INTO mochi_family_plans (adult_id,plan_code,registered_at) VALUES(?,'friends',?)")->execute([$id,$now]);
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
        // The child's username is set by its adult. Child accounts never receive an email or API token.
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
