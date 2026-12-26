<?php
declare(strict_types=1);

/** First, non-financial stage of the membership workflow. No method grants access. */
final class MembershipRequests
{
    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function enabled(): bool
    {
        return setting('WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED', '0') === '1';
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private function requireEnabled(): void
    {
        if (!self::enabled()) throw new ClubError('Membership requests are not open yet.', 404);
    }

    private function operator(array $user): void
    {
        $this->club->staffOnly($user);
    }

    /** A member may ask for renewal, but not obtain an extension or payment link. */
    public function requestRenewal(array $user): string
    {
        if (($user['role'] ?? '') !== 'member' || !in_array($user['status'] ?? '', ['active','expired'], true) || empty($user['verified_at'])) {
            throw new ClubError('A verified membership is required to request renewal.', 403);
        }
        $this->club->rate('renewal-user', $user['id'], 5, 86400);
        $this->db->beginTransaction();
        try {
            // Serialize requests for the same member on both MySQL and SQLite.
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$user['id']]);
            if ($this->club->subscriptions()->running($user['id'])) throw new ClubError('This membership already has automatic renewal.',409);
            if ($this->query("SELECT status FROM club_users WHERE id=? AND role='member'", [$user['id']])->fetchColumn() !== 'active') {
                throw new ClubError('Membership access is required.', 403);
            }
            $existing = $this->query("SELECT id FROM club_membership_requests WHERE user_id=? AND kind='renewal' AND state IN ('requested','offer_pending') ORDER BY created_at DESC LIMIT 1", [$user['id']])->fetchColumn();
            if ($existing) {
                $this->db->commit();
                return (string)$existing;
            }
            $id = Club::issueId();
            $this->query("INSERT INTO club_membership_requests (id,user_id,kind,state,created_at) VALUES (?,?,'renewal','requested',?)", [$id,$user['id'],time()]);
            $this->club->audit($user['id'], 'membership_renewal_requested', $id);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** Review creates an offer queue entry, never an active membership. */
    public function review(array $operator, string $memberId, string $kind, string $decision): void
    {
        $this->operator($operator);
        if (!in_array($kind, ['initial','renewal'], true) || !in_array($decision, ['offer_pending','declined'], true)) {
            throw new ClubError('Choose a valid membership decision.');
        }
        if ($decision === 'offer_pending') $this->requireEnabled();
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$memberId]);
            $member = $this->query("SELECT role,status,verified_at FROM club_users WHERE id=?", [$memberId])->fetch();
            if (!$member || $member['role'] !== 'member' || !$member['verified_at'] || ($kind === 'initial' ? $member['status'] !== 'pending' : $member['status'] !== 'active')) {
                throw new ClubError('No eligible member was found.', 409);
            }
            $request = $this->query('SELECT id,state FROM club_membership_requests WHERE user_id=? AND kind=? ORDER BY created_at DESC LIMIT 1', [$memberId,$kind])->fetch();
            if ($kind === 'renewal' && (!$request || $request['state'] !== 'requested')) {
                throw new ClubError('This member has no pending renewal request.', 409);
            }
            if ($kind === 'initial' && !$request) {
                $request = ['id'=>Club::issueId(), 'state'=>'requested'];
                $this->query('INSERT INTO club_membership_requests (id,user_id,kind,state,created_at) VALUES (?,?,?,?,?)', [$request['id'],$memberId,$kind,'requested',time()]);
            }
            if ($request['state'] !== 'requested') throw new ClubError('This request was already reviewed.', 409);
            $this->query('UPDATE club_membership_requests SET state=?,decided_at=?,decided_by=? WHERE id=? AND state=?', [$decision,time(),$operator['id'],$request['id'],'requested']);
            $this->club->audit($operator['id'], 'membership_' . $decision, $memberId);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function queue(array $operator): array
    {
        $this->operator($operator);
        return [
            'applicants'=>$this->query("SELECT u.id,u.name,u.email,u.created_at,COALESCE(r.county,'') AS county,
                (SELECT m.id FROM club_membership_requests m WHERE m.user_id=u.id AND m.kind='initial' ORDER BY m.created_at DESC LIMIT 1) AS request_id,
                (SELECT m.state FROM club_membership_requests m WHERE m.user_id=u.id AND m.kind='initial' ORDER BY m.created_at DESC LIMIT 1) AS review_state
                FROM club_users u LEFT JOIN club_member_regions r ON r.user_id=u.id
                WHERE u.role='member' AND u.status='pending' AND u.verified_at IS NOT NULL
                ORDER BY u.created_at DESC LIMIT 100")->fetchAll(),
            'renewals'=>$this->query("SELECT m.id,m.user_id,m.state,m.created_at,u.name,u.email
                FROM club_membership_requests m JOIN club_users u ON u.id=m.user_id
                WHERE m.kind='renewal' AND u.role='member' AND u.status='active'
                ORDER BY CASE WHEN m.state IN ('requested','offer_pending') THEN 0 ELSE 1 END, m.created_at DESC LIMIT 100")->fetchAll(),
        ];
    }

    /** Compact web queue. Applicant photos and introduction are only read in the selected dossier. */
    public function workspace(array $operator, string $tab, string $search, int $page, string $focus=''): array
    {
        $this->operator($operator);
        $where = match ($tab) {
            'renewals' => "m.kind='renewal' AND u.status IN ('active','expired')",
            'history' => "u.status IN ('active','expired') OR (u.status='pending' AND m.state IN ('declined','fulfilled'))",
            default => "u.status='pending' AND (m.state IS NULL OR m.state NOT IN ('declined','fulfilled'))",
        };
        $kind = $tab==='renewals' ? 'renewal' : 'initial';
        $from = "FROM club_users u
            LEFT JOIN club_membership_requests m ON ".($tab==='renewals' ? 'm.user_id=u.id AND m.kind=?' : 'm.id=(SELECT mr.id FROM club_membership_requests mr
                WHERE mr.user_id=u.id AND mr.kind=? ORDER BY mr.created_at DESC,mr.id DESC LIMIT 1)')."
            LEFT JOIN club_member_regions r ON r.user_id=u.id
            LEFT JOIN club_membership_paths p ON p.user_id=u.id
            LEFT JOIN club_application_profiles a ON a.user_id=u.id
            LEFT JOIN club_sponsor_profiles sp ON sp.user_id=u.id
            LEFT JOIN club_sponsor_publications pub ON pub.user_id=u.id AND pub.request_id=m.id
            LEFT JOIN club_member_invites i ON i.user_id=u.id
            LEFT JOIN club_membership_offers o ON o.request_id=m.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            LEFT JOIN club_membership_sandbox_payments s ON s.offer_id=o.id
            WHERE u.role='member' AND u.verified_at IS NOT NULL AND ($where)";
        $params = [$kind];
        if ($focus!=='' && $search==='' && $page<1 && $tab!=='renewals') {
            $from.=' AND u.id=?';
            $params[]=$focus;
        }
        if ($search!=='') {
            $from .= ' AND (LOWER(u.name) LIKE ? OR LOWER(u.email) LIKE ? OR LOWER(sp.organization) LIKE ?)';
            $pattern = '%'.mb_strtolower($search).'%';
            array_push($params,$pattern,$pattern,$pattern);
        }
        $pages = max(1,(int)ceil((int)$this->query("SELECT COUNT(*) $from",$params)->fetchColumn()/20));
        $page = max(1,min($pages,$page));
        $offset = ($page-1)*20;
        $rows = $this->query("SELECT u.id AS user_id,u.name,u.email,u.status AS account_status,COALESCE(r.county,'') AS county,
            m.id AS request_id,m.state AS review_state,COALESCE(m.created_at,u.created_at) AS created_at,
            COALESCE(p.program,i.program,CASE WHEN sp.user_id IS NOT NULL THEN 'sponsor' END) AS program,sp.organization,
            CASE WHEN a.user_id IS NULL THEN 0 ELSE 1 END AS has_profile,o.state AS offer_state,o.concept,
            v.verified_at,s.verified_at AS sandbox_at,pub.approved_at AS published_at
            $from ORDER BY CASE WHEN m.state IN ('requested','offer_pending') THEN 0 ELSE 1 END,
                COALESCE(m.created_at,u.created_at) DESC,COALESCE(m.id,u.id) DESC LIMIT 20 OFFSET $offset",$params)->fetchAll();
        return ['rows'=>$rows,'page'=>$page,'pages'=>$pages];
    }

    public function memberRequests(array $user): array
    {
        if (($user['role'] ?? '') !== 'member') throw new ClubError('Membership requests are for members.',403);
        return $this->query('SELECT kind,state,created_at,decided_at FROM club_membership_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 10', [$user['id']])->fetchAll();
    }

    public function latestTerm(array $user): ?array
    {
        $this->requireEnabled();
        if (($user['role'] ?? '') !== 'member') throw new ClubError('Member access is required.', 403);
        return $this->query('SELECT t.paid_at,t.starts_at,t.ends_at,g.grant_type FROM club_membership_terms t
            LEFT JOIN club_manual_membership_grants g ON g.term_id=t.id WHERE t.user_id=? ORDER BY t.ends_at DESC LIMIT 1',[$user['id']])->fetch() ?: null;
    }

    /** Calendar arithmetic only; never creates entitlement without a verified payment. */
    public static function renewalDates(int $paidAt, ?int $currentExpiry): array
    {
        $start = max($paidAt, $currentExpiry ?? 0);
        $end = (new DateTimeImmutable('@' . $start))->setTimezone(new DateTimeZone('UTC'))->modify('+1 year')->getTimestamp();
        return [$start,$end];
    }
}
