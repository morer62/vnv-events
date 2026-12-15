<?php
declare(strict_types=1);

/** Onboarding photo and introduction explicitly shared with Level 1 for review.
 * The member's private community profile is deliberately not read here. */
final class ApplicationProfiles
{
    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $params): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private function authorize(array $viewer, string $id): void
    {
        if ($viewer['role'] === 'member' && $viewer['id'] === $id && !empty($viewer['verified_at'])
            && in_array($viewer['status'], ['pending', 'active', 'expired'], true)) return;
        $this->club->staffOnly($viewer, true);
    }

    public function details(array $viewer, string $id): ?array
    {
        $this->authorize($viewer, $id);
        return $this->query('SELECT introduction,phone,updated_at FROM club_application_profiles WHERE user_id=?', [$id])->fetch() ?: null;
    }

    public function photo(array $viewer, string $id): string
    {
        $this->authorize($viewer, $id);
        return $this->query('SELECT jpeg FROM club_application_profiles WHERE user_id=?', [$id])->fetchColumn()
            ?: throw new ClubError('Application photo not found.', 404);
    }

    public function initialPhone(array $member): string
    {
        $this->authorize($member, $member['id']);
        return (string) ($this->query("SELECT phone FROM club_website_requests WHERE email=? AND phone<>'' ORDER BY received_at DESC,id DESC LIMIT 1",
            [$member['email']])->fetchColumn() ?: $this->query('SELECT phone FROM club_member_invites WHERE user_id=?', [$member['id']])->fetchColumn());
    }

    public function save(array $member, string $introduction, string $phone, ?string $image): void
    {
        $this->authorize($member, $member['id']);
        if ($member['role'] !== 'member' || $member['status'] !== 'pending'
            || ($this->club->billing()->path($member)['program'] ?? null) !== 'member') {
            throw new ClubError('This profile is for pending member applications.', 403);
        }
        $introduction = trim($introduction);
        $phone = WebsiteRequests::normalizePhone($phone);
        if (mb_strlen($introduction) < 10 || mb_strlen($introduction) > 400 || str_contains($introduction, "\0")) {
            throw new ClubError('Introduce yourself in 10 to 400 characters.');
        }
        $this->club->rate('application-profile', $member['id'], 12, 3600);
        $jpeg = $image !== null ? Community::normalizePhoto($image) : null;
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$member['id']]);
            if ($this->query("SELECT status FROM club_users WHERE id=? AND role='member'", [$member['id']])->fetchColumn() !== 'pending') {
                throw new ClubError('This profile can no longer be edited.', 409);
            }
            if ($this->query("SELECT 1 FROM club_membership_requests WHERE user_id=? AND kind='initial' AND state IN ('offer_pending','fulfilled')", [$member['id']])->fetchColumn()) {
                throw new ClubError('Your application has already been approved. Contact the club team for changes.', 409);
            }
            if ($this->details($member, $member['id'])) {
                $this->query('UPDATE club_application_profiles SET introduction=?,phone=?,jpeg=COALESCE(?,jpeg),updated_at=? WHERE user_id=?',
                    [$introduction,$phone,$jpeg,time(),$member['id']]);
            } else {
                if ($jpeg === null) throw new ClubError('Upload your profile photo before submitting an application.');
                $this->query('INSERT INTO club_application_profiles (user_id,introduction,phone,jpeg,updated_at) VALUES (?,?,?,?,?)',
                    [$member['id'],$introduction,$phone,$jpeg,time()]);
            }
            $this->club->audit($member['id'], 'application_profile_saved', $member['id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
