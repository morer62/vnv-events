<?php
declare(strict_types=1);

trait ExperienceReports
{
    public const EXPERIENCE_RATINGS = ['great'=>'Wonderful', 'good'=>'Good', 'better'=>'Could be better'];
    public const REPORT_STATES = ['open'=>'Open', 'received'=>'Feedback', 'closed'=>'Closed'];

    public function openExperienceCaseCount(array $admin): int
    {
        $this->staffOnly($admin,true);
        return (int)$this->query("SELECT COUNT(*) FROM club_experience_reports WHERE status='open'")->fetchColumn();
    }

    /** Confirmed reservations include guests whose host did not record check-in. */
    public function reportableExperiences(array $member, string $experience = '', bool $recent = false): array
    {
        $this->requireClubAccess($member);
        $now = time();
        $args = [$member['id'], $member['id'], $now, $member['id']];
        $where = '';
        if ($experience !== '') {
            $where .= ' AND e.id=?';
            $args[] = $experience;
        }
        if ($recent) {
            $where .= " AND e.ends_at>=? AND feedback.id IS NULL AND incident.id IS NULL
                AND NOT EXISTS (SELECT 1 FROM club_editorial_marks mark WHERE mark.user_id=r.user_id
                    AND mark.item_key=".($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
                        ? "CONCAT('report-prompt:',e.id)" : "'report-prompt:' || e.id").')';
            $args[] = $now - 14 * 86400;
        }
        $limit = $recent ? 1 : 100;
        return $this->query("SELECT e.id,e.title,e.starts_at,h.organization,
                feedback.id AS feedback_id,incident.id AS incident_id
            FROM club_reservations r JOIN club_experiences e ON e.id=r.experience_id
            LEFT JOIN club_experience_hosts h ON h.experience_id=e.id
            LEFT JOIN club_experience_reports feedback ON feedback.experience_id=e.id AND feedback.member_id=? AND feedback.kind='feedback'
            LEFT JOIN club_experience_reports incident ON incident.experience_id=e.id AND incident.member_id=? AND incident.kind='incident'
            WHERE e.status='published' AND e.ends_at<=? AND r.user_id=? AND r.status='confirmed'
                AND (h.user_id IS NULL OR h.user_id<>r.user_id) $where
            ORDER BY e.ends_at DESC,e.id LIMIT $limit", $args)->fetchAll();
    }

    public function dismissExperiencePrompt(array $member, string $experience): void
    {
        if ($experience==='' || !$this->reportableExperiences($member,$experience)) {
            throw new ClubError('This experience is not available for reporting.',403);
        }
        $this->saveBookmark($member,'report-prompt:'.$experience,true);
    }

    public function submitExperienceReport(array $member, string $experience, string $response, string $message): void
    {
        $incident = $response === 'incident';
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$experience)) throw new ClubError('Experience not found.',404);
        if (!$incident && !isset(self::EXPERIENCE_RATINGS[$response])) {
            throw new ClubError('Choose how the experience went or report an incident.');
        }
        $message = trim($message);
        if ($incident && $message === '') throw new ClubError('Please tell us what happened.');
        if (!mb_check_encoding($message,'UTF-8') || mb_strlen($message)>2000 || str_contains($message,"\0")) {
            throw new ClubError('Use up to 2,000 characters for your message.');
        }
        $kind = $incident ? 'incident' : 'feedback';
        $this->transaction(function () use ($member,$experience,$kind,$incident,$response,$message): void {
            $this->lockEvent($experience);
            $event = $this->reportableExperiences($member,$experience)[0] ?? null;
            if (!$event) throw new ClubError('This experience is not available for reporting.',403);
            if ($event[$kind.'_id']) throw new ClubError('You already sent this report. See My reports.',409);
            $id = self::issueId();
            $this->query('INSERT INTO club_experience_reports (id,experience_id,member_id,kind,rating,message,status,created_at)
                VALUES (?,?,?,?,?,?,?,?)', [$id,$experience,$member['id'],$kind,$incident?null:$response,
                    $message,$incident?'open':'received',time()]);
            $this->audit($member['id'],'experience_report_submitted',$id);
        });
    }

    public function experienceReports(array $viewer, string $experience = '', string $state = '', int $page = 1): array
    {
        $admin = $viewer['role']==='admin';
        if ($admin) $this->staffOnly($viewer,true);
        else $this->requireClubAccess($viewer);
        $args = [];
        $where = [];
        if (!$admin) {
            $where[] = 'r.member_id=?';
            $args[] = $viewer['id'];
        }
        if ($experience!=='') {
            $where[] = 'r.experience_id=?';
            $args[] = $experience;
        }
        if ($admin && isset(self::REPORT_STATES[$state])) {
            $where[] = 'r.status=?';
            $args[] = $state;
        }
        $filter = $where ? ' WHERE '.implode(' AND ',$where) : '';
        $count = (int)$this->query('SELECT COUNT(*) FROM club_experience_reports r'.$filter,$args)->fetchColumn();
        $pages = max(1,(int)ceil($count/20));
        $page = max(1,min($pages,$page));
        $offset = ($page-1)*20;
        $identity = $admin ? ',m.name AS reporter,m.email AS contact,h.user_id AS host_id' : '';
        $reports = $this->query("SELECT r.id,r.experience_id,r.kind,r.rating,r.message,r.status,r.created_at,
                r.reviewed_at,e.title,e.starts_at,h.organization $identity
            FROM club_experience_reports r JOIN club_experiences e ON e.id=r.experience_id
            JOIN club_users m ON m.id=r.member_id LEFT JOIN club_experience_hosts h ON h.experience_id=e.id
            $filter ORDER BY CASE WHEN r.status='open' THEN 0 ELSE 1 END,r.created_at DESC,r.id LIMIT 20 OFFSET $offset", $args)->fetchAll();
        return ['items'=>$reports,'page'=>$page,'pages'=>$pages];
    }

    public function changeExperienceCase(array $admin, string $id, string $from, string $to): void
    {
        $this->staffOnly($admin,true);
        if (!(($from==='open' && $to==='closed') || (in_array($from,['closed','received'],true) && $to==='open'))) {
            throw new ClubError('Choose a valid case action.');
        }
        $this->transaction(function () use ($admin,$id,$from,$to): void {
            $changed = $this->query('UPDATE club_experience_reports SET status=?,reviewed_at=?,reviewed_by=?
                WHERE id=? AND status=?',[$to,time(),$admin['id'],$id,$from])->rowCount();
            if (!$changed) throw new ClubError('This case has changed. Refresh the reports to see its current status.',409);
            $this->audit($admin['id'],'experience_case_'.$to,$id);
        });
    }
}
