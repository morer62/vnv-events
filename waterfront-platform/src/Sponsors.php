<?php
declare(strict_types=1);

/** Sponsor is an approved Level 5 program, never a separate login role. */
final class Sponsors
{
    use SponsorPublication;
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

    public function save(array $member, array $data, bool $draft=false): bool
    {
        if (($member['role'] ?? '') !== 'member' || empty($member['verified_at']) || ($member['status'] ?? '') === 'suspended') {
            throw new ClubError('A verified Level 5 account is required.', 403);
        }
        $this->club->rate('sponsor-profile', $member['id'], 12, 3600);
        [$organization,$description,$website] = self::organizationDetails($data);
        $saved = $this->profile($member);
        if ($saved && $saved['organization'] === $organization && $saved['description'] === $description && $saved['website'] === $website
            && (!$draft || $saved['state']==='draft')) return false;
        $state=$draft ? 'draft' : 'pending';
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE organization=VALUES(organization),description=VALUES(description),website=VALUES(website),state=VALUES(state),updated_at=VALUES(updated_at),reviewed_at=NULL,reviewed_by=NULL'
            : 'ON CONFLICT(user_id) DO UPDATE SET organization=excluded.organization,description=excluded.description,website=excluded.website,state=excluded.state,updated_at=excluded.updated_at,reviewed_at=NULL,reviewed_by=NULL';
        $this->query("INSERT INTO club_sponsor_profiles (user_id,organization,description,website,state,updated_at) VALUES (?,?,?,?,?,?) $upsert",
            [$member['id'],$organization,$description,$website,$state,time()]);
        $this->club->audit($member['id'], $draft?'sponsor_profile_draft_saved':'sponsor_profile_submitted', $member['id']);
        return true;
    }

    public static function organizationDetails(array $data): array
    {
        $organization = trim(is_string($data['organization'] ?? null) ? $data['organization'] : '');
        $description = self::description($data);
        $website = trim(is_string($data['website'] ?? null) ? $data['website'] : '');
        if ($organization === '' || mb_strlen($organization) > 140 || str_contains($organization, "\0")) throw new ClubError('Enter an organization name.');
        if ($website !== '' && (strlen($website) > 300 || !filter_var($website, FILTER_VALIDATE_URL)
            || !in_array(parse_url($website, PHP_URL_SCHEME), ['https'], true))) {
            throw new ClubError('Use an HTTPS website URL or leave it blank.');
        }
        return [$organization,$description,$website];
    }

    private static function description(array $data): string
    {
        $value = trim(is_string($data['description'] ?? null) ? $data['description'] : '');
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        if ($value==='' || str_contains($value,"\0") || mb_strlen($value)>self::DESCRIPTION_LIMIT) {
            throw new ClubError('Enter a description of up to 2,000 characters.');
        }
        return $value;
    }

