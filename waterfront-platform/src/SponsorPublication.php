<?php declare(strict_types=1);

trait SponsorPublication
{
    /** Published listings can be viewed before an approved sponsor's paid access starts. */
    public static function visibleSql(string $alias,int $now,string $event=''): string
    {
        $active=MemberAccess::activeSql($alias,$now);
        $first=$event!=='' ? " AND pub.first_experience_id=$event" : '';
        return "(($active AND (
            EXISTS (SELECT 1 FROM club_sponsor_terms st WHERE st.user_id=$alias.id AND st.starts_at<=$now AND st.ends_at>$now)
            OR EXISTS (SELECT 1 FROM club_complimentary_terms ct WHERE ct.user_id=$alias.id AND ct.program='sponsor'
                AND ct.starts_at<=$now AND ct.ends_at>$now)))
            OR ($alias.role='member' AND $alias.status='pending' AND $alias.verified_at IS NOT NULL AND
                EXISTS (SELECT 1 FROM club_sponsor_publications pub JOIN club_membership_requests req ON req.id=pub.request_id
                    WHERE pub.user_id=$alias.id AND req.user_id=$alias.id AND req.state IN ('requested','offer_pending') $first)))";
    }

    private function visibleTo(array $viewer,string $id): bool
    {
        $visible=self::visibleSql('u',time());
        return (bool)$this->query("SELECT 1 FROM club_users u JOIN club_sponsor_profiles sp ON sp.user_id=u.id
            WHERE u.id=? AND sp.state='approved' AND $visible
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))",
            [$id,$viewer['id'],$viewer['id']])->fetchColumn();
    }

    public function publication(string $owner): bool
    {
        return (bool)$this->query('SELECT 1 FROM club_sponsor_publications WHERE user_id=?',[$owner])->fetchColumn();
    }

    public function listedForClub(array $admin,string $owner): bool
    {
        $this->club->staffOnly($admin,true);
        return $this->visibleTo($admin,$owner);
    }

    public function approvePublication(array $admin,string $request,bool $verified,bool $authorize=false): void
    {
        $this->club->staffOnly($admin,true);
        $ownTransaction=!$this->db->inTransaction();
        if ($ownTransaction) $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_users SET status=status WHERE id=(SELECT user_id FROM club_membership_requests WHERE id=?)',[$request]);
            $this->query('UPDATE club_membership_requests SET state=state WHERE id=?',[$request]);
            $row=$this->query("SELECT u.id,p.state,m.vendor_price,d.first_experience_id,d.categories
                FROM club_membership_requests r JOIN club_users u ON u.id=r.user_id
                JOIN club_membership_paths m ON m.user_id=u.id AND m.program='sponsor'
                JOIN club_sponsor_profiles p ON p.user_id=u.id LEFT JOIN club_sponsor_details d ON d.user_id=u.id
                WHERE r.id=? AND r.kind='initial' AND r.state IN ('requested','offer_pending')
                AND u.role='member' AND u.status='pending' AND u.verified_at IS NOT NULL AND p.state IN ('pending','approved')",[$request])->fetch();
            if (!$row || $this->publication($row['id'])) throw new ClubError('This sponsor is unavailable or already published.',409);
            $owner=$row['id'];
            $first=$row['first_experience_id'];
            if ($row['categories']==='[]') {
                throw new ClubError('Review the organization before publishing.',409);
            }
            if ($first && !$verified) throw new ClubError('Review the first experience and preferred pricing before publishing.');
            if ($first && !$this->club->workspaceEvent($admin,$first)['checkout_url'] && MembershipBilling::displayVendorPrice($row['vendor_price'] ?? '')!=='$0.00') {
                throw new ClubError('A paid experience needs an external booking link before publication.',409);
            }
            if ($row['state']==='pending') {
                $this->query("UPDATE club_sponsor_profiles SET state='approved',reviewed_at=?,reviewed_by=? WHERE user_id=?", [time(),$admin['id'],$owner]);
            }
            $this->query('INSERT INTO club_sponsor_publications (user_id,request_id,first_experience_id,approved_by,approved_at) VALUES (?,?,?,?,?)',
                [$owner,$request,$first,$admin['id'],time()]);
            if ($first) $this->club->publishReviewedFirst($admin,$owner,$first);
            if ($authorize) $this->club->billing()->approve($admin,$request,$verified);
            $this->club->audit($admin['id'],'sponsor_publication_approved',$owner);
            if ($ownTransaction) $this->db->commit();
        } catch (Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Older clients can request a connection but cannot establish one unilaterally. */
    public function follow(array $viewer,string $id,bool $enabled): void
    {
        if (!$this->visibleTo($viewer,$id)) throw new ClubError('Sponsor unavailable.',404);
        $community=$this->club->community();
        $relation=$community->peer($viewer,$id)['relation'];
        if ($enabled && $relation==='available') {
            $community->requestConnection($viewer,$id,false,true);
        } elseif (!$enabled && $relation==='outgoing') {
            $community->removeConnection($viewer,$id,true);
        } elseif (!$enabled || $relation!=='outgoing') {
            throw new ClubError('Manage this relationship in My Connections.',409);
        }
    }

    public function notifyConnections(string $id,string $title): void
    {
        if (!Community::connectionsEnabled() || !MemberProfiles::enabled()) return;
        $host=$this->query('SELECT id,role,status,verified_at,email FROM club_users WHERE id=?',[$id])->fetch();
        if (!$host || !$this->club->memberAccess()->active($id)) return;
        foreach ($this->club->community()->connections($host,false)['accepted'] as $person) {
            $member=$person['id'];
            $this->query("INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,'sponsor_event',?,?)",
                [Club::issueId(),$member,$title,time()]);
        }
    }
}
