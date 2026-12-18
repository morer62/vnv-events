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

    public function __construct(private int $owner)
    {
        $this->db = new Connection();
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
        return $db->rowCount() === 1;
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
            "SELECT id,user_id,role_key,status,expected_hourly_min,expected_hourly_max FROM vnv_recruitment_applications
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
