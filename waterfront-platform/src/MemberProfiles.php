<?php
declare(strict_types=1);

/** Optional community details. Membership application files never enter this surface. */
final class MemberProfiles
{
    public const NETWORKS = [
        'instagram' => ['Instagram', ['instagram.com', 'www.instagram.com']],
        'facebook' => ['Facebook', ['facebook.com', 'www.facebook.com']],
        'linkedin' => ['LinkedIn', ['linkedin.com', 'www.linkedin.com']],
        'tiktok' => ['TikTok', ['tiktok.com', 'www.tiktok.com']],
    ];
    public const SLOTS = [0=>'Profile photo', 1=>'Cover photo', 2=>'Portfolio photo 1', 3=>'Portfolio photo 2',
        4=>'Portfolio photo 3', 5=>'Portfolio photo 4', 6=>'Portfolio photo 5'];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function enabled(): bool
    {
        return setting('WATERFRONT_MEMBER_SOCIAL_ENABLED', setting('WATERFRONT_ENV') === 'local' ? '1' : '0') === '1';
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s;
    }

    private function owner(array $u): void
    {
        if (!self::enabled()) throw new ClubError('Community profiles are not available.', 404);
        if (($u['role'] ?? '') !== 'member' || empty($u['verified_at']) || !in_array($u['status'], ['pending','active'], true)) {
            throw new ClubError('A verified Level 5 account is required.', 403);
        }
    }

