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

    private function statement(string $sql, array $args = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    private function member(array $u): void
    {
        if (!self::enabled()) throw new ClubError('Memories is not available.', 404);
        if ($u['status'] !== 'active' || $u['role'] !== 'member') throw new ClubError('Approved club membership is required.', 403);
    }

    private function admin(array $u): void
    {
        if (!self::enabled()) throw new ClubError('Memories is not available.', 404);
        $this->club->staffOnly($u, true);
    }

    public function profile(array $u): array
    {
        $this->member($u);
        $profile = $this->statement('SELECT bio,area,tag_opt_in FROM club_profiles WHERE user_id=?', [$u['id']])->fetch();
        return $profile ?: ['bio'=>'', 'area'=>'', 'tag_opt_in'=>0];
    }

    public function saveProfile(array $u, string $bio, string $area, bool $optIn): void
    {
        $this->member($u);
        $bio = trim($bio);
        $area = trim($area);
        if (strlen($bio) > 400 || strlen($area) > 80) throw new ClubError('Use a shorter bio or area.');
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE bio=VALUES(bio),area=VALUES(area),tag_opt_in=VALUES(tag_opt_in)'
            : 'ON CONFLICT(user_id) DO UPDATE SET bio=excluded.bio,area=excluded.area,tag_opt_in=excluded.tag_opt_in';
        $this->statement('INSERT INTO club_profiles (user_id,bio,area,tag_opt_in) VALUES (?,?,?,?) ' . $upsert, [$u['id'],$bio,$area,(int)$optIn]);
        if (!$optIn) $this->statement("UPDATE club_photo_tags SET state='declined' WHERE recipient_id=? AND state IN ('pending','accepted')",[$u['id']]);
    }

    public function blockedMembers(array $u): array
    {
        $this->member($u);
        return $this->statement('SELECT u.id,u.name FROM club_blocks b JOIN club_users u ON u.id=b.blocked_id
            WHERE b.actor_id=? ORDER BY u.name LIMIT 100',[$u['id']])->fetchAll();
    }

    public function unblock(array $u, string $other): void
    {
        $this->member($u);
        $this->statement('DELETE FROM club_blocks WHERE actor_id=? AND blocked_id=?',[$u['id'],$other]);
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

    public function galleries(array $u): array
    {
        $this->member($u);
        return $this->statement("SELECT e.id,e.title,e.ends_at FROM club_reservations r
            JOIN club_experiences e ON e.id=r.experience_id JOIN club_galleries g ON g.experience_id=e.id
            WHERE r.user_id=? AND r.status='confirmed' AND r.checked_in_at IS NOT NULL
                AND g.enabled=1 AND e.status='published' AND e.ends_at<? ORDER BY e.ends_at DESC LIMIT 60", [$u['id'],time()])->fetchAll();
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

    private function photo(array $u, string $id, bool $withImage = false): array
    {
        $staff = $u['role'] === 'admin';
        $staff ? $this->admin($u) : $this->member($u);
        $file = $this->statement('SELECT p.id,p.experience_id,p.uploader_id,p.state,u.status AS uploader_status'
            . ($withImage ? ',p.jpeg' : '') . ' FROM club_photos p JOIN club_users u ON u.id=p.uploader_id WHERE p.id=?', [$id])->fetch();
        if (!$file || (!$staff && (!$this->attended($u['id'],$file['experience_id'])
            || ($file['uploader_id'] !== $u['id'] && ($file['state'] !== 'approved' || $file['uploader_status'] !== 'active'
                || $this->blocked($u['id'],$file['uploader_id'])))))) throw new ClubError('Photo not found.', 404);
        return $file;
    }

    public function image(array $u, string $id): string
    {
        return $this->photo($u,$id,true)['jpeg'];
    }

    public function gallery(array $u, string $event): array
    {
        $this->member($u);
        if (!$this->attended($u['id'],$event)) throw new ClubError('Gallery not found.', 404);
        $query = "SELECT p.id,p.state,p.uploader_id,p.created_at FROM club_photos p JOIN club_users author ON author.id=p.uploader_id
            WHERE p.experience_id=? AND (p.uploader_id=? OR (p.state='approved' AND author.status='active'
                AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=p.uploader_id) OR (b.actor_id=p.uploader_id AND b.blocked_id=?))))
            ORDER BY p.created_at DESC,p.id LIMIT 60";
        $photos = $this->statement($query, [$event,$u['id'],$u['id'],$u['id']])->fetchAll();
        $tags = $this->statement("SELECT t.photo_id,t.state FROM club_photo_tags t JOIN club_photos p ON p.id=t.photo_id
            JOIN club_users au ON au.id=p.uploader_id WHERE t.recipient_id=? AND p.experience_id=? AND p.state='approved' AND au.status='active'", [$u['id'],$event])->fetchAll();
        $myTags = array_column($tags,'state','photo_id');
        foreach ($photos as &$p) {
            $own = $p['uploader_id'] === $u['id'];
            $p['own'] = $own;
            $p['my_tag'] = $myTags[$p['id']] ?? null;
            $p['tags'] = $this->statement("SELECT u.name FROM club_photo_tags t JOIN club_users u ON u.id=t.recipient_id
                JOIN club_profiles c ON c.user_id=u.id AND c.tag_opt_in=1 WHERE t.photo_id=? AND t.state='accepted'
                AND u.status='active' AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE
                    (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?)
                    OR (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?)) ORDER BY u.name LIMIT 4",
                [$p['id'],$u['id'],$u['id'],$p['uploader_id'],$p['uploader_id']])->fetchAll(PDO::FETCH_COLUMN);
            unset($p['uploader_id']);
        }
        unset($p);
        $taggable = $this->statement("SELECT u.id,u.name FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            JOIN club_profiles c ON c.user_id=u.id AND c.tag_opt_in=1 WHERE r.experience_id=? AND r.checked_in_at IS NOT NULL
            AND r.status='confirmed' AND u.status='active' AND u.role='member' AND u.id<>?
            AND NOT EXISTS(SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?))
            ORDER BY u.name LIMIT 100", [$event,$u['id'],$u['id'],$u['id']])->fetchAll();
        return ['photos'=>$photos,'taggable'=>$taggable];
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

    public function upload(array $u, string $event, string $bytes, bool $consent): string
    {
        $this->member($u);
        if (!$this->attended($u['id'],$event)) throw new ClubError('Gallery not found.',404);
        if (!$consent) throw new ClubError('Please accept the photo guidelines and confirm consent.');
        $this->club->rate('photo-upload', $u['id'], 10, 3600);
        $id = Club::issueId();
        $jpeg = self::normalizePhoto($bytes);
        $this->statement("INSERT INTO club_photos (id,experience_id,uploader_id,state,created_at,consent_version,jpeg)
            VALUES (?,?,?,'pending',?,?,?)", [$id,$event,$u['id'],time(),self::RULES,$jpeg]);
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
        if ($p['uploader_id'] !== $u['id'] || $p['state'] !== 'approved' || $other === $u['id']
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
        $queue = $this->statement("SELECT p.id,p.state,e.title AS event_title,u.name AS uploader,
            (SELECT COUNT(*) FROM club_photo_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL) AS photo_reports,
            (SELECT COUNT(*) FROM club_member_reports r WHERE r.photo_id=p.id AND r.resolved_at IS NULL) AS member_reports
            FROM club_photos p JOIN club_experiences e ON e.id=p.experience_id JOIN club_users u ON u.id=p.uploader_id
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
        if (!in_array($decision,['approve','hide','resolve'],true)
            || ($decision === 'approve' && ($p['state'] !== 'pending' || !$this->attended($p['uploader_id'],$p['experience_id'])))) {
            throw new ClubError('This moderation action is not available.',409);
        }
        $this->db->beginTransaction();
        try {
            if ($decision !== 'resolve') {
                $result = $this->statement('UPDATE club_photos SET state=? WHERE id=? AND state=?',[$decision === 'approve'?'approved':'hidden',$id,$p['state']]);
                if (!$result->rowCount()) throw new ClubError('Photo status changed. Refresh the queue.',409);
            }
            foreach (['club_photo_reports','club_member_reports'] as $table) $this->statement("UPDATE $table SET resolved_at=? WHERE photo_id=? AND resolved_at IS NULL",[time(),$id]);
            $this->club->audit($u['id'],'photo_' . $decision,$id);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
