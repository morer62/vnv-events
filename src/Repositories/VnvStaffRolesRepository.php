<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\VnvRecruitment;
use App\Services\VnvStaffRoles;
use DomainException;
use Throwable;

final class VnvStaffRolesRepository
{
    private Connection $db;

    public function __construct(private int $owner, ?Connection $connection = null)
    {
        $this->db = $connection ?? new Connection();
    }

    private function run(string $sql, array $params): Connection
    {
        $this->db->query($sql);
        foreach (['owner' => $this->owner] + $params as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        return $this->db;
    }

    public function catalog(): array
    {
        $this->db->query('SELECT a.area_key,a.label area_label,r.role_key,r.label
            FROM vnv_staff_areas a JOIN vnv_staff_roles r ON r.area_key=a.area_key
            ORDER BY a.sort_order,r.sort_order');
        return array_column($this->db->fetchAll(), null, 'role_key');
    }

    public static function subject(int $userId, ?int $applicationId): string
    {
        if ($applicationId && $applicationId > 0) {
            return 'a' . $applicationId;
        }
        if ($userId < 1) {
            throw new DomainException('No staff record found.');
        }
        return 'u' . $userId;
    }

    public function reviews(string $subject): array
    {
        return array_column($this->run('SELECT role_key,status,interview_at FROM vnv_staff_role_reviews
            WHERE id_owner=:owner AND subject_key=:subject', ['subject' => $subject])->fetchAll(), null, 'role_key');
    }

    public function history(string $subject): array
    {
        return $this->run('SELECT role_key,previous_status,status,interview_at,actor_id,created_at
            FROM vnv_staff_role_history WHERE id_owner=:owner AND subject_key=:subject ORDER BY id DESC LIMIT 100',
            ['subject' => $subject])->fetchAll();
    }

    public function schedule(int $userId, ?string $default = null): array
    {
        $saved = $this->run('SELECT weekly_schedule FROM vnv_staff_availability
            WHERE id_owner=:owner AND user_id=:user', ['user' => $userId])->fetchOne();
        return json_decode($saved->weekly_schedule ?? $default ?? '', true) ?: [];
    }

    public function saveSchedule(int $userId, mixed $schedule): void
    {
        $this->run('INSERT INTO vnv_staff_availability (id_owner,user_id,weekly_schedule,updated_at)
            VALUES (:owner,:user,:schedule,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE weekly_schedule=VALUES(weekly_schedule),updated_at=VALUES(updated_at)',
            ['user' => $userId, 'schedule' => VnvRecruitment::weeklySchedule($schedule)])->execute();
    }

    /** Never infer a qualification from a job title or a requested role. */
    public function matchingStaff(object $order, array $staff, string $role): array
    {
        if ((int)$order->id_owner !== $this->owner || (int)($order->is_archived ?? 0) !== 0
            || ($role !== '' && !isset($this->catalog()[$role]))) {
            return [];
        }
        $roster = (new VnvRecruitmentRepository($this->owner))->roster();
        $grants = [];
        foreach ($this->run("SELECT subject_key,role_key FROM vnv_staff_role_reviews
            WHERE id_owner=:owner AND status='approved'", [])->fetchAll() as $approval) {
            $grants[$approval->subject_key][$approval->role_key] = true;
        }
        $schedules = array_column($this->run('SELECT user_id,weekly_schedule FROM vnv_staff_availability
            WHERE id_owner=:owner', [])->fetchAll(), 'weekly_schedule', 'user_id');
        $result = [];
        foreach ($staff as $person) {
            $id = (int)$person->id;
            $member = $roster[$id] ?? null;
            if (!$member || $member->status !== 'staff') {
                continue;
            }
            $approved = $grants[self::subject($id, $member->application_id)] ?? [];
            $weekly = json_decode($schedules[$id] ?? $member->availability_schedule ?? '', true);
            if (VnvStaffRoles::matches($order, $member->status, $approved, $role, $weekly)) {
                $result[$id] = $person;
            }
        }
        if ($result) {
            foreach ($this->conflictingUsers($order) as $userId) {
                unset($result[$userId]);
            }
        }
        return $result;
    }

    /** One read per invitation check, including confirmed suborders. Never touch previous assignments. */
    public function conflictingUsers(object $order): array
    {
        $window = VnvStaffRoles::window($order);
        if (!$window || (int)$order->id_owner !== $this->owner) {
            throw new DomainException('Check the event dates before inviting staff.');
        }
        [$start, $end] = $window;
        $rows = $this->run("SELECT i.id_user,o.id,o.event_date,o.event_end_date,o.start_time,o.end_time
            FROM orders o JOIN (
                SELECT id_order,id_user FROM orders_staff_invites WHERE is_confirmed=1
                UNION
                SELECT s.id_order,si.id_user FROM orders_suborder_staff_invites si
                JOIN orders_suborder s ON s.id=si.id_suborder
                WHERE si.is_confirmed=1 AND COALESCE(s.is_archived,0)=0
            ) i ON i.id_order=o.id
            WHERE o.id_owner=:owner AND o.id<>:id AND COALESCE(o.is_archived,0)=0
              AND o.event_date<=:last AND (o.event_end_date>=:first OR
                (o.event_end_date IS NULL AND o.event_date>=:previous))", [
            'id' => (int)$order->id, 'last' => $end->format('Y-m-d'), 'first' => $start->format('Y-m-d'),
            'previous' => $start->modify('-1 day')->format('Y-m-d'),
        ])->fetchAll();
        $conflicts = [];
        foreach ($rows as $row) {
            if (VnvStaffRoles::overlaps($order, $row)) {
                $conflicts[(int)$row->id_user] = true;
            }
        }
        return array_keys($conflicts);
    }

    // Called within the application transaction, without creating or authorizing any team user.
    public function seed(int $application, array $data): void
    {
        foreach ([$data['role_key'], ...json_decode($data['additional_roles'], true, 8, JSON_THROW_ON_ERROR)] as $role) {
            $this->write('a' . $application, $role, null, 'requested', null, null);
        }
    }

    public function change(string $subject, string $role, string $status, mixed $when, int $actor, bool $manager, bool $existing = false): void
    {
        if (!isset($this->catalog()[$role]) || !isset(VnvRecruitment::roles()[$role])) {
            throw new DomainException('Choose a valid role.');
        }
        $this->db->beginTransaction();
        try {
            $eligible = true;
            if (str_starts_with($subject, 'a')) {
                $app = $this->run("SELECT user_id,status,completed_at,role_key,additional_roles
                    FROM vnv_recruitment_applications WHERE id_owner=:owner AND id=:id
                    AND status IN ('new','virtual','onsite','training','approved','staff') FOR UPDATE",
                    ['id' => (int)substr($subject, 1)])->fetchOne();
                if (!$app || (!$manager && (int)$app->user_id !== $actor)) {
                    throw new DomainException('Application not found.');
                }
                $eligible = in_array($app->status, ['approved','staff'], true) && !empty($app->completed_at);
                if (!$app->user_id && $role !== $app->role_key && !in_array($role,
                    VnvRecruitment::additionalRoles(json_decode($app->additional_roles ?? '', true), $app->role_key), true)) {
                    throw new DomainException('Choose a role from your application.');
                }
            } else {
                $id = (int)substr($subject, 1);
                if (!$manager && $actor !== $id) {
                    throw new DomainException('Staff record not found.');
                }
                $this->run('SELECT u.id FROM users u JOIN user_institutions ui ON ui.user_id=u.id
                    JOIN institution_profile ip ON ip.id=COALESCE(ui.secondary_institution_id,ui.institution_id)
                    WHERE ip.id_owner=:owner AND u.id=:id AND u.level=4 AND u.is_active=1 AND ui.is_active=1 FOR UPDATE',
                    ['id' => $id])->fetchOne() ?: throw new DomainException('Staff record not found.');
            }
            $current = $this->reviews($subject)[$role] ?? null;
            if ($existing) {
                VnvStaffRoles::confirmExisting($subject, $current, $status, $manager, $actor);
                $date = null;
            } else {
                $date = VnvStaffRoles::next($current, $status, $when, $manager, $eligible);
            }
            $this->write($subject, $role, $current->status ?? null, $status, $date, $actor ?: null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function write(string $subject, string $role, ?string $previous, string $status, ?string $date, ?int $actor): void
    {
        $params = ['subject' => $subject, 'role' => $role, 'status' => $status, 'date' => $date];
        $this->run('INSERT INTO vnv_staff_role_reviews (id_owner,subject_key,role_key,status,interview_at,updated_at)
            VALUES (:owner,:subject,:role,:status,:date,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE status=VALUES(status),interview_at=VALUES(interview_at),updated_at=VALUES(updated_at)',
            $params)->execute();
        $this->run('INSERT INTO vnv_staff_role_history
            (id_owner,subject_key,role_key,previous_status,status,interview_at,actor_id,created_at)
            VALUES (:owner,:subject,:role,:previous,:status,:date,:actor,UTC_TIMESTAMP())',
            $params + ['actor' => $actor, 'previous' => $previous])->execute();
    }
}