    public function details(array $viewer, string $id, bool $preview=false): ?array
    {
        $owner = $viewer['role']==='member' && $viewer['id']===$id && !empty($viewer['verified_at'])
            && in_array($viewer['status'],['pending','active','expired'],true);
        $admin = $viewer['role']==='admin';
        if ($admin) $this->club->staffOnly($viewer,true);
        if (!$owner && !$admin) {
            if ($viewer['role']!=='member' || (!$this->club->memberAccess()->active($viewer['id']) && !$this->club->paidPreview($viewer))
                || !$this->visibleTo($viewer,$id)) {
                throw new ClubError('Sponsor profile not available.',404);
            }
        }
        $row = $this->query('SELECT d.categories,d.social_links,d.business_address,d.show_address,d.show_phone,
            d.show_social,d.show_photo,d.first_experience_id,c.phone FROM club_sponsor_details d
            LEFT JOIN club_user_contacts c ON c.user_id=d.user_id WHERE d.user_id=?',[$id])->fetch();
        if (!$row) return null;
        $row['categories'] = json_decode($row['categories'],true,8,JSON_THROW_ON_ERROR);
        $row['social'] = json_decode($row['social_links'],true,8,JSON_THROW_ON_ERROR);
        unset($row['social_links']);
        if ($preview || (!$owner && !$admin)) {
            if (!$row['show_phone']) $row['phone']='';
            if (!$row['show_address']) $row['business_address']='';
            if (!$row['show_social']) $row['social']=[];
            unset($row['first_experience_id']);
        }
        $row['photo'] = (!$preview && ($owner || $admin)) || $row['show_photo'];
        return $row;
    }

    public function photo(array $viewer, string $id): string
    {
        if (!($this->details($viewer,$id)['photo'] ?? false)) throw new ClubError('Photo unavailable.',404);
        return $this->query('SELECT photo FROM club_sponsor_details WHERE user_id=?',[$id])->fetchColumn()
            ?: throw new ClubError('Photo unavailable.',404);
    }

    public function saveOrganization(array $member, array $data, ?string $image, bool $application=true): void
    {
        $id=$member['id'];
        $existing=$this->details($member,$id);
        $phone=WebsiteRequests::normalizePhone(inputText($data,'phone'));
        $address=trim(inputText($data,'business_address'));
        if (mb_strlen($address)>240 || preg_match('/\p{C}/u',$address) || ($address==='' && isChecked($data,'show_address'))) {
            throw new ClubError('Enter a business address before sharing it.');
        }
        if (!$existing && $image===null) throw new ClubError('Add a profile photo for your organization.');
        $jpeg=$image===null ? null : Community::normalizePhoto($image);
        $this->db->beginTransaction();
        try {
            $state=$application ? $this->club->billing()->lockApplication($member,'sponsor') : 'active';
            if (!$application && ($member['status']!=='active' || !$this->club->memberAccess()->active($id) || !$this->profile($member))) throw new ClubError('Sponsor access required.',403);
            $this->club->saveApplicationContact($member,$data,$phone);
            $this->save($member,$data,$state==='');
            $fields=[$address,(int)isChecked($data,'show_address'),(int)isChecked($data,'show_phone'),(int)isChecked($data,'show_photo')];
            if ($existing) {
                $this->query('UPDATE club_sponsor_details SET business_address=?,show_address=?,show_phone=?,show_photo=?,
                    photo=COALESCE(?,photo) WHERE user_id=?',[...$fields,$jpeg,$id]);
            } else {
                $this->query("INSERT INTO club_sponsor_details (vendor,business_address,show_address,show_phone,show_photo,photo,user_id,categories,social_links)
                    VALUES (0,?,?,?,?,?,?,'[]','[]')",[...$fields,$jpeg,$id]);
            }
            if (!$application) $this->updatePreferences($id,$data);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function updatePreferences(string $id, array $data): void
    {
        $categories=$data['categories'] ?? [];
        if (!is_array($categories) || !$categories || count($categories)>count(Partners::CATEGORIES)) {
            throw new ClubError('Choose at least one business category.');
        }
        foreach ($categories as $key) {
            if (!is_string($key) || !isset(Partners::CATEGORIES[$key])) throw new ClubError('Choose a listed business category.');
        }
        $social=MemberProfiles::socialLinks($data,true);
        $this->query('UPDATE club_sponsor_details SET categories=?,social_links=?,show_social=? WHERE user_id=?',[
            json_encode(array_values(array_unique($categories)),JSON_THROW_ON_ERROR),json_encode($social,JSON_THROW_ON_ERROR),
            (int)isChecked($data,'show_social'),$id]);
    }

    public function savePreferences(array $member,array $data): void
    {
        $this->club->rate('sponsor-preferences',$member['id'],30,3600);
        $this->db->beginTransaction();
        try {
            $this->club->billing()->lockApplication($member,'sponsor');
            if (!$this->details($member,$member['id'])) throw new ClubError('Save your organization first.');
            $this->updatePreferences($member['id'],$data);
            $this->club->audit($member['id'],'sponsor_preferences_saved',$member['id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** An approved sponsor can inspect its own listings while awaiting payment. */
    public function canReviewHosted(array $member): bool
    {
        if (($member['role'] ?? '')!=='member' || ($member['status'] ?? '')!=='pending' || empty($member['verified_at'])) return false;
        return (bool)$this->query("SELECT 1 FROM club_users u
            JOIN club_sponsor_profiles s ON s.user_id=u.id AND s.state='approved'
            JOIN club_membership_paths p ON p.user_id=u.id AND p.program='sponsor'
            JOIN club_membership_requests r ON r.user_id=u.id AND r.kind='initial'
            WHERE u.id=? AND u.status='pending' AND u.verified_at IS NOT NULL
            AND (r.state='offer_pending' OR (r.state='requested' AND EXISTS (
                SELECT 1 FROM club_sponsor_publications pub WHERE pub.request_id=r.id AND pub.user_id=u.id)))",
            [$member['id']])->fetchColumn();
    }

    public function canDraft(array $member): bool
    {
        if (($member['role'] ?? '')!=='member' || ($member['status'] ?? '')!=='pending' || empty($member['verified_at'])) return false;
        return (bool)$this->query("SELECT 1 FROM club_users u JOIN club_membership_paths m ON m.user_id=u.id AND m.program='sponsor'
            JOIN club_sponsor_details d ON d.user_id=u.id AND d.categories<>'[]'
            LEFT JOIN club_membership_requests r ON r.user_id=u.id AND r.kind='initial'
            WHERE u.id=? AND u.status='pending' AND u.verified_at IS NOT NULL AND (r.state IS NULL OR r.state='requested')
            AND NOT EXISTS (SELECT 1 FROM club_sponsor_publications pub WHERE pub.user_id=u.id)",
            [$member['id']])->fetchColumn();
    }

    public function services(array $viewer,string $id): array
    {
        $this->details($viewer,$id);
        return $this->query('SELECT id,title,description,min_cents,max_cents,updated_at FROM club_sponsor_services WHERE user_id=? ORDER BY updated_at DESC,id',[$id])->fetchAll();
    }

    public function servicePhoto(array $viewer,string $id): string
    {
        $owner=$this->query('SELECT user_id FROM club_sponsor_services WHERE id=?',[$id])->fetchColumn();
        if (!$owner || !$this->details($viewer,$owner)) throw new ClubError('Service not available.',404);
        return $this->query('SELECT jpeg FROM club_sponsor_services WHERE id=? AND user_id=?',[$id,$owner])->fetchColumn()
            ?: throw new ClubError('Service not available.',404);
    }

    public function saveService(array $member,array $data,?string $image,bool $remove=false): void
    {
        $uid=$member['id'];
        $id=inputText($data,'service');
        $this->club->rate('sponsor-services',$uid,30,3600);
        $jpeg=$image!==null ? Community::normalizePhoto($image) : null;
        $this->db->beginTransaction();
        try {
            if ($member['status']==='pending') $this->club->billing()->lockApplication($member,'sponsor');
            elseif ($member['status']!=='active' || !$this->club->memberAccess()->active($uid)) throw new ClubError('Sponsor access required.',403);
            if ($member['role']!=='member' || !$this->details($member,$uid)) throw new ClubError('Complete your organization first.',403);
            if ($id!=='' && !$this->query('SELECT 1 FROM club_sponsor_services WHERE id=? AND user_id=?',[$id,$uid])->fetchColumn()) {
                throw new ClubError('Service not available.',404);
            }
            if ($remove) {
                if ($id==='') throw new ClubError('Choose a service.');
                $this->query('DELETE FROM club_sponsor_services WHERE id=? AND user_id=?',[$id,$uid]);
            } else {
                $title=trim(inputText($data,'title'));
                if ($title==='' || mb_strlen($title)>120 || preg_match('/\p{C}/u',$title)) throw new ClubError('Enter a service title of up to 120 characters.');
                $prices=[
                    MembershipBilling::parseDollars(inputText($data,'min_price'),999999999),
                    MembershipBilling::parseDollars(inputText($data,'max_price'),999999999),
                ];
                if ($prices[0]>$prices[1]) throw new ClubError('The maximum price must be at least the minimum price.');
                $values=[$title,self::description($data),...$prices,time(),$jpeg];
                if ($id==='') {
                    if ($jpeg===null) throw new ClubError('Add a photo for this service.');
                    $id=Club::issueId();
                    $this->query('INSERT INTO club_sponsor_services (title,description,min_cents,max_cents,updated_at,jpeg,id,user_id) VALUES (?,?,?,?,?,?,?,?)',[...$values,$id,$uid]);
                } else {
                    $this->query('UPDATE club_sponsor_services SET title=?,description=?,min_cents=?,max_cents=?,updated_at=?,jpeg=COALESCE(?,jpeg) WHERE id=? AND user_id=?',[...$values,$id,$uid]);
                }
            }
            $this->club->audit($uid,$remove?'sponsor_service_removed':'sponsor_service_saved',$id);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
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
            elseif (in_array($state,['pending','approved','declined','draft'],true)) { $where[]='p.state=?'; $args[]=$state; }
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

    /** Published organizations are visible only inside the club. */
    public function directory(array $viewer): array
    {
        if (($viewer['role'] ?? '') !== 'member' || (!$this->club->memberAccess()->active($viewer['id']) && !$this->club->paidPreview($viewer))) {
            throw new ClubError('Approved club membership is required.', 403);
        }
        $now=time();
        $active=self::visibleSql('u',$now);
        return $this->query("SELECT p.user_id,p.organization,p.description,p.website,
            EXISTS (SELECT 1 FROM club_sponsor_details d WHERE d.user_id=u.id AND d.show_photo=1 AND d.photo IS NOT NULL) AS shared_photo,
            EXISTS (SELECT 1 FROM club_sponsor_follows f WHERE f.sponsor_id=u.id AND f.user_id=?) AS following
            FROM club_sponsor_profiles p
            JOIN club_users u ON u.id=p.user_id
            WHERE $active AND p.state='approved'
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))
            ORDER BY p.organization LIMIT 100", [$viewer['id'],$viewer['id'],$viewer['id']])->fetchAll();
    }
}
