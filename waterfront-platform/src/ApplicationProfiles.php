<?php
declare(strict_types=1);

/** Onboarding photo and introduction explicitly shared with Level 1 for review.
 * The member's private community profile is deliberately not read here. */
final class ApplicationProfiles
{
    public const MAX_INTERESTS = 8;
    public const OUTINGS = [
        'solo' => 'Time for myself',
        'friends' => 'With other moms',
        'daughter' => 'With my daughter',
        'son' => 'With my son',
        'kids' => 'With all my kids',
        'partner' => 'Date night with my partner',
        'family' => 'With the whole family',
    ];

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
        $profile = $this->query('SELECT p.introduction,p.phone,p.updated_at,a.interests,a.outings,a.social_links
            FROM club_application_profiles p LEFT JOIN club_application_preferences a ON a.user_id=p.user_id
            WHERE p.user_id=?', [$id])->fetch();
        if (!$profile) return null;
        $profile['preferences'] = $profile['interests'] === null ? null : [
            'interests' => json_decode($profile['interests'], true, 8, JSON_THROW_ON_ERROR),
            'outings' => json_decode($profile['outings'], true, 8, JSON_THROW_ON_ERROR),
            'social' => json_decode($profile['social_links'], true, 8, JSON_THROW_ON_ERROR),
        ];
        unset($profile['interests'], $profile['outings'], $profile['social_links']);
        return $profile;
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

    private function requirePendingMember(array $member): void
    {
        $this->authorize($member, $member['id']);
        if ($member['role'] !== 'member' || $member['status'] !== 'pending'
            || ($this->club->billing()->path($member)['program'] ?? null) !== 'member') {
            throw new ClubError('This profile is for pending member applications.', 403);
        }
    }

    public function savePreferences(array $member, array $data): void
    {
        $this->requirePendingMember($member);
        $interests = $data['application_interests'] ?? [];
        if (!is_array($interests) || count($interests) > self::MAX_INTERESTS) {
            throw new ClubError('Choose up to eight interests.');
        }
        $labels = [];
        foreach ($interests as $interest) {
            $label = is_string($interest) ? trim(preg_replace('/\s+/u', ' ', $interest) ?? '') : '';
            if ($label === '' && is_string($interest)) continue;
            if (mb_strlen($label) > 48 || !preg_match("~^[\\p{L}\\p{M}\\p{N} .,&+'’/#()–-]+$~uD", $label)
                || !preg_match('/\p{L}/u', $label)) {
                throw new ClubError('Use a short interest name with letters and up to 48 characters.');
            }
            $key = mb_strtolower($label);
            if (isset($labels[$key])) throw new ClubError('Each interest can only be added once.');
            $labels[$key] = $label;
        }
        $outings = $data['outings'] ?? [];
        if (!is_array($outings) || count($outings) > count(self::OUTINGS)) throw new ClubError('Check your outing preferences.');
        foreach ($outings as $outing) {
            if (!is_string($outing) || !isset(self::OUTINGS[$outing])) throw new ClubError('Check your outing preferences.');
        }
        $social = MemberProfiles::socialLinks($data, true);
        $this->club->rate('application-preferences', $member['id'], 30, 3600);
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$member['id']]);
            if ($this->query("SELECT status FROM club_users WHERE id=? AND role='member'", [$member['id']])->fetchColumn() !== 'pending'
                || ($this->club->billing()->path($member)['program'] ?? '') !== 'member'
                || $this->query("SELECT 1 FROM club_membership_requests WHERE user_id=? AND kind='initial'", [$member['id']])->fetchColumn()) {
                throw new ClubError('Your application is no longer open for edits.', 409);
            }
            if (!$this->details($member, $member['id'])) throw new ClubError('Save your photo and introduction first.');
            $update = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? 'ON DUPLICATE KEY UPDATE interests=VALUES(interests),outings=VALUES(outings),social_links=VALUES(social_links),updated_at=VALUES(updated_at)'
                : 'ON CONFLICT(user_id) DO UPDATE SET interests=excluded.interests,outings=excluded.outings,social_links=excluded.social_links,updated_at=excluded.updated_at';
            $this->query('INSERT INTO club_application_preferences (user_id,interests,outings,social_links,updated_at) VALUES (?,?,?,?,?) '.$update, [
                $member['id'], json_encode(array_values($labels), JSON_THROW_ON_ERROR),
                json_encode(array_values(array_unique($outings)), JSON_THROW_ON_ERROR), json_encode($social, JSON_THROW_ON_ERROR), time(),
            ]);
            $this->club->audit($member['id'], 'application_preferences_saved', $member['id']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function save(array $member, string $introduction, string $phone, ?string $image): void
    {
        $this->requirePendingMember($member);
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
