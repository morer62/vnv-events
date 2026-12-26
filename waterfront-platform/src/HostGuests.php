<?php declare(strict_types=1);

trait HostGuests
{
    /** A host can only invite members who signed up for one of their own experiences. */
    public function previousGuests(array $host,string $target=''): array
    {
        $this->requireExperienceHost($host);
        $owner=$host['id'];
        $active=MemberAccess::activeSql('u',time());
        $cutoff=$target!=='' ? (int)$this->rosterEvent($host,$target)['starts_at'] : time();
        return $this->query("SELECT e.id AS source_id,e.title,e.starts_at,u.id AS user_id,u.name,r.checked_in_at
            FROM club_experience_hosts h JOIN club_experiences e ON e.id=h.experience_id
            JOIN club_reservations r ON r.experience_id=e.id JOIN club_users u ON u.id=r.user_id
            WHERE h.user_id=? AND e.id<>? AND e.starts_at<? AND h.review_state='approved' AND e.status='published'
            AND r.status IN ('confirmed','requested') AND u.id<>? AND $active
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?))
            AND NOT EXISTS (SELECT 1 FROM club_host_guests g WHERE g.experience_id=? AND g.user_id=u.id AND g.invited_at IS NOT NULL)
            AND NOT EXISTS (SELECT 1 FROM club_reservations x WHERE x.experience_id=? AND x.user_id=u.id AND x.status<>'cancelled')
            ORDER BY e.starts_at DESC,u.name,u.id",[$owner,$target,$cutoff,$owner,$owner,$owner,$target,$target])->fetchAll();
    }

    public function inviteGuests(array $host,string $target,string $source,array $members): int
    {
        $this->requireExperienceHost($host);
        if (!$members || count($members)>50 || !is_string($source) || $source==='') throw new ClubError('Choose a previous experience and up to 50 guests.');
        foreach ($members as $id) {
            if (!is_string($id) || !preg_match('/\A[a-f0-9]{32}\z/D',$id)) throw new ClubError('Check the guest selection.');
        }
        $this->rate('host-invitations',$host['id'],20,3600);
        return $this->transaction(function () use ($host,$target,$source,$members): int {
            $event=$this->lockEvent($target);
            if (time()>=min((int)$event['deadline'],(int)$event['starts_at']) || !in_array($event['method'],['free','organizer'],true)) {
                throw new ClubError('Choose an upcoming experience that is open for registration.',409);
            }
            $eligible=[];
            foreach ($this->previousGuests($host,$target) as $guest) {
                if ($guest['source_id']===$source) $eligible[$guest['user_id']]=true;
            }
            $sent=0;
            foreach (array_unique($members) as $id) {
                if (!isset($eligible[$id])) continue;
                $this->query('INSERT INTO club_host_guests (experience_id,user_id,invited_at) VALUES (?,?,?)',[$target,$id,time()]);
                $this->notify($id,'host_invitation',$event['title']);
                $sent++;
            }
            if (!$sent) throw new ClubError('These guests have already been invited or are unavailable.',409);
            $this->audit($host['id'],'host_guests_invited',$target);
            return $sent;
        });
    }

    public function hostInvitations(array $member): array
    {
        if (!$this->memberAccess()->active($member['id'])) return [];
        $eligible=self::organizerEligibleSql(time());
        return $this->query("SELECT e.id,e.title,e.starts_at,h.organization FROM club_host_guests g
            JOIN club_experiences e ON e.id=g.experience_id JOIN club_experience_hosts h ON h.experience_id=e.id
            WHERE g.user_id=? AND g.invited_at IS NOT NULL AND e.status='published' AND e.deadline>? AND e.starts_at>?
            AND h.review_state='approved' AND $eligible
            AND NOT EXISTS (SELECT 1 FROM club_reservations r WHERE r.user_id=g.user_id AND r.experience_id=e.id AND r.status<>'cancelled')
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=g.user_id AND b.blocked_id=h.user_id) OR (b.actor_id=h.user_id AND b.blocked_id=g.user_id))
            ORDER BY e.starts_at,e.id",[$member['id'],time(),time()])->fetchAll();
    }

    private function recordExternalPayment(string $event,string $guest,?string $verifier): bool
    {
        $now=time();
        $sql=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'INSERT INTO club_host_guests (experience_id,user_id) VALUES (?,?) ON DUPLICATE KEY UPDATE user_id=user_id'
            : 'INSERT INTO club_host_guests (experience_id,user_id) VALUES (?,?) ON CONFLICT(experience_id,user_id) DO NOTHING';
        $this->query($sql,[$event,$guest]);
        if ($verifier===null) {
            return (bool)$this->query('UPDATE club_host_guests SET reported_at=? WHERE experience_id=? AND user_id=? AND reported_at IS NULL',[$now,$event,$guest])->rowCount();
        }
        return (bool)$this->query('UPDATE club_host_guests SET verified_at=?,verified_by=? WHERE experience_id=? AND user_id=? AND verified_at IS NULL',[$now,$verifier,$event,$guest])->rowCount();
    }
}
