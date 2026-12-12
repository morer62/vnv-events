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
