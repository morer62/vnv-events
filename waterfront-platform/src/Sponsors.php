<?php
declare(strict_types=1);

/** Sponsor is an approved Level 5 program, never a separate login role. */
final class Sponsors
{
    public const DESCRIPTION_LIMIT = 2000;

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function install(PDO $db): void
    {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') return;
        $column = $db->prepare("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME='description' AND DATA_TYPE='varchar'");
        foreach (['club_sponsor_profiles' => '', 'club_member_invites' => " DEFAULT ''"] as $table => $default) {
            $column->execute([$table]);
            $length = $column->fetchColumn();
            $column->closeCursor();
            if ($length === false) throw new RuntimeException("Missing description column in $table.");
            if ((int)$length >= self::DESCRIPTION_LIMIT) continue;
            $limit = self::DESCRIPTION_LIMIT;
            $db->exec("ALTER TABLE $table MODIFY COLUMN description VARCHAR($limit)
                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL$default");
        }
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function profile(array $member): ?array
    {
        if (($member['role'] ?? '') !== 'member') throw new ClubError('Member access is required.', 403);
        return $this->query('SELECT organization,description,website,state,updated_at,reviewed_at FROM club_sponsor_profiles WHERE user_id=?', [$member['id']])->fetch() ?: null;
    }

    public function save(array $member, array $data): bool
    {
        if (($member['role'] ?? '') !== 'member' || empty($member['verified_at']) || ($member['status'] ?? '') === 'suspended') {
            throw new ClubError('A verified Level 5 account is required.', 403);
        }
        $this->club->rate('sponsor-profile', $member['id'], 12, 3600);
        [$organization,$description,$website] = self::organizationDetails($data);
        $saved = $this->profile($member);
        if ($saved && $saved['organization'] === $organization && $saved['description'] === $description && $saved['website'] === $website) return false;
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE organization=VALUES(organization),description=VALUES(description),website=VALUES(website),state=VALUES(state),updated_at=VALUES(updated_at),reviewed_at=NULL,reviewed_by=NULL'
            : 'ON CONFLICT(user_id) DO UPDATE SET organization=excluded.organization,description=excluded.description,website=excluded.website,state=excluded.state,updated_at=excluded.updated_at,reviewed_at=NULL,reviewed_by=NULL';
        $this->query("INSERT INTO club_sponsor_profiles (user_id,organization,description,website,state,updated_at) VALUES (?,?,?,?,'pending',?) $upsert",
            [$member['id'],$organization,$description,$website,time()]);
        $this->club->audit($member['id'], 'sponsor_profile_submitted', $member['id']);
        return true;
    }

    public static function organizationDetails(array $data): array
    {
        $organization = trim(is_string($data['organization'] ?? null) ? $data['organization'] : '');
        $description = trim(is_string($data['description'] ?? null) ? $data['description'] : '');
        $description = str_replace(["\r\n", "\r"], "\n", $description);
        $website = trim(is_string($data['website'] ?? null) ? $data['website'] : '');
        if ($organization === '' || mb_strlen($organization) > 140 || $description === ''
            || str_contains($organization, "\0") || str_contains($description, "\0")) {
            throw new ClubError('Add an organization and a business description.');
        }
        if (mb_strlen($description) > self::DESCRIPTION_LIMIT) {
            throw new ClubError('Keep your business description within '.number_format(self::DESCRIPTION_LIMIT).' characters.');
        }
        if ($website !== '' && (strlen($website) > 300 || !filter_var($website, FILTER_VALIDATE_URL)
            || !in_array(parse_url($website, PHP_URL_SCHEME), ['https'], true))) {
            throw new ClubError('Use an HTTPS website URL or leave it blank.');
        }
        return [$organization,$description,$website];
    }

    public function queue(array $operator, string $state='', string $search=''): array
    {
        $this->club->staffOnly($operator, true);
        $conditions=['u.role=\'member\''];
        $args=[];
        if (in_array($state,['pending','approved','declined'],true)) { $conditions[]='p.state=?'; $args[]=$state; }
        if ($search!=='') {
            if (mb_strlen($search)>120) throw new ClubError('Search is too long.');
            $contains='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
            $conditions[]="(p.organization LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
            array_push($args,$contains,$contains,$contains);
        }
        return $this->query("SELECT p.user_id,p.organization,p.description,p.website,p.state,p.updated_at,u.name,u.email,u.status
            FROM club_sponsor_profiles p JOIN club_users u ON u.id=p.user_id WHERE ".implode(' AND ',$conditions)."
            ORDER BY CASE p.state WHEN 'pending' THEN 0 ELSE 1 END,p.updated_at DESC LIMIT 100",$args)->fetchAll();
    }

    public function workspace(array $operator, string $state='', string $search='', string $person=''): array
    {
        $this->club->staffOnly($operator,true);
        $where=["u.role='member'","(p.user_id IS NOT NULL OR m.program='sponsor' OR (m.program IS NULL AND i.program='sponsor') OR a.partner_id IS NOT NULL)"];
        $args=[];
        if ($person!=='') {
            $where[]='u.id=?';
            $args[]=$person;
        } else {
            if ($state==='incomplete') $where[]='p.user_id IS NULL';
            elseif (in_array($state,['pending','approved','declined'],true)) { $where[]='p.state=?'; $args[]=$state; }
            if ($search!=='') {
                $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],mb_substr($search,0,120)).'%';
                $where[]="(COALESCE(p.organization,i.organization,l.name) LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
                array_push($args,$term,$term,$term);
            }
        }
        return $this->query("SELECT u.id AS user_id,u.name,u.email,u.status,COALESCE(p.organization,i.organization,l.name,u.name) AS organization,
            COALESCE(p.description,i.description,'') AS description,COALESCE(p.website,i.website,'') AS website,
            COALESCE(p.state,'incomplete') AS state,l.id AS listing_id,l.status AS listing_status
            FROM club_users u LEFT JOIN club_sponsor_profiles p ON p.user_id=u.id
            LEFT JOIN club_membership_paths m ON m.user_id=u.id LEFT JOIN club_member_invites i ON i.user_id=u.id
            LEFT JOIN club_partner_accounts a ON a.user_id=u.id LEFT JOIN club_partners l ON l.id=a.partner_id
            WHERE ".implode(' AND ',$where)." ORDER BY CASE WHEN p.state='pending' THEN 0 ELSE 1 END,u.name,u.id LIMIT 100",$args)->fetchAll();
    }

    public function review(array $operator, string $memberId, bool $approve): void
    {
        $this->club->staffOnly($operator, true);
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_sponsor_profiles SET state=state WHERE user_id=?', [$memberId]);
            $profile = $this->query("SELECT p.state,u.status,u.role FROM club_sponsor_profiles p JOIN club_users u ON u.id=p.user_id WHERE p.user_id=?", [$memberId])->fetch();
            if (!$profile || $profile['role'] !== 'member' || $profile['status'] === 'suspended' || $profile['state'] !== 'pending') {
                throw new ClubError('This sponsor application is not awaiting review.', 409);
            }
            $this->query('UPDATE club_sponsor_profiles SET state=?,reviewed_at=?,reviewed_by=? WHERE user_id=?',
                [$approve?'approved':'declined',time(),$operator['id'],$memberId]);
            $this->club->audit($operator['id'], $approve?'sponsor_profile_approved':'sponsor_profile_declined', $memberId);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function active(array $member): bool
    {
        if (($member['role'] ?? '') !== 'member' || ($member['status'] ?? '') !== 'active') return false;
        return ($this->club->memberAccess()->term($member['id'],true)['state'] ?? '') === 'active'
            && $this->query("SELECT 1 FROM club_sponsor_profiles WHERE user_id=? AND state='approved'",[$member['id']])->fetchColumn();
    }

    /** Only currently entitled sponsors are visible to approved members. */
    public function directory(array $viewer): array
    {
        if (($viewer['role'] ?? '') !== 'member' || ($viewer['status'] ?? '') !== 'active') {
            throw new ClubError('Approved club membership is required.', 403);
        }
        $now=time();
        $active=MemberAccess::activeSql('u',$now);
        return $this->query("SELECT p.organization,p.description,p.website FROM club_sponsor_profiles p
            JOIN club_users u ON u.id=p.user_id
            WHERE $active AND p.state='approved' AND (EXISTS (SELECT 1 FROM club_sponsor_terms t
                WHERE t.user_id=p.user_id AND t.starts_at<=? AND t.ends_at>?)
                OR EXISTS (SELECT 1 FROM club_complimentary_terms c
                WHERE c.user_id=p.user_id AND c.program='sponsor' AND c.starts_at<=? AND c.ends_at>?))
            ORDER BY p.organization LIMIT 100", [$now,$now,$now,$now])->fetchAll();
    }
}
