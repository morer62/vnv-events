<?php
declare(strict_types=1);

final class Community
{
    public const RULES = 'waterfront-photos-2026-12-v1';
    public const REASONS = ['privacy'=>'Privacy or consent', 'harassment'=>'Harassment or hate', 'inappropriate'=>'Inappropriate content', 'other'=>'Other policy violation'];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function enabled(): bool
    {
        return setting('WATERFRONT_ENV') === 'local' || setting('WATERFRONT_COMMUNITY_ENABLED') === '1';
    }

    public static function connectionsEnabled(): bool
    {
        return setting('WATERFRONT_CONNECTIONS_ENABLED', '1') === '1';
    }

    private function statement(string $sql, array $args = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    private function member(array $u, bool $requiresPhotos = true): void
    {
        if ($requiresPhotos && !self::enabled()) throw new ClubError('Memories is not available.', 404);
        if (!$requiresPhotos && $this->club->paidPreview($u)) return;
        if ($u['status'] !== 'active' || $u['role'] !== 'member' || !$this->club->memberAccess()->active($u['id'])) {
            throw new ClubError('Approved club membership is required.', 403);
        }
    }

    private function admin(array $u): void
    {
        if (!self::enabled()) throw new ClubError('Memories is not available.', 404);
        $this->club->staffOnly($u, true);
    }

    public function profile(array $u): array
    {
        $this->profileOwner($u);
        $profile = $this->statement('SELECT bio,area,tag_opt_in FROM club_profiles WHERE user_id=?', [$u['id']])->fetch();
        if ($profile) return $profile;
        $city = $this->statement('SELECT city FROM club_website_requests WHERE email=? ORDER BY received_at DESC,id DESC LIMIT 1',
            [$u['email']])->fetchColumn();
        return ['bio'=>'', 'area'=>mb_substr((string)$city,0,80), 'tag_opt_in'=>0];
    }

    public function saveArea(array $u, string $area): void
    {
        $this->profileOwner($u);
        $area = trim($area);
        if (mb_strlen($area)>80 || preg_match('/\p{C}/u',$area)) throw new ClubError('Enter a location of up to 80 characters.');
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE area=VALUES(area)' : 'ON CONFLICT(user_id) DO UPDATE SET area=excluded.area';
        $this->statement("INSERT INTO club_profiles (user_id,bio,area,tag_opt_in) VALUES (?,'',?,0) ".$upsert, [$u['id'],$area]);
    }

    public function saveProfile(array $u, string $bio, string $area, bool $optIn): void
    {
        $this->profileOwner($u);
        if ($u['status'] !== 'active' || !self::enabled()) $optIn = false;
        $bio = trim($bio);
        $area = trim($area);
        if (mb_strlen($bio) > 400 || mb_strlen($area) > 80 || str_contains($bio, "\0") || str_contains($area, "\0"))
            throw new ClubError('Use a shorter bio or area.');
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE bio=VALUES(bio),area=VALUES(area),tag_opt_in=VALUES(tag_opt_in)'
            : 'ON CONFLICT(user_id) DO UPDATE SET bio=excluded.bio,area=excluded.area,tag_opt_in=excluded.tag_opt_in';
        $this->statement('INSERT INTO club_profiles (user_id,bio,area,tag_opt_in) VALUES (?,?,?,?) ' . $upsert, [$u['id'],$bio,$area,(int)$optIn]);
        if (!$optIn) $this->statement("UPDATE club_photo_tags SET state='declined' WHERE recipient_id=? AND state IN ('pending','accepted')",[$u['id']]);
    }

    public function saveTagPreference(array $u, bool $optIn): void
    {
        $this->member($u);
        $this->profileOwner($u);
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE tag_opt_in=VALUES(tag_opt_in)'
            : 'ON CONFLICT(user_id) DO UPDATE SET tag_opt_in=excluded.tag_opt_in';
        $this->statement("INSERT INTO club_profiles (user_id,bio,area,tag_opt_in) VALUES (?,'','',?) ".$upsert, [$u['id'],(int)$optIn]);
        if (!$optIn) $this->statement("UPDATE club_photo_tags SET state='declined' WHERE recipient_id=? AND state IN ('pending','accepted')",[$u['id']]);
    }

    private function profileOwner(array $u): void
    {
        if (($u['role'] ?? '') !== 'member' || empty($u['verified_at']) || !in_array($u['status'], ['pending','active'], true)) {
            throw new ClubError('A verified Level 5 account is required.', 403);
        }
    }

    public function blockedMembers(array $u): array
    {
        $this->member($u, false);
        return $this->statement('SELECT u.id,u.name FROM club_blocks b JOIN club_users u ON u.id=b.blocked_id
            WHERE b.actor_id=? ORDER BY u.name LIMIT 100',[$u['id']])->fetchAll();
    }

    public function unblock(array $u, string $other): void
    {
        $this->member($u, false);
        $this->statement('DELETE FROM club_blocks WHERE actor_id=? AND blocked_id=?',[$u['id'],$other]);
    }

    /** Accepting a request or explicitly sending one enables private connections for that account. */
    public function setConnectionVisibility(array $u, bool $enabled): void
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        $this->db->beginTransaction();
        try {
            $this->saveConnectionVisibility($u['id'],$enabled);
            if (!$enabled) $this->statement('DELETE FROM club_connections WHERE member_a=? OR member_b=?',[$u['id'],$u['id']]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function saveConnectionVisibility(string $id,bool $enabled): void
    {
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)'
            : 'ON CONFLICT(user_id) DO UPDATE SET enabled=excluded.enabled';
        $this->statement('INSERT INTO club_connection_visibility (user_id,enabled) VALUES (?,?) ' . $upsert, [$id,(int)$enabled]);
        $this->club->audit($id,$enabled?'connections_enabled':'connections_disabled',$id);
    }

    private function connectionVisible(string $id): bool
    {
        return (bool)$this->statement('SELECT enabled FROM club_connection_visibility WHERE user_id=?',[$id])->fetchColumn();
    }

    public static function connectionPair(string $first, string $second): array
    {
        return strcmp($first,$second) < 0 ? [$first,$second] : [$second,$first];
    }

    private static function sponsorSql(string $alias,int $now): string
    {
        return "EXISTS (SELECT 1 FROM club_sponsor_profiles sp WHERE sp.user_id=$alias.id AND sp.state='approved'
            AND (EXISTS (SELECT 1 FROM club_sponsor_terms st WHERE st.user_id=sp.user_id AND st.starts_at<=$now AND st.ends_at>$now)
                OR EXISTS (SELECT 1 FROM club_complimentary_terms ct WHERE ct.user_id=sp.user_id AND ct.program='sponsor'
                    AND ct.starts_at<=$now AND ct.ends_at>$now)))";
    }

    private function connectionEligible(string $first, string $second, bool $newTarget=false, bool $canEnable=false): bool
    {
        if ($first === $second || !preg_match('/\A[a-f0-9]{32}\z/', $second)) return false;
        if (MemberProfiles::enabled() && $this->previewConnection($first,$second,$newTarget,$canEnable)) return true;
        $activeA=MemberAccess::activeSql('a',time());
        $activeB=MemberAccess::activeSql('b',time());
        $sponsorB=MemberProfiles::enabled()?self::sponsorSql('b',time()):'0=1';
        $sponsorA=!$newTarget && MemberProfiles::enabled()?self::sponsorSql('a',time()):'0=1';
        $post=MemberProfiles::enabled() && self::enabled() ? $this->postAuthorSql('b') : '0=1';
        $link=MemberProfiles::enabled() ? 'EXISTS (SELECT 1 FROM club_profile_links l WHERE l.user_id=b.id)' : '0=1';
        $existing=$newTarget ? '0=1' : "EXISTS (SELECT 1 FROM club_connections c WHERE c.state IN ('accepted','pending')
            AND ((c.member_a=a.id AND c.member_b=b.id) OR (c.member_a=b.id AND c.member_b=a.id)))";
        // A listed profile can receive an invitation before its first opt-in. An explicit opt-out always wins.
        $recipient="(vb.enabled=1 OR (vb.enabled IS NULL AND ($sponsorB OR $link)))";
        $sender=$canEnable?"(va.enabled=1 OR $sponsorB OR $link)":'va.enabled=1';
        return (bool)$this->statement("SELECT 1 FROM club_users a JOIN club_users b ON b.id=?
            LEFT JOIN club_connection_visibility va ON va.user_id=a.id
            LEFT JOIN club_connection_visibility vb ON vb.user_id=b.id
            WHERE a.id=? AND $activeA AND $activeB
              AND $sender AND $recipient
              AND NOT EXISTS(SELECT 1 FROM club_blocks k WHERE (k.actor_id=a.id AND k.blocked_id=b.id)
                OR (k.actor_id=b.id AND k.blocked_id=a.id))
              AND ($sponsorA OR $sponsorB OR $post OR $link OR $existing OR EXISTS(SELECT 1 FROM club_reservations ra JOIN club_reservations rb
                ON rb.experience_id=ra.experience_id AND rb.user_id=b.id
                JOIN club_experiences e ON e.id=ra.experience_id
                WHERE ra.user_id=a.id AND ra.status='confirmed' AND rb.status='confirmed'
                  AND ra.checked_in_at IS NOT NULL AND rb.checked_in_at IS NOT NULL
                  AND e.status='published' AND e.ends_at<?))",[$second,$first,time()])->fetchColumn();
    }

    /** Paid web participants can connect with opted-in profiles or approved sponsors. */
    private function previewConnection(string $first,string $second,bool $newTarget,bool $canEnable): bool
    {
        $rows=$this->statement("SELECT u.id,u.role,u.status,u.verified_at,u.email,v.enabled FROM club_users u
            LEFT JOIN club_connection_visibility v ON v.user_id=u.id
            WHERE u.status='pending' AND u.id IN (?,?)",[$first,$second])->fetchAll();
        if (count($rows)!==2 || $this->blocked($first,$second)) return false;
        foreach ($rows as $member) {
            if (!$this->club->paidPreview($member)) return false;
        }
        $pair=array_column($rows,null,'id');
        $sponsors=$this->club->sponsors();
        if ((!$canEnable && !$pair[$first]['enabled']) || ($pair[$second]['enabled']!==null && !$pair[$second]['enabled'])) return false;
        $listed=$sponsors->canReviewHosted($pair[$second])
            || (bool)$this->statement('SELECT 1 FROM club_profile_links WHERE user_id=?',[$second])->fetchColumn();
        return $listed || ($pair[$second]['enabled'] && !$newTarget && (bool)$this->statement("SELECT 1 FROM club_connections WHERE member_a=? AND member_b=?",
                self::connectionPair($first,$second))->fetchColumn());
    }

    /** The same access rule protects discovery, profile media and every chat request. */
    public function peer(array $u, string $other, bool $accepted = false): array
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        [$a, $b] = self::connectionPair($u['id'], $other);
        $relation = $this->statement('SELECT requester_id,state FROM club_connections WHERE member_a=? AND member_b=?', [$a,$b])->fetch();
        $incoming=($relation['state'] ?? '')==='pending' && $relation['requester_id']===$other;
        if (!($incoming ? $this->connectionEligible($other,$u['id']) : $this->connectionEligible($u['id'],$other,!$relation,!$relation))) {
            throw new ClubError('Member not available.', 404);
        }
        if ($accepted && ($relation['state'] ?? '') !== 'accepted') throw new ClubError('Conversation not available.', 404);
        return [
            'id' => $other,
            'name' => (string)$this->statement('SELECT name FROM club_users WHERE id=?', [$other])->fetchColumn(),
            'relation' => !$relation ? 'available' : ($relation['state'] === 'accepted' ? 'accepted' : ($relation['requester_id'] === $u['id'] ? 'outgoing' : 'incoming')),
        ];
    }

    public function profileRelation(array $viewer,string $id): string
    {
        try {
            return $this->peer($viewer,$id)['relation'];
        } catch (ClubError $e) {
            if ($e->status!==404) throw $e;
            return 'private';
        }
    }

    public function connections(array $u, bool $includeDiscovery=true, bool $includeRequests=false): array
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        $result = ['enabled'=>$this->connectionVisible($u['id']), 'suggestions'=>[], 'incoming'=>[], 'outgoing'=>[], 'accepted'=>[], 'sponsors'=>[]];
        $rows = $this->statement("SELECT c.member_a,c.member_b,c.requester_id,c.state,u.id,u.name,
            EXISTS (SELECT 1 FROM club_direct_messages m WHERE m.member_a=c.member_a AND m.member_b=c.member_b) AS has_messages
            FROM club_connections c JOIN club_users u ON u.id=CASE WHEN c.member_a=? THEN c.member_b ELSE c.member_a END
            WHERE c.member_a=? OR c.member_b=? ORDER BY c.updated_at DESC,u.name,u.id",[$u['id'],$u['id'],$u['id']])->fetchAll();
        $existing = [];
        foreach ($rows as $row) {
            $existing[$row['id']] = true;
            if (!$includeDiscovery && !$includeRequests && $row['state']!=='accepted' && !$row['has_messages']) continue;
            $incoming=$row['state']==='pending' && $row['requester_id']===$row['id'];
            if (!($incoming ? $this->connectionEligible($row['id'],$u['id']) : $this->connectionEligible($u['id'],$row['id']))) continue;
            $key = $row['state'] === 'accepted' ? 'accepted' : ($row['requester_id'] === $u['id'] ? 'outgoing' : 'incoming');
            $result[$key][] = ['id'=>$row['id'],'name'=>$row['name'],'has_messages'=>(bool)$row['has_messages']];
        }
        if (!$includeDiscovery || !$result['enabled'] || $u['status']==='pending') {
            foreach (['accepted','incoming','outgoing'] as $group) {
                foreach ($result[$group] as &$person) $person['avatar']=$this->club->memberProfiles()->sharedAvatar($person['id']);
            }
            unset($person);
            return $result;
        }
        $candidates = $this->statement("SELECT DISTINCT u.id,u.name FROM club_reservations mine
            JOIN club_reservations other ON other.experience_id=mine.experience_id
            JOIN club_experiences e ON e.id=mine.experience_id
            JOIN club_users u ON u.id=other.user_id
            WHERE mine.user_id=? AND mine.status='confirmed' AND mine.checked_in_at IS NOT NULL
              AND other.status='confirmed' AND other.checked_in_at IS NOT NULL
              AND e.status='published' AND e.ends_at<? AND u.id<>?
            ORDER BY u.name LIMIT 100",[$u['id'],time(),$u['id']])->fetchAll();
        foreach ($candidates as $candidate) {
            if (count($result['suggestions'])>=30) break;
            if (isset($existing[$candidate['id']]) || !$this->connectionEligible($u['id'],$candidate['id'])) continue;
            $result['suggestions'][] = $candidate;
            $existing[$candidate['id']]=true;
        }
        $result['sponsors']=[];
        if (MemberProfiles::enabled()) {
            $sponsor=self::sponsorSql('u',time());
            $sources=$this->statement("SELECT u.id,u.name FROM club_users u JOIN club_connection_visibility v ON v.user_id=u.id
                WHERE v.enabled=1 AND u.id<>? AND $sponsor ORDER BY u.name,u.id LIMIT 100",[$u['id']])->fetchAll();
            foreach ($sources as $person) {
                if (isset($existing[$person['id']]) || !$this->connectionEligible($u['id'],$person['id'],true)) continue;
                $result['sponsors'][]=$person;
                if (count($result['sponsors'])>=30) break;
            }
            foreach (['accepted','incoming','outgoing','suggestions','sponsors'] as $group) {
                foreach ($result[$group] as &$person) $person['avatar']=$this->club->memberProfiles()->sharedAvatar($person['id']);
                unset($person);
            }
        }
        return $result;
    }

    public function requestConnection(array $u, string $other, bool $withQuestion=false, bool $enable=false): void
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        $this->club->rate('connection-request',$u['id'],12,3600);
        [$a,$b] = self::connectionPair($u['id'],$other);
        $ownTransaction=!$this->db->inTransaction();
        if ($ownTransaction) $this->db->beginTransaction();
        try {
            if ($enable && !$this->connectionVisible($u['id'])) $this->saveConnectionVisibility($u['id'],true);
            if (!$this->connectionEligible($u['id'],$other,true)) throw new ClubError('This member is not available for connections.',404);
            if (!$this->ignoreDuplicate("INSERT INTO club_connections (member_a,member_b,requester_id,state,created_at,updated_at)
                VALUES (?,?,?,'pending',?,?)",[$a,$b,$u['id'],time(),time()])) {
                throw new ClubError('A connection request already exists.',409);
            }
            $this->statement("INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,'connection_request',?,?)",
                [Club::issueId(),$other,$withQuestion?'A member asked about your experience. Open Messages to reply.':'A connection request is waiting in My Connections.',time()]);
            $this->club->audit($u['id'],'connection_requested',$other);
            if ($ownTransaction) $this->db->commit();
        } catch (Throwable $error) {
            if ($ownTransaction) $this->db->rollBack();
            throw $error;
        }
    }

    public function respondConnection(array $u, string $other, bool $accept): void
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        [$a,$b] = self::connectionPair($u['id'],$other);
        $this->db->beginTransaction();
        try {
            $request = $this->statement("SELECT requester_id FROM club_connections
                WHERE member_a=? AND member_b=? AND state='pending'",[$a,$b])->fetch();
            if (!$request || $request['requester_id'] !== $other) throw new ClubError('Connection request not found.',404);
            if ($accept && !$this->connectionEligible($other,$u['id'])) throw new ClubError('This connection is no longer available.',409);
            if ($accept) {
                if (!$this->connectionVisible($u['id'])) $this->saveConnectionVisibility($u['id'],true);
                $updated=$this->statement("UPDATE club_connections SET state='accepted',updated_at=? WHERE member_a=? AND member_b=? AND state='pending' AND requester_id=?",
                    [time(),$a,$b,$other])->rowCount();
                if (!$updated) throw new ClubError('This request has already been handled.',409);
                $this->statement("INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,'connection_accepted',?,?)",
                    [Club::issueId(),$other,'A member accepted your private connection request.',time()]);
            } else $this->statement("DELETE FROM club_connections WHERE member_a=? AND member_b=? AND state='pending' AND requester_id=?",[$a,$b,$other]);
            $this->club->audit($u['id'],$accept ? 'connection_accepted':'connection_declined',$other);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function removeConnection(array $u, string $other, bool $cancelOnly=false): void
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        [$a,$b] = self::connectionPair($u['id'],$other);
        $guard=$cancelOnly?" AND state='pending' AND requester_id=?":'';
        if (!$this->statement('DELETE FROM club_connections WHERE member_a=? AND member_b=?'.$guard,$cancelOnly?[$a,$b,$u['id']]:[$a,$b])->rowCount())
            throw new ClubError('Connection not found.',404);
        $this->club->audit($u['id'],'connection_removed',$other);
    }

    public function blockMember(array $u, string $other): void
    {
        if (!self::connectionsEnabled()) throw new ClubError('Private connections are not available.', 404);
        $this->member($u, false);
        if (!$this->connectionVisible($u['id']) || !$this->connectionEligible($u['id'],$other))
            throw new ClubError('This attendee is not available.',404);
        $this->club->rate('connection-block',$u['id'],20,3600);
        $this->db->beginTransaction();
        try {
            $this->ignoreDuplicate('INSERT INTO club_blocks (actor_id,blocked_id) VALUES (?,?)',[$u['id'],$other]);
            [$a,$b] = self::connectionPair($u['id'],$other);
            $this->statement('DELETE FROM club_connections WHERE member_a=? AND member_b=?',[$a,$b]);
            $this->statement("UPDATE club_photo_tags SET state='declined' WHERE
                (recipient_id=? AND photo_id IN (SELECT id FROM club_photos WHERE uploader_id=?))
                OR (recipient_id=? AND photo_id IN (SELECT id FROM club_photos WHERE uploader_id=?))",[$u['id'],$other,$other,$u['id']]);
            $this->club->audit($u['id'],'member_blocked',$other);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function setGallery(array $u, string $event, bool $enabled): void
    {
        $this->admin($u);
        $ends = $this->statement("SELECT ends_at FROM club_experiences WHERE id=? AND status='published'", [$event])->fetchColumn();
        if (!$ends || ($enabled && (int)$ends >= time())) throw new ClubError('Only completed experiences can open a gallery.', 409);
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)'
            : 'ON CONFLICT(experience_id) DO UPDATE SET enabled=excluded.enabled';
        $this->statement('INSERT INTO club_galleries (experience_id,enabled) VALUES (?,?) ' . $upsert, [$event,(int)$enabled]);
        $this->club->audit($u['id'], $enabled ? 'gallery_enabled':'gallery_disabled', $event);
    }

    private function hostsAlbum(string $id,string $event): bool
    {
        $sponsor=self::sponsorSql('u',time());
        $active=MemberAccess::activeSql('u',time());
        return (bool)$this->statement("SELECT 1 FROM club_experience_hosts h JOIN club_users u ON u.id=h.user_id
            JOIN club_experiences e ON e.id=h.experience_id LEFT JOIN club_galleries g ON g.experience_id=e.id
            WHERE u.id=? AND e.id=? AND h.review_state='approved' AND e.status='published' AND e.ends_at<?
            AND (g.enabled=1 OR g.enabled IS NULL) AND $active AND $sponsor",[$id,$event,time()])->fetchColumn();
    }

    public function galleries(array $u): array
    {
        $this->member($u);
        $albums=$this->statement("SELECT e.id,e.title,e.ends_at FROM club_reservations r
            JOIN club_experiences e ON e.id=r.experience_id JOIN club_galleries g ON g.experience_id=e.id
            WHERE r.user_id=? AND r.status='confirmed' AND r.checked_in_at IS NOT NULL
                AND g.enabled=1 AND e.status='published' AND e.ends_at<? ORDER BY e.ends_at DESC LIMIT 60", [$u['id'],time()])->fetchAll();
        if (!$this->club->sponsors()->active($u)) return $albums;
        $hosted=$this->statement("SELECT e.id,e.title,e.ends_at FROM club_experience_hosts h JOIN club_experiences e ON e.id=h.experience_id
            LEFT JOIN club_galleries g ON g.experience_id=e.id WHERE h.user_id=? AND h.review_state='approved'
            AND e.status='published' AND e.ends_at<? AND (g.enabled=1 OR g.enabled IS NULL)
            ORDER BY e.ends_at DESC LIMIT 60",[$u['id'],time()])->fetchAll();
        $all=array_column($albums,null,'id');
        foreach ($hosted as $event) $all[$event['id']]=$event+['hosted'=>true];
        usort($all,static fn($a,$b)=>(int)$b['ends_at']<=>(int)$a['ends_at']);
        return array_slice($all,0,60);
    }

    private function attended(string $id, string $event): bool
    {
        return (bool)$this->statement("SELECT 1 FROM club_reservations r
            JOIN club_experiences e ON e.id=r.experience_id JOIN club_galleries g ON g.experience_id=e.id
            JOIN club_users u ON u.id=r.user_id
            WHERE r.user_id=? AND r.experience_id=? AND r.status='confirmed' AND r.checked_in_at IS NOT NULL
                AND e.status='published' AND e.ends_at<? AND g.enabled=1 AND u.role='member' AND u.status='active'", [$id,$event,time()])->fetchColumn();
    }

    private function blocked(string $a, string $b): bool
    {
        return (bool)$this->statement('SELECT 1 FROM club_blocks WHERE (actor_id=? AND blocked_id=?) OR (actor_id=? AND blocked_id=?)',
            [$a,$b,$b,$a])->fetchColumn();
    }

    /** Only explicitly shared, approved posts from a current member or the event's active host. */
    private function postAuthorSql(string $author): string
    {
        $sponsor=self::sponsorSql($author,time());
        return "EXISTS (SELECT 1 FROM club_photo_posts cp JOIN club_photos pp ON pp.id=cp.photo_id
            JOIN club_galleries gg ON gg.experience_id=pp.experience_id AND gg.enabled=1
            JOIN club_experiences ee ON ee.id=pp.experience_id AND ee.status='published' AND ee.ends_at<".time()."
            WHERE pp.uploader_id=$author.id AND pp.state='approved' AND (
                EXISTS (SELECT 1 FROM club_reservations rr WHERE rr.experience_id=ee.id AND rr.user_id=$author.id
                    AND rr.status='confirmed' AND rr.checked_in_at IS NOT NULL)
                OR ($sponsor AND EXISTS (SELECT 1 FROM club_experience_hosts hh WHERE hh.experience_id=ee.id
                    AND hh.user_id=$author.id AND hh.review_state='approved'))))";
    }

    public function timeline(array $u,string $author='',string $photo=''): array
    {
        $this->member($u);
        return $this->approvedPosts($u,$author,$photo);
    }

    public function profilePreviewPosts(array $admin,string $owner): array
    {
        $this->admin($admin);
        if ($owner==='') return [];
        return $this->approvedPosts($admin,$owner,'');
    }

    private function approvedPosts(array $u,string $author,string $photo): array
    {
        if (!MemberProfiles::enabled()) return [];
        $active=MemberAccess::activeSql('a',time());
        $sponsor=self::sponsorSql('a',time());
        $params=[time(),$u['id'],$u['id']];
        $filters='';
        if ($author!=='') { $filters.=' AND a.id=?'; $params[]=$author; }
        if ($photo!=='') { $filters.=' AND p.id=?'; $params[]=$photo; }
        return $this->statement("SELECT p.id,p.created_at,p.uploader_id,cp.caption,e.title,e.id AS experience_id,
            CASE WHEN $sponsor THEN sp.organization ELSE a.name END AS author,
            CASE WHEN $sponsor THEN 1 ELSE 0 END AS sponsor
            FROM club_photo_posts cp JOIN club_photos p ON p.id=cp.photo_id
            JOIN club_users a ON a.id=p.uploader_id LEFT JOIN club_sponsor_profiles sp ON sp.user_id=a.id
            JOIN club_galleries g ON g.experience_id=p.experience_id AND g.enabled=1
            JOIN club_experiences e ON e.id=p.experience_id AND e.status='published' AND e.ends_at<?
            WHERE p.state='approved' AND $active
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=a.id) OR (b.actor_id=a.id AND b.blocked_id=?))
            AND (EXISTS (SELECT 1 FROM club_reservations r WHERE r.user_id=a.id AND r.experience_id=e.id AND r.status='confirmed' AND r.checked_in_at IS NOT NULL)
                OR ($sponsor AND EXISTS (SELECT 1 FROM club_experience_hosts h WHERE h.user_id=a.id AND h.experience_id=e.id AND h.review_state='approved')))
            $filters ORDER BY p.created_at DESC,p.id DESC LIMIT 60",$params)->fetchAll();
    }

    private function photo(array $u, string $id, bool $withImage = false): array
    {
        $staff = $u['role'] === 'admin';
        $staff ? $this->admin($u) : $this->member($u);
        $file = $this->statement('SELECT p.id,p.experience_id,p.uploader_id,p.state,u.status AS uploader_status'
            . ($withImage ? ',p.jpeg' : '') . ' FROM club_photos p JOIN club_users u ON u.id=p.uploader_id WHERE p.id=?', [$id])->fetch();
        if (!$file) throw new ClubError('Photo not found.',404);
        if (!$staff) {
            $own=$file['uploader_id']===$u['id'];
            $album=$this->attended($u['id'],$file['experience_id']) || ($own && $this->hostsAlbum($u['id'],$file['experience_id']));
            if (!$own && ($file['state']!=='approved' || !$this->club->memberAccess()->active($file['uploader_id'])
                || $this->blocked($u['id'],$file['uploader_id']))) throw new ClubError('Photo not found.',404);
            if (!$album && !$this->timeline($u,'',$id)) throw new ClubError('Photo not found.',404);
            $file['album_access']=$album;
        }
        return $file;
    }

    public function image(array $u, string $id): string
    {
        return $this->photo($u,$id,true)['jpeg'];
    }

    public function photoReplyTarget(array $u,string $id): array
    {
        $this->member($u);
        if (!$this->club->memberAccess()->active($u['id'])) throw new ClubError('Photo not found.',404);
        $photo=$this->photo($u,$id);
        if ($photo['uploader_id']===$u['id'] || $photo['state']!=='approved') throw new ClubError('Photo not available for private replies.',404);
        $this->peer($u,$photo['uploader_id'],true);
        return $photo;
    }

    public function photoReplyContext(array $u,string $id): array
    {
        $photo=$this->photo($u,$id);
        if ($photo['state']!=='approved' || !$this->club->memberAccess()->active($u['id'])) throw new ClubError('Photo not found.',404);
        return ['id'=>$photo['id'],'event'=>$photo['experience_id']] + ($photo['album_access'] ? [] : ['post'=>true]);
    }

    public function myEventPhotos(array $u): array
    {
        $this->member($u);
        if (!$this->club->memberAccess()->active($u['id'])) throw new ClubError('Active club membership is required.',403);
        return $this->statement("SELECT p.id,p.experience_id,p.state,e.title FROM club_photos p
            JOIN club_galleries g ON g.experience_id=p.experience_id AND g.enabled=1
            JOIN club_experiences e ON e.id=p.experience_id AND e.status='published'
            LEFT JOIN club_reservations r ON r.experience_id=e.id AND r.user_id=p.uploader_id
            LEFT JOIN club_experience_hosts h ON h.experience_id=e.id AND h.user_id=p.uploader_id
            WHERE p.uploader_id=? AND ((r.status='confirmed' AND r.checked_in_at IS NOT NULL) OR (h.review_state='approved' AND ?=1)) AND e.ends_at<?
            ORDER BY p.created_at DESC,p.id DESC LIMIT 60",[$u['id'],(int)$this->club->sponsors()->active($u),time()])->fetchAll();
    }

    public function gallery(array $u, string $event): array
    {
        $this->member($u);
        $host=$this->hostsAlbum($u['id'],$event);
        $attendee=$this->attended($u['id'],$event);
        if (!$host && !$attendee) throw new ClubError('Gallery not found.', 404);
        $visible=$attendee ? "p.state='approved'" : "p.state='approved' AND cp.photo_id IS NOT NULL";
        $query = "SELECT p.id,p.state,p.uploader_id,p.created_at,cp.photo_id AS post_id,cp.caption FROM club_photos p JOIN club_users author ON author.id=p.uploader_id
            LEFT JOIN club_photo_posts cp ON cp.photo_id=p.id
            WHERE p.experience_id=? AND (p.uploader_id=? OR ($visible AND author.status='active'
                AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=p.uploader_id) OR (b.actor_id=p.uploader_id AND b.blocked_id=?))))
            ORDER BY p.created_at DESC,p.id LIMIT 60";
        $photos = $this->statement($query, [$event,$u['id'],$u['id'],$u['id']])->fetchAll();
        $tags = $this->statement("SELECT t.photo_id,t.state FROM club_photo_tags t JOIN club_photos p ON p.id=t.photo_id
            JOIN club_users au ON au.id=p.uploader_id WHERE t.recipient_id=? AND p.experience_id=? AND p.state='approved' AND au.status='active'", [$u['id'],$event])->fetchAll();
        $myTags = array_column($tags,'state','photo_id');
        $connections=MemberProfiles::enabled() && self::connectionsEnabled()
            ? array_column($this->connections($u)['accepted'],null,'id') : [];
        foreach ($photos as &$p) {
            $own = $p['uploader_id'] === $u['id'];
            $p['own'] = $own;
            $p['my_tag'] = $myTags[$p['id']] ?? null;
            if (!$own && $p['state']==='approved' && isset($connections[$p['uploader_id']])) {
                $p['reply_to']=$p['uploader_id'];
            }
            $p['tags'] = $this->statement("SELECT u.name FROM club_photo_tags t JOIN club_users u ON u.id=t.recipient_id
                JOIN club_profiles c ON c.user_id=u.id AND c.tag_opt_in=1 WHERE t.photo_id=? AND t.state='accepted'
                AND u.status='active' AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE
                    (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?)
                    OR (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?)) ORDER BY u.name LIMIT 4",
                [$p['id'],$u['id'],$u['id'],$p['uploader_id'],$p['uploader_id']])->fetchAll(PDO::FETCH_COLUMN);
            unset($p['uploader_id']);
        }
        unset($p);
        $taggable = $attendee ? $this->statement("SELECT u.id,u.name FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            JOIN club_profiles c ON c.user_id=u.id AND c.tag_opt_in=1 WHERE r.experience_id=? AND r.checked_in_at IS NOT NULL
            AND r.status='confirmed' AND u.status='active' AND u.role='member' AND u.id<>?
            AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?))
            ORDER BY u.name LIMIT 100", [$event,$u['id'],$u['id'],$u['id']])->fetchAll() : [];
        return ['photos'=>$photos,'taggable'=>$taggable,'host'=>$host,'title'=>$this->statement('SELECT title FROM club_experiences WHERE id=?',[$event])->fetchColumn()];
    }

    /** Store a decoded/resized JPEG only, never the user's original file or metadata. */
    public static function normalizePhoto(string $bytes): string
    {
        if ($bytes === '' || strlen($bytes) > 6 * 1024 * 1024) throw new ClubError('Choose an image smaller than 6 MB.', 413);
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
            || $info[0] <= 0 || $info[1] <= 0 || $info[0]*$info[1] > 12500000) {
            throw new ClubError('Choose a JPEG, PNG or WebP image no larger than 12.5 megapixels.');
        }
        $source = @imagecreatefromstring($bytes);
        if (!$source) throw new ClubError('That image could not be opened.');
        $scale = min(1,1280/max($info[0],$info[1]));
        $w = max(1,(int)round($info[0]*$scale)); $h = max(1,(int)round($info[1]*$scale));
        $image = imagecreatetruecolor($w,$h);
        imagefill($image,0,0,imagecolorallocate($image,255,255,255));
        imagecopyresampled($image,$source,0,0,0,0,$w,$h,$info[0],$info[1]);
        ob_start();
        try {
            if (!imagejpeg($image,null,82)) throw new ClubError('The image could not be prepared.');
            $jpeg = ob_get_contents();
            if (!$jpeg || strlen($jpeg) > 1600000) throw new ClubError('The image could not be prepared.');
            return $jpeg;
        } finally { ob_end_clean(); }
    }

    public function upload(array $u, string $event, string $bytes, bool $consent, bool $share=false, string $caption=''): string
    {
        $this->member($u);
        $host=$this->hostsAlbum($u['id'],$event);
        if (!$host && !$this->attended($u['id'],$event)) throw new ClubError('Gallery not found.',404);
        if (!$consent) throw new ClubError('Please accept the photo guidelines and confirm consent.');
        if ($share && !MemberProfiles::enabled()) throw new ClubError('Club posts are unavailable.',403);
        $caption=trim($caption);
        if ($share && (!mb_check_encoding($caption,'UTF-8') || mb_strlen($caption)>500 || str_contains($caption,"\0"))) {
            throw new ClubError('Keep the caption to 500 characters.');
        }
        $this->club->rate('photo-upload', $u['id'], 10, 3600);
        $id = Club::issueId();
        $jpeg = self::normalizePhoto($bytes);
        $this->db->beginTransaction();
        try {
            if ($host) {
                $this->ignoreDuplicate('INSERT INTO club_galleries (experience_id,enabled) VALUES (?,1)',[$event]);
                if (!$this->hostsAlbum($u['id'],$event)) throw new ClubError('Gallery not found.',404);
            }
            $this->statement("INSERT INTO club_photos (id,experience_id,uploader_id,state,created_at,consent_version,jpeg)
                VALUES (?,?,?,'pending',?,?,?)", [$id,$event,$u['id'],time(),self::RULES,$jpeg]);
            if ($share) $this->statement('INSERT INTO club_photo_posts (photo_id,caption) VALUES (?,?)',[$id,$caption]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $id;
    }

    private function ignoreDuplicate(string $sql, array $args): bool
    {
        try { $this->statement($sql,$args); return true; }
        catch (PDOException $e) {
            $dup = in_array($e->errorInfo[1] ?? null,[1062,1555,2067],true)
                || (($e->errorInfo[1] ?? 0) === 19 && str_contains($e->getMessage(),'UNIQUE constraint failed'));
            if (!$dup) throw $e;
            return false;
        }
    }

    public function tag(array $u, string $id, string $other): void
    {
        $this->member($u);
        $p = $this->photo($u,$id);
        if ($p['uploader_id'] !== $u['id'] || $p['state'] !== 'approved' || $other === $u['id'] || !$this->attended($u['id'],$p['experience_id'])
            || $this->blocked($u['id'],$other) || !$this->attended($other,$p['experience_id'])
            || !(int)$this->statement('SELECT tag_opt_in FROM club_profiles WHERE user_id=?',[$other])->fetchColumn()) {
            throw new ClubError('This tag is not available.',403);
        }
        $this->club->rate('photo-tag', $u['id'], 20, 3600);
        $this->db->beginTransaction();
        try {
            $this->statement('UPDATE club_photos SET state=state WHERE id=?',[$id]);
            $count = (int)$this->statement("SELECT COUNT(*) FROM club_photo_tags WHERE photo_id=? AND state IN ('pending','accepted')",[$id])->fetchColumn();
            if ($count >= 4) throw new ClubError('A photo can have up to four active tags.',409);
            if ($this->ignoreDuplicate("INSERT INTO club_photo_tags (photo_id,recipient_id,state) VALUES (?,?,'pending')",[$id,$other])) {
                $this->statement("INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,'photo_tag',?,?)",
                    [Club::issueId(),$other,'A photo tag is awaiting your approval in Memories.',time()]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function tagResponse(array $u, string $id, bool $accept): void
    {
        $this->member($u);
        $p = $this->photo($u,$id);
        if ($p['state'] !== 'approved' || ($accept && !(int)$this->profile($u)['tag_opt_in'])) {
            throw new ClubError('The tag is not available.',404);
        }
        $states = $accept ? "('pending')" : "('pending','accepted')";
        if (!$this->statement("UPDATE club_photo_tags SET state=? WHERE photo_id=? AND recipient_id=? AND state IN $states",
            [$accept?'accepted':'declined',$id,$u['id']])->rowCount()) throw new ClubError('The tag is no longer available.',404);
    }

    public function report(array $u, string $id, string $reason, bool $memberReport): void
    {
        $this->member($u);
        $p = $this->photo($u,$id);
        if ($p['uploader_id'] === $u['id'] || !isset(self::REASONS[$reason])) throw new ClubError('Select a valid reason.');
        $this->club->rate('photo-report', $u['id'], 12, 3600);
        $table = $memberReport ? 'club_member_reports' : 'club_photo_reports';
        $this->ignoreDuplicate("INSERT INTO $table (photo_id,reporter_id,reason,created_at) VALUES (?,?,?,?)",[$id,$u['id'],$reason,time()]);
    }

    public function blockUploader(array $u, string $id): void
    {
        $this->member($u);
        $p = $this->photo($u,$id);
        $other = $p['uploader_id'];
        if ($other === $u['id']) throw new ClubError('You cannot block yourself.');
        $this->club->rate('photo-block', $u['id'], 20, 3600);
        $this->ignoreDuplicate('INSERT INTO club_blocks (actor_id,blocked_id) VALUES (?,?)',[$u['id'],$other]);
        [$a,$b] = self::connectionPair($u['id'],$other);
        $this->statement('DELETE FROM club_connections WHERE member_a=? AND member_b=?',[$a,$b]);
        $this->statement("UPDATE club_photo_tags SET state='declined' WHERE
            (recipient_id=? AND photo_id IN (SELECT id FROM club_photos WHERE uploader_id=?))
            OR (recipient_id=? AND photo_id IN (SELECT id FROM club_photos WHERE uploader_id=?))",[$u['id'],$other,$other,$u['id']]);
    }

    public function removeOwn(array $u, string $id): void
    {
        $this->member($u);
        if (!$this->statement('DELETE FROM club_photos WHERE id=? AND uploader_id=?',[$id,$u['id']])->rowCount()) {
            throw new ClubError('Photo not found.',404);
        }
    }

    public function pending(array $u): array
    {
        $this->admin($u);
        $queue = $this->statement("SELECT p.id,p.state,e.title AS event_title,u.name AS uploader,cp.caption,cp.photo_id AS post_id,
            (SELECT COUNT(*) FROM club_photo_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL) AS photo_reports,
            (SELECT COUNT(*) FROM club_member_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL) AS member_reports
            FROM club_photos p JOIN club_experiences e ON e.id=p.experience_id JOIN club_users u ON u.id=p.uploader_id
            LEFT JOIN club_photo_posts cp ON cp.photo_id=p.id
            WHERE p.state='pending' OR EXISTS(SELECT 1 FROM club_photo_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL)
                OR EXISTS(SELECT 1 FROM club_member_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL)
            ORDER BY p.created_at,p.id LIMIT 60")->fetchAll();
        foreach ($queue as &$item) {
            $item['reasons'] = [];
            foreach (['club_photo_reports'=>'Photo report','club_member_reports'=>'Member report'] as $table=>$label) {
                $reasons = $this->statement("SELECT DISTINCT reason FROM $table WHERE photo_id=? AND resolved_at IS NULL",[$item['id']])->fetchAll(PDO::FETCH_COLUMN);
                foreach ($reasons as $reason) $item['reasons'][] = $label . ': ' . (self::REASONS[$reason] ?? 'Other');
            }
        }
        return $queue;
    }

    public function moderate(array $u, string $id, string $decision): void
    {
        $this->admin($u);
        $p = $this->photo($u,$id);
        $host=$decision==='approve' && $this->hostsAlbum($p['uploader_id'],$p['experience_id']);
        if (!in_array($decision,['approve','hide','resolve'],true)
            || ($decision === 'approve' && ($p['state'] !== 'pending' || (!$host && !$this->attended($p['uploader_id'],$p['experience_id']))))) {
            throw new ClubError('This moderation action is not available.',409);
        }
        $this->db->beginTransaction();
        try {
            if ($decision !== 'resolve') {
                $result = $this->statement('UPDATE club_photos SET state=? WHERE id=? AND state=?',[$decision === 'approve'?'approved':'hidden',$id,$p['state']]);
                if (!$result->rowCount()) throw new ClubError('Photo status changed. Refresh the queue.',409);
                if ($host) $this->notifyHostPhoto($p['experience_id'],$p['uploader_id']);
            }
            foreach (['club_photo_reports','club_member_reports'] as $table) $this->statement("UPDATE $table SET resolved_at=? WHERE photo_id=? AND resolved_at IS NULL",[time(),$id]);
            $this->club->audit($u['id'],'photo_' . $decision,$id);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function notifyHostPhoto(string $event,string $host): void
    {
        $active=MemberAccess::activeSql('u',time());
        $guests=$this->statement("SELECT u.id,e.title FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            JOIN club_experiences e ON e.id=r.experience_id WHERE r.experience_id=? AND r.status='confirmed'
            AND r.checked_in_at IS NOT NULL AND u.id<>? AND $active
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))",
            [$event,$host,$host,$host])->fetchAll();
        foreach ($guests as $guest) {
            $this->statement("INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,'host_photo',?,?)",
                [Club::issueId(),$guest['id'],$guest['title'],time()]);
        }
    }
}
