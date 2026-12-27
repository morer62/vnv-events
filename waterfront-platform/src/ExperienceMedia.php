<?php declare(strict_types=1);

/** Listing media belongs to the proposal, not to the private attendee album. */
trait ExperienceMedia
{
    public const GALLERY_LIMIT = 10;

    private function authorizeExperienceMedia(array $user, string $id): void
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$id)) throw new ClubError('Experience not found.',404);
        if (in_array($user['role'] ?? '', ['admin','staff'],true)) {
            $this->workspaceEvent($user,$id);
            return;
        }
        if (($user['role'] ?? '')!=='member') throw new ClubError('Experience not available.',403);
        $active=$this->memberAccess()->active($user['id']);
        if (!$active && !$this->sponsors()->canDraft($user) && !$this->sponsors()->canReviewHosted($user)) {
            throw new ClubError('Experience not available.',403);
        }
        $event=$this->query('SELECT e.status,e.ends_at,h.user_id FROM club_experiences e
            LEFT JOIN club_experience_hosts h ON h.experience_id=e.id WHERE e.id=?',[$id])->fetch();
        if ($event && $event['status']==='published' && (int)$event['ends_at']>time() && $active) return;
        if ($event && $event['user_id']===$user['id']) {
            if ($event['status']==='draft' && $this->sponsors()->canDraft($user)) return;
            if ($this->sponsors()->canReviewHosted($user)) return;
            $this->requireExperienceHost($user);
            return;
        }
        throw new ClubError('Experience not available.',404);
    }

    private function listingMedia(string $id): array
    {
        $address=(string)$this->query('SELECT address FROM club_experience_addresses WHERE experience_id=?',[$id])->fetchColumn();
        $revisions=$this->query('SELECT slot,revision FROM club_experience_images WHERE experience_id=? ORDER BY slot',[$id])
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        return ['address'=>$address, 'slots'=>array_map('intval',array_keys($revisions)),
            'revision'=>hash('sha256',json_encode([$address,$revisions],JSON_THROW_ON_ERROR))];
    }

    public function experienceMedia(array $user, string $id): array
    {
        $this->authorizeExperienceMedia($user,$id);
        return $this->listingMedia($id);
    }

    public function publishedPreviewMedia(array $user,string $id): array
    {
        if (!$this->canPreviewListing($user,$id)) {
            throw new ClubError('Experience not available.',403);
        }
        return ['slots'=>$this->listingMedia($id)['slots'],'address'=>''];
    }

    private function canPreviewListing(array $user,string $id): bool
    {
        return $this->paidPreview($user) && in_array($id,array_column($this->experiences(false,$user['id'],showCover:true),'id'),true);
    }

    public function experiencePhoto(array $user,string $id,string $slot,bool $preview=false): string
    {
        if (!preg_match('/\A(?:[0-9]|10)\z/D',$slot)) throw new ClubError('Photo not found.',404);
        if (!$preview || !$this->canPreviewListing($user,$id)) $this->authorizeExperienceMedia($user,$id);
        $image=$this->query('SELECT jpeg FROM club_experience_images WHERE experience_id=? AND slot=?',[$id,(int)$slot])->fetchColumn();
        if (!is_string($image) || $image==='') throw new ClubError('Photo not found.',404);
        return $image;
    }

    private static function listingAddress(array $data): ?string
    {
        if (!array_key_exists('street_address',$data)) return null;
        $address=trim((string)$data['street_address']);
        if (!preg_match('/\A[^\p{C}]{0,240}\z/uD',$address)) {
            throw new ClubError('Use a single line of up to 240 characters for the venue address.');
        }
        return $address;
    }

    /** Validate and strip metadata before acquiring the event row lock. */
    private static function prepareListingPhotos(array $media): array
    {
        $gallery=$media['gallery'] ?? [];
        $remove=$media['remove'] ?? [];
        if (!is_array($gallery) || !is_array($remove) || count($gallery)>self::GALLERY_LIMIT || count($remove)>self::GALLERY_LIMIT+1) {
            throw new ClubError('Choose up to ten gallery photos and one cover.');
        }
        foreach ($remove as $slot) {
            if (!is_string($slot) || !preg_match('/\A(?:[0-9]|10)\z/D',$slot)) throw new ClubError('Invalid photo selection.');
        }
        $cover=$media['cover'] ?? null;
        return ['cover'=>$cover===null ? null : Community::normalizePhoto($cover),
            'gallery'=>array_map(Community::normalizePhoto(...),$gallery),'remove'=>array_map('intval',$remove)];
    }

    /** Invoked only inside the authorized create/edit transaction, with the experience row locked. */
    private function saveListingMedia(string $id,array $data,array $media,bool $published=false): bool
    {
        $address=self::listingAddress($data);
        $old=$this->listingMedia($id);
        if (isset($data['media_revision']) && !hash_equals($old['revision'],(string)$data['media_revision'])) {
            throw new ClubError('The venue or pictures changed. Reload the experience before saving.',409);
        }
        $moved=$address!==null && $old['address']!==$address;
        if ($moved && $published) {
            if (!in_array($data['confirm_logistics'] ?? null,['1',true],true)) {
                throw new ClubError('Confirm the venue change before saving.');
            }
            if ($this->query('SELECT 1 FROM club_reservations WHERE experience_id=? AND checked_in_at IS NOT NULL LIMIT 1',[$id])->fetchColumn()) {
                throw new ClubError('The venue cannot be changed after check-in begins.',409);
            }
        }
        if ($moved) {
            $this->query('DELETE FROM club_experience_addresses WHERE experience_id=?',[$id]);
            if ($address!=='') $this->query('INSERT INTO club_experience_addresses (experience_id,address) VALUES (?,?)',[$id,$address]);
        }
        $remove=$media['remove'];
        if ($media['cover']!==null) $remove[]=0;
        $occupied=array_diff($old['slots'],$remove);
        $free=array_diff(range(1,self::GALLERY_LIMIT),$occupied);
        if (count($media['gallery'])>count($free)) throw new ClubError('There are only ten gallery spaces. Remove a photo first.');
        foreach (array_intersect($old['slots'],$remove) as $slot) {
            $this->query('DELETE FROM club_experience_images WHERE experience_id=? AND slot=?',[$id,$slot]);
        }
        $images=[];
        if ($media['cover']!==null) $images[0]=$media['cover'];
        foreach ($media['gallery'] as $jpeg) $images[array_shift($free)]=$jpeg;
        foreach ($images as $slot=>$jpeg) {
            $query=$this->db->prepare('INSERT INTO club_experience_images (experience_id,slot,revision,jpeg) VALUES (?,?,?,?)');
            $query->bindValue(1,$id);
            $query->bindValue(2,$slot,PDO::PARAM_INT);
            $query->bindValue(3,self::issueId());
            $query->bindValue(4,$jpeg,PDO::PARAM_LOB);
            $query->execute();
        }
        return $moved;
    }
}