    private function settings(string $id): array
    {
        $row = $this->query('SELECT share_with_attendees,interests,social_links FROM club_profile_details WHERE user_id=?', [$id])->fetch();
        $links = json_decode($row['social_links'] ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        $interests = json_decode($row['interests'] ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        return [
            'shared'=>(bool)($row['share_with_attendees'] ?? false),
            'interests'=>array_values(array_intersect($interests,array_keys(WebsiteRequests::INTERESTS))),
            'social'=>array_intersect_key($links,self::NETWORKS),
            // Existing profiles have neither permission. Avatar visibility is independent.
            'review_visible'=>($links['_visibility']['review'] ?? false) === true,
            'connections_visible'=>($links['_visibility']['connections'] ?? false) === true,
            'show_county'=>($links['_visibility']['county'] ?? false) === true,
        ];
    }

    private function slots(string $id): array
    {
        return array_map('intval', $this->query('SELECT slot FROM club_profile_images WHERE user_id=? ORDER BY slot', [$id])->fetchAll(PDO::FETCH_COLUMN));
    }

    public function own(array $u): array
    {
        $this->owner($u);
        return $this->settings($u['id']) + ['slots'=>$this->slots($u['id']),'listed'=>(bool)$this->query(
            'SELECT 1 FROM club_profile_links WHERE user_id=?',[$u['id']])->fetchColumn()];
    }

    public function directory(array $viewer,string $search): array
    {
        $preview=$this->club->paidPreview($viewer);
        if (!self::enabled() || (!$preview && !$this->club->memberAccess()->active($viewer['id']))) {
            throw new ClubError('Club access is required.',403);
        }
        $active=$preview ? "u.status='pending' AND u.verified_at IS NOT NULL" : MemberAccess::activeSql('u',time());
        $rows=$this->query("SELECT u.id,u.name,u.status,u.verified_at,u.role,u.email,
            EXISTS (SELECT 1 FROM club_profile_details d JOIN club_profile_images i ON i.user_id=d.user_id
                WHERE d.user_id=u.id AND d.share_with_attendees=1 AND i.slot=0) AS avatar
            FROM club_profile_links l JOIN club_users u ON u.id=l.user_id
            WHERE $active AND u.id<>? AND NOT EXISTS (SELECT 1 FROM club_sponsor_profiles sp WHERE sp.user_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))
            ORDER BY u.name,u.id",[$viewer['id'],$viewer['id'],$viewer['id']])->fetchAll();
        $people=[];
        foreach ($rows as $row) {
            if ($search!=='' && mb_stripos($row['name'],$search)===false) continue;
            if ($preview && !$this->club->paidPreview($row)) continue;
            $people[]=['id'=>$row['id'],'name'=>$row['name'],'photo'=>$row['avatar']?'?view=profile-photo&id='.$row['id'].'&slot=0':'','type'=>'Member'];
        }
        return $people;
    }

    public function shareLink(array $u,bool $enabled): void
    {
        $this->owner($u);
        if (!$this->club->memberAccess()->active($u['id']) && !$this->club->paidPreview($u)) throw new ClubError('Active membership is required.',403);
        $this->club->rate('profile-link',$u['id'],20,3600);
        if (!$enabled) {
            $this->query('DELETE FROM club_profile_links WHERE user_id=?',[$u['id']]);
            $this->query('DELETE FROM club_community_locations WHERE user_id=?',[$u['id']]);
            return;
        }
        $sql=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'INSERT INTO club_profile_links (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id=user_id'
            : 'INSERT INTO club_profile_links (user_id) VALUES (?) ON CONFLICT(user_id) DO NOTHING';
        $this->query($sql,[$u['id']]);
    }

    public static function url(string $id): string
    {
        return '?view=member-profile&member='.rawurlencode($id);
    }

    public function peer(array $u, string $id): array
    {
        if (!self::enabled()) throw new ClubError('Community profiles are not available.', 404);
        if ($u['id']===$id) {
            $this->owner($u);
            $active=$this->club->memberAccess()->active($id);
            return ['id'=>$id,'name'=>$u['name'],'relation'=>'self','avatar'=>$active && $this->sharedAvatar($id),
                'details'=>$active ? $this->sharedDetails($id,'connections_visible') : null,
                'county'=>$active ? $this->sharedCounty($id) : '',
                'link'=>(bool)$this->query('SELECT 1 FROM club_profile_links WHERE user_id=?',[$id])->fetchColumn()];
        }
        try {
            $peer = $this->club->community()->peer($u,$id);
        } catch (ClubError $error) {
            if ($error->status===404 && $this->club->paidPreview($u)) {
                $person=array_column($this->directory($u,''),null,'id')[$id]??null;
                if ($person) return ['id'=>$id,'name'=>$person['name'],'relation'=>'private','avatar'=>$person['photo']!=='','details'=>null];
            }
            if ($error->status!==404 || !$this->club->memberAccess()->active($u['id'])) throw $error;
            $active=MemberAccess::activeSql('a',time());
            $name=$this->query("SELECT a.name FROM club_profile_links l JOIN club_users a ON a.id=l.user_id
                WHERE a.id=? AND $active AND NOT EXISTS (SELECT 1 FROM club_blocks b
                WHERE (b.actor_id=a.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=a.id))",[$id,$u['id'],$u['id']])->fetchColumn();
            if ($name!==false) return ['id'=>$id,'name'=>$name,'relation'=>'private','avatar'=>$this->sharedAvatar($id),'details'=>null,'county'=>$this->sharedCounty($id)];
            if (!Community::enabled()) throw $error;
            $posts=$this->club->community()->timeline($u,$id);
            if (!$posts || $posts[0]['sponsor']) throw $error;
            return ['id'=>$id,'name'=>$posts[0]['author'],'relation'=>'private','avatar'=>false,'details'=>null];
        }
        $details = $peer['relation']==='accepted' ? $this->sharedDetails($id,'connections_visible') : null;
        return $peer + ['avatar'=>$this->sharedAvatar($id), 'details'=>$details,'county'=>$this->sharedCounty($id)];
    }

    private function sharedCounty(string $id): string
    {
        if (!$this->settings($id)['show_county']) return '';
        return (string)$this->query('SELECT county FROM club_member_regions WHERE user_id=?',[$id])->fetchColumn();
    }

    public function forReview(array $admin, string $id): ?array
    {
        $this->club->staffOnly($admin,true);
        if (!self::enabled() || !$this->query("SELECT 1 FROM club_users WHERE id=? AND role='member'
            AND verified_at IS NOT NULL AND status IN ('pending','active')",[$id])->fetchColumn()) return null;
        return $this->sharedDetails($id,'review_visible');
    }

    private function sharedDetails(string $id, string $visibility): ?array
    {
        $settings=$this->settings($id);
        if (!$settings[$visibility]) return null;
        $bio=$this->query('SELECT bio FROM club_profiles WHERE user_id=?',[$id])->fetchColumn();
        // Never expose the private area, contact data, application or portfolio.
        return ['bio'=>(string)$bio,'interests'=>$settings['interests'],'social'=>$settings['social'],
            'avatar'=>$visibility==='review_visible' && in_array(0,$this->slots($id),true)];
    }

    public function sharedAvatar(string $id): bool
    {
        return (bool)$this->query('SELECT 1 FROM club_profile_details d JOIN club_profile_images i ON i.user_id=d.user_id
            WHERE d.user_id=? AND d.share_with_attendees=1 AND i.slot=0',[$id])->fetchColumn();
    }

    public function shareAvatar(array $u,bool $enabled): void
    {
        $this->owner($u);
        if ($enabled && !$this->club->memberAccess()->active($u['id'])) throw new ClubError('Active club membership is required.',403);
        $upsert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE share_with_attendees=VALUES(share_with_attendees)'
            : 'ON CONFLICT(user_id) DO UPDATE SET share_with_attendees=excluded.share_with_attendees';
        $this->query("INSERT INTO club_profile_details (user_id,share_with_attendees,interests,social_links) VALUES (?,?,'[]','[]') ".$upsert,[$u['id'],(int)$enabled]);
    }

    public function saveCountyVisibility(array $u, bool $visible): void
    {
        $this->owner($u);
        $stored = $this->query('SELECT social_links FROM club_profile_details WHERE user_id=?',[$u['id']])->fetchColumn();
        $links = json_decode($stored ?: '[]',true,8,JSON_THROW_ON_ERROR);
        $links['_visibility']['county'] = $visible;
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE social_links=VALUES(social_links)' : 'ON CONFLICT(user_id) DO UPDATE SET social_links=excluded.social_links';
        $this->query("INSERT INTO club_profile_details (user_id,share_with_attendees,interests,social_links) VALUES (?,0,'[]',?) ".$upsert,
            [$u['id'],json_encode($links,JSON_THROW_ON_ERROR)]);
    }

    public static function socialLinks(array $data, bool $fullLinks = false): array
    {
        $social = [];
        foreach (self::NETWORKS as $key=>[$label,$hosts]) {
            $url = is_string($data['social_'.$key] ?? null) ? trim($data['social_'.$key]) : '';
            if ($url === '') continue;
            if ($fullLinks && !str_contains($url, '://')) $url = 'https://'.$url;
            $parts = parse_url($url);
            if (strlen($url)>300 || filter_var($url, FILTER_VALIDATE_URL) === false || !$parts || ($parts['scheme'] ?? '')!=='https'
                || !in_array(strtolower($parts['host']), $hosts, true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
                || trim($parts['path'] ?? '', '/') === '') {
                throw new ClubError('Use a valid HTTPS profile link for '.$label.'.');
            }
            $social[$key] = 'https://'.strtolower($parts['host']).$parts['path'];
            if ($fullLinks && isset($parts['query'])) $social[$key] .= '?'.$parts['query'];
        }
        return $social;
    }

    public function save(array $u, string $bio, string $area, bool $tags, array $data): void
    {
        $this->owner($u);
        $this->club->rate('community-profile', $u['id'], 30, 3600);
        $interests = $data['profile_interests'] ?? [];
        if (!is_array($interests) || count($interests)>count(WebsiteRequests::INTERESTS)) throw new ClubError('Choose interests from the list.');
        foreach ($interests as $value) {
            if (!is_string($value) || !isset(WebsiteRequests::INTERESTS[$value])) throw new ClubError('Choose interests from the list.');
        }
        $social = self::socialLinks($data);
        $social['_visibility'] = [
            'review'=>isChecked($data,'share_with_review'),
            'connections'=>$u['status']==='active' && isChecked($data,'share_with_connections'),
        ];
        $shared = $u['status']==='active' && isChecked($data,'share_with_attendees');
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE share_with_attendees=VALUES(share_with_attendees),interests=VALUES(interests),social_links=VALUES(social_links)'
            : 'ON CONFLICT(user_id) DO UPDATE SET share_with_attendees=excluded.share_with_attendees,interests=excluded.interests,social_links=excluded.social_links';
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$u['id']]);
            $settings = $this->settings($u['id']);
            $social['_visibility']['county'] = isChecked($data,'profile_editor') ? isChecked($data,'show_county') : $settings['show_county'];
            // Editing the introduction must not change unrelated photo preferences.
            if (isChecked($data,'profile_editor')) {
                $shared=$settings['shared'];
                $tags=(bool)$this->club->community()->profile($u)['tag_opt_in'];
            }
            $this->club->community()->saveProfile($u,$bio,$area,$tags);
            $this->query('INSERT INTO club_profile_details (user_id,share_with_attendees,interests,social_links) VALUES (?,?,?,?) '.$upsert, [
                $u['id'],(int)$shared,json_encode(array_values(array_unique($interests)), JSON_THROW_ON_ERROR),json_encode($social, JSON_THROW_ON_ERROR),
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public static function slot(string $input): int
    {
        if (!preg_match('/\A[0-6]\z/D',$input)) throw new ClubError('Choose a valid photo slot.', 404);
        return (int)$input;
    }

    public function upload(array $u, int $slot, string $image): void
    {
        $this->owner($u);
        if (!isset(self::SLOTS[$slot])) throw new ClubError('Choose a valid photo slot.', 404);
        $this->club->rate('community-profile-image', $u['id'], 20, 3600);
        $jpeg = Community::normalizePhoto($image);
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE jpeg=VALUES(jpeg)' : 'ON CONFLICT(user_id,slot) DO UPDATE SET jpeg=excluded.jpeg';
        $s = $this->db->prepare('INSERT INTO club_profile_images (user_id,slot,jpeg) VALUES (?,?,?) '.$upsert);
        $s->bindValue(1, $u['id']); $s->bindValue(2, $slot, PDO::PARAM_INT); $s->bindValue(3, $jpeg, PDO::PARAM_LOB);
        $s->execute();
    }

    public function remove(array $u, int $slot): void
    {
        $this->owner($u);
        $this->query('DELETE FROM club_profile_images WHERE user_id=? AND slot=?', [$u['id'],$slot]);
    }

    public function photo(array $u, string $id, int $slot): string
    {
        if ($id === $u['id']) $this->owner($u);
        elseif ($u['role']==='admin') {
            if ($slot!==0 || !($this->forReview($u,$id)['avatar'] ?? false)) throw new ClubError('Photo not found.',404);
        }
        elseif ($slot!==0 || !$this->peer($u,$id)['avatar']) throw new ClubError('Photo not found.',404);
        $image = $this->query('SELECT jpeg FROM club_profile_images WHERE user_id=? AND slot=?',[$id,$slot])->fetchColumn();
        if (!is_string($image) || $image==='') throw new ClubError('Photo not found.',404);
        return $image;
    }
}
