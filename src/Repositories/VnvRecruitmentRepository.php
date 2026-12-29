<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\VnvRecruitment;
use DomainException;
use PDO;
use PDOException;
use Throwable;

final class VnvRecruitmentRepository
{
    private Connection $db;

    public function __construct(private int $owner, ?Connection $connection = null)
    {
        $this->db = $connection ?? new Connection();
    }

    private function query(string $sql, array $params = []): Connection
    {
        $this->db->query($sql);
        foreach (['owner' => $this->owner] + $params as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        return $this->db;
    }

    public function submit(array $application, array $resume): ?int
    {
        $this->db->beginTransaction();
        try {
            $this->query(
                'INSERT INTO vnv_recruitment_applications
                 (id_owner,first_name,last_name,email,phone,county,track,role_key,portfolio_url,video_url,experience,driving_confirmed,
                  bartender_age_confirmed,bartender_guest_capacity,reference_contacts,availability_schedule,additional_roles,english_confirmed,
                  expected_hourly_min,expected_hourly_max)
                 VALUES (:owner,:first_name,:last_name,:email,:phone,:county,:track,:role_key,:portfolio_url,:video_url,:experience,:driving_confirmed,
                         :bartender_age_confirmed,:bartender_guest_capacity,:reference_contacts,:availability_schedule,:additional_roles,:english_confirmed,
                         :expected_hourly_min,:expected_hourly_max)',
                $application
            )->execute();
            $id = (int)$this->db->lastId();
            $this->db->query('INSERT INTO vnv_recruitment_resumes (application_id,file_extension,file_data) VALUES (:id,:extension,:bytes)');
            $this->db->bind(':id', $id);
            $this->db->bind(':extension', $resume['extension']);
            $this->db->bind(':bytes', $resume['bytes'], PDO::PARAM_LOB);
            $this->db->execute();
            (new VnvStaffRolesRepository($this->owner, $this->db))->seed($id, $application);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollback();
            if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
    }

    public function notified(int $id): void
    {
        $this->query('UPDATE vnv_recruitment_applications SET notified_at=UTC_TIMESTAMP() WHERE id_owner=:owner AND id=:id',
            ['id' => $id])->execute();
    }

    public function reserveCandidate(int $id, string $hash): bool
    {
        $this->query("INSERT INTO vnv_candidate_access (id_owner,application_id,verification_hash,expires_at)
            SELECT a.id_owner,a.id,:hash,UTC_TIMESTAMP() + INTERVAL 24 HOUR
            FROM vnv_recruitment_applications a
            WHERE a.id_owner=:owner AND a.id=:id AND a.status='new' AND a.user_id IS NULL
              AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email=a.email)", ['hash' => $hash, 'id' => $id])->execute();
        return $this->db->rowCount() === 1;
    }

    public function verifyCandidate(string $hash, string $passwordHash): int
    {
        $this->db->beginTransaction();
        try {
            $row = $this->query("SELECT a.id FROM vnv_candidate_access c
                JOIN vnv_recruitment_applications a ON a.id_owner=c.id_owner AND a.id=c.application_id
                WHERE c.id_owner=:owner AND c.verification_hash=:hash AND c.expires_at>UTC_TIMESTAMP()
                  AND c.verified_at IS NULL AND c.activated_at IS NULL AND a.user_id IS NULL
                  AND a.status IN ('new','virtual','onsite','training','approved')
                  AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email=a.email)
                FOR UPDATE", ['hash' => $hash])->fetchOne();
            if (!$row) {
                throw new DomainException('This verification link is invalid or expired.');
            }
            $this->query('UPDATE vnv_candidate_access SET verification_hash=NULL,expires_at=NULL,
                verified_at=UTC_TIMESTAMP(),password_hash=:password WHERE id_owner=:owner AND application_id=:id',
                ['id' => (int)$row->id, 'password' => $passwordHash])->execute();
            $this->db->commit();
            return (int)$row->id;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function candidate(string $condition, array $params): object|false
    {
        return $this->query("SELECT a.id,a.first_name,a.last_name,a.status,a.role_key,
                a.additional_roles,a.availability_schedule,a.virtual_at,a.onsite_at,a.training_date,a.training_end,
                c.password_hash FROM vnv_candidate_access c
            JOIN vnv_recruitment_applications a ON a.id_owner=c.id_owner AND a.id=c.application_id
            WHERE c.id_owner=:owner AND c.verified_at IS NOT NULL AND c.activated_at IS NULL
              AND c.password_hash IS NOT NULL AND a.user_id IS NULL
              AND a.status IN ('new','virtual','onsite','training','approved')
              AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email=a.email)
              AND $condition", $params)->fetchOne();
    }

    public function candidateByEmail(string $email): object|false
    {
        return $this->candidate('a.email=:email', ['email' => $email]);
    }

    public function candidateById(int $id): object|false
    {
        $account = $this->candidate('a.id=:id', ['id' => $id]);
        if ($account) {
            unset($account->password_hash);
        }
        return $account;
    }

    public function candidateVerified(int $id): bool
    {
        return (bool)$this->candidateById($id);
    }

    /** Move the one verified hash, institution relationship and staff link in a single transaction. */
    public function activateCandidate(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $row = $this->query("SELECT a.first_name,a.last_name,a.email,a.phone,c.password_hash
                FROM vnv_recruitment_applications a JOIN vnv_candidate_access c
                    ON c.application_id=a.id AND c.id_owner=a.id_owner
                WHERE a.id_owner=:owner AND a.id=:id AND a.status='approved' AND a.completed_at IS NOT NULL
                    AND a.user_id IS NULL AND c.verified_at IS NOT NULL AND c.activated_at IS NULL
                    AND c.password_hash IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email=a.email)
                FOR UPDATE", ['id' => $id])->fetchOne();
            $reviews = (new VnvStaffRolesRepository($this->owner, $this->db))->reviews('a' . $id);
            if (!$row || !in_array('approved', array_column($reviews, 'status'), true)) {
                throw new DomainException('Verify the email, complete training and approve a role before activation.');
            }
            $institution = $this->query('SELECT ip.id FROM institution_profile ip JOIN users u ON u.id=ip.id_owner
                WHERE ip.id_owner=:owner AND u.level=1 AND u.is_active=1 LIMIT 1', [])->fetchOne();
            if (!$institution) {
                throw new DomainException('No active VNV institution found.');
            }
            $this->query("INSERT INTO users (name,lastname,email,password,password_updated,phone,phone_validation,
                    phone_code,membership_due_date,level,id_owner,is_active)
                VALUES (:first,:last,:email,:hash,1,:phone,1,'',NULL,4,:owner,1)", [
                'first' => $row->first_name, 'last' => $row->last_name, 'email' => $row->email,
                'hash' => $row->password_hash, 'phone' => \App\Utils\FormatPhone::formatPhone($row->phone),
            ])->execute();
            $user = (int)$this->db->lastId();
            $this->db->query('INSERT INTO user_institutions (user_id,institution_id,is_active,created_at,updated_at)
                VALUES (:id,:institution,1,NOW(),NOW())');
            $this->db->bind(':id', $user);
            $this->db->bind(':institution', (int)$institution->id);
            $this->db->execute();
            if (!$this->linkApproved($user, $row->email)) {
                throw new DomainException('The account could not be linked.');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function find(int $id): object|false
    {
        return $this->query('SELECT a.*, EXISTS (SELECT 1 FROM vnv_recruitment_resumes r WHERE r.application_id=a.id) has_resume
            FROM vnv_recruitment_applications a WHERE a.id_owner=:owner AND a.id=:id', ['id' => $id])->fetchOne();
    }

    public function resume(int $id): object|false
    {
        return $this->query('SELECT r.file_extension,r.file_data FROM vnv_recruitment_resumes r
            JOIN vnv_recruitment_applications a ON a.id=r.application_id
            WHERE a.id_owner=:owner AND a.id=:id', ['id' => $id])->fetchOne();
    }

    public function recent(int $limit = 6): array
    {
        return $this->query("SELECT id,first_name,last_name,role_key,track,status,expected_hourly_min,expected_hourly_max
            FROM vnv_recruitment_applications WHERE id_owner=:owner AND status IN ('new','virtual','onsite','training','approved')
            ORDER BY id DESC LIMIT :max", ['max' => $limit])->fetchAll();
    }

    public function findByName(string $name, int $offset, bool $openOnly): array
    {
        $where = ['a.id_owner=:owner'];
        $params = ['offset' => $offset];
        if ($openOnly) {
            $where[] = "a.status IN ('new','virtual','onsite','training','approved')";
        }
        foreach (explode(' ', $name) as $index => $word) {
            $where[] = "CONCAT_WS(' ', a.first_name, a.last_name) LIKE :word$index ESCAPE '!'";
            $params["word$index"] = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        return $this->query('SELECT a.id,a.first_name,a.last_name,a.role_key,a.status,a.virtual_at,a.onsite_at
            FROM vnv_recruitment_applications a WHERE ' . implode(' AND ', $where)
            . ' ORDER BY a.first_name,a.last_name,a.id DESC LIMIT 41 OFFSET :offset', $params)->fetchAll();
    }

    public function page(string $scope, array $roles, int $offset, array $rosterUserIds = []): array
    {
        $where = $scope === 'archived'
            ? "a.status IN ('withdrawn','archived','staff')"
            : "a.status IN ('new','virtual','onsite','training','approved')";
        if ($scope === 'archived' && $rosterUserIds !== []) {
            $ids = implode(',', array_map('intval', $rosterUserIds));
            $where .= " AND (a.user_id IS NULL OR a.user_id NOT IN ($ids))";
        }
        $params = ['offset' => $offset];
        if ($roles !== []) {
            $where .= ' AND a.role_key IN (' . implode(',', array_map(static fn(int $i) => ":role$i", array_keys($roles))) . ')';
            foreach ($roles as $i => $role) {
                $params["role$i"] = $role;
            }
        }
        return $this->query("SELECT a.id,a.first_name,a.last_name,a.role_key,a.track,a.county,a.status,a.expected_hourly_min,a.expected_hourly_max
            FROM vnv_recruitment_applications a
            WHERE a.id_owner=:owner AND $where ORDER BY a.role_key,a.id DESC LIMIT 41 OFFSET :offset", $params)->fetchAll();
    }

    public function schedule(int $id, array $post): void
    {
        $this->db->beginTransaction();
        try {
            $current = $this->query(
                'SELECT * FROM vnv_recruitment_applications WHERE id_owner=:owner AND id=:id FOR UPDATE',
                ['id' => $id]
            )->fetchOne();
            if (!$current) {
                throw new DomainException('Application not found.');
            }
            $data = VnvRecruitment::timetable($post, $current);
            $this->query('UPDATE vnv_recruitment_applications SET status=:status,virtual_at=:virtual_at,onsite_at=:onsite_at,
                training_date=:training_date,training_end=:training_end,completed_at=:completed_at WHERE id_owner=:owner AND id=:id',
                $data + ['id' => $id])->execute();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function linkApproved(int $userId, string $email): bool
    {
        $db = $this->query("UPDATE vnv_recruitment_applications a JOIN users u ON u.id=:user_id AND u.email=a.email
             SET a.user_id=u.id,a.status='staff'
             WHERE a.id_owner=:owner AND a.email=:email AND a.status='approved' AND a.completed_at IS NOT NULL
               AND u.level=4 AND u.is_active=1
               AND (u.id_owner=a.id_owner OR EXISTS (
                    SELECT 1 FROM user_institutions ui JOIN institution_profile ip
                       ON ip.id=ui.institution_id OR ip.id=ui.secondary_institution_id
                    WHERE ui.user_id=u.id AND ui.is_active=1 AND ip.id_owner=a.id_owner))",
            ['user_id' => $userId, 'email' => strtolower(trim($email))]);
        $db->execute();
        if ($db->rowCount() !== 1) {
            return false;
        }
        $this->query('UPDATE vnv_candidate_access c JOIN vnv_recruitment_applications a
            ON a.id_owner=c.id_owner AND a.id=c.application_id
            SET c.password_hash=NULL,c.verification_hash=NULL,c.expires_at=NULL,c.activated_at=UTC_TIMESTAMP()
            WHERE c.id_owner=:owner AND a.user_id=:user_id', ['user_id' => $userId])->execute();
        return true;
    }

    public function linkExisting(int $id): bool
    {
        $candidate = $this->query("SELECT u.id,a.email FROM vnv_recruitment_applications a
             JOIN users u ON u.email=a.email AND u.level=4 AND u.is_active=1
             WHERE a.id_owner=:owner AND a.id=:id AND a.status='approved'
             ORDER BY u.id DESC LIMIT 1", ['id' => $id])->fetchOne();
        return $candidate && $this->linkApproved((int)$candidate->id, $candidate->email);
    }

    public function archive(int $id, bool $withdrawal): void
    {
        $application = $this->find($id);
        if ($application && $application->user_id && $this->member((int)$application->user_id)) {
            $this->setRosterStatus((int)$application->user_id, $withdrawal ? 'withdrawn' : 'archived');
            return;
        }
        $db = $this->query("UPDATE vnv_recruitment_applications SET status=:status
            WHERE id_owner=:owner AND id=:id AND status NOT IN ('archived','withdrawn')",
            ['id' => $id, 'status' => $withdrawal ? 'withdrawn' : 'archived']);
        $db->execute();
    }

    public function linkedApplications(?int $userId = null): array
    {
        $userFilter = $userId === null ? '' : ' AND user_id=:user_id';
        $params = $userId === null ? [] : ['user_id' => $userId];
        return array_column($this->query(
            "SELECT id,user_id,role_key,status,availability_schedule,expected_hourly_min,expected_hourly_max FROM vnv_recruitment_applications
             WHERE id_owner=:owner AND user_id IS NOT NULL$userFilter", $params
        )->fetchAll(), null, 'user_id');
    }

    public function roster(?int $userId = null): array
    {
        $institution = (new InstitutionProfileRepository())->getByOwner($this->owner);
        if (!$institution) {
            return [];
        }
        $filters = ['level' => 4, 'include_inactive' => true];
        if ($userId !== null) {
            $filters['user_id'] = $userId;
        }
        $accounts = (new UserInstitutionsRepository())->getUsersForInstitution((int)$institution->id, $filters);
        if ($accounts === []) {
            return [];
        }

        $userFilter = $userId === null ? '' : ' AND user_id=:user_id';
        $params = $userId === null ? [] : ['user_id' => $userId];
        $applications = $this->linkedApplications($userId);
        $statuses = array_column($this->query(
            "SELECT user_id,status FROM vnv_staff_roster_status WHERE id_owner=:owner$userFilter", $params
        )->fetchAll(), 'status', 'user_id');

        $members = [];
        foreach ($accounts as $account) {
            $application = $applications[$account->id] ?? null;
            $activeAccount = (int)$account->is_active === 1 && (int)$account->institution_active === 1;
            $members[$account->id] = (object)[
                'id' => (int)$account->id,
                'name' => trim($account->name . ' ' . $account->lastname),
                'role_name' => $account->role_name,
                'application_id' => $application->id ?? null,
                'role_key' => $application->role_key ?? null,
                'availability_schedule' => $application->availability_schedule ?? null,
                'expected_hourly_min' => $application->expected_hourly_min ?? null,
                'expected_hourly_max' => $application->expected_hourly_max ?? null,
                'status' => $activeAccount ? ($statuses[$account->id] ?? $application->status ?? 'staff') : 'inactive',
            ];
        }
        return $members;
    }

    public function member(int $userId): object|false
    {
        return $this->roster($userId)[$userId] ?? false;
    }

    public function setRosterStatus(int $userId, string $status): void
    {
        $member = $this->member($userId);
        if (!$member || $member->status === 'inactive') {
            throw new DomainException('An active VNV Team Member account is required.');
        }
        $this->query('INSERT INTO vnv_staff_roster_status (id_owner,user_id,status) VALUES (:owner,:user_id,:status)
            ON DUPLICATE KEY UPDATE status=VALUES(status)',
            ['user_id' => $userId, 'status' => $status])->execute();
    }
}
