<?php

declare(strict_types=1);

use App\Repositories\Connection;
use App\Repositories\VnvRecruitmentRepository;
use App\Repositories\VnvStaffRolesRepository;
use App\Services\VnvCandidateAccess;

require dirname(__DIR__) . '/vendor/autoload.php';

// In-memory only. Translate the few MariaDB expressions used here, never read DATABASE_URL.
final class CandidateFixture extends Connection
{
    public PDO $pdo;
    private PDOStatement $statement;

    public function __construct()
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT UNIQUE,name TEXT,lastname TEXT,
                password TEXT,password_updated INT,phone TEXT,phone_validation INT,phone_code TEXT,membership_due_date TEXT,
                level INT,id_owner INT,is_active INT);
            CREATE TABLE institution_profile (id INTEGER PRIMARY KEY,id_owner INT);
            CREATE TABLE orders (id INT,id_owner INT,event_date TEXT,event_end_date TEXT,start_time TEXT,end_time TEXT,is_archived INT);
            CREATE TABLE orders_staff_invites (id_order INT,id_user INT,is_confirmed INT);
            CREATE TABLE orders_suborder (id INT,id_order INT,is_archived INT);
            CREATE TABLE orders_suborder_staff_invites (id_suborder INT,id_user INT,is_confirmed INT);
            CREATE TABLE user_institutions (user_id INT,institution_id INT,secondary_institution_id INT,
                is_active INT,created_at TEXT,updated_at TEXT);
            CREATE TABLE vnv_recruitment_applications (id INTEGER PRIMARY KEY,id_owner INT,user_id INT,status TEXT,
                email TEXT,first_name TEXT,last_name TEXT,role_key TEXT,additional_roles TEXT,availability_schedule TEXT,
                virtual_at TEXT,onsite_at TEXT,training_date TEXT,training_end TEXT,completed_at TEXT,phone TEXT);
            CREATE TABLE vnv_candidate_access (id_owner INT,application_id INT,verification_hash TEXT,expires_at TEXT,
                password_hash TEXT,verified_at TEXT,activated_at TEXT);
            CREATE TABLE vnv_staff_areas (area_key TEXT,label TEXT,sort_order INT);
            CREATE TABLE vnv_staff_roles (role_key TEXT,area_key TEXT,label TEXT,sort_order INT);
            CREATE TABLE vnv_staff_role_reviews (id_owner INT,subject_key TEXT,role_key TEXT,status TEXT,
                interview_at TEXT,updated_at TEXT,PRIMARY KEY (id_owner,subject_key,role_key));
            CREATE TABLE vnv_staff_role_history (id INTEGER PRIMARY KEY,id_owner INT,subject_key TEXT,role_key TEXT,
                previous_status TEXT,status TEXT,interview_at TEXT,actor_id INT,created_at TEXT);
            INSERT INTO vnv_staff_areas VALUES ("entertainment","Entertainment & Media",1);
            INSERT INTO vnv_staff_roles VALUES ("dj","entertainment","DJ",1),("host","entertainment","Host",2);
            INSERT INTO vnv_recruitment_applications (id,id_owner,status,email,role_key,additional_roles)
                VALUES (1,2,"new","one@example.test","dj","[]"),(2,2,"new","two@example.test","dj","[]"),
                    (3,2,"new","existing@example.test","dj","[]");
            INSERT INTO users (id,email,level,is_active) VALUES (2,"existing@example.test",1,1);
            INSERT INTO institution_profile (id,id_owner) VALUES (5,2);');
    }

    public function query(string $sql): void
    {
        if (str_starts_with($sql, 'UPDATE vnv_recruitment_applications a JOIN users')) {
            $sql = str_replace('UPDATE vnv_recruitment_applications a JOIN users u ON u.id=:user_id AND u.email=a.email',
                'UPDATE vnv_recruitment_applications AS a', $sql);
            // The production host's SQLite 3.26 has no UPDATE ... FROM syntax.
            $sql = str_replace('SET a.user_id=u.id,a.status=\'staff\'', "SET user_id=:user_id,status='staff'", $sql);
            $sql = str_replace('WHERE a.id_owner=:owner', 'WHERE a.id_owner=:owner', $sql);
            $sql = str_replace('AND u.level=4', 'AND EXISTS (SELECT 1 FROM users u WHERE u.id=:user_id AND u.email=a.email AND u.level=4', $sql) . ')';
        } elseif (str_starts_with($sql, 'UPDATE vnv_candidate_access c JOIN')) {
            $sql = 'UPDATE vnv_candidate_access SET password_hash=NULL,verification_hash=NULL,expires_at=NULL,activated_at=CURRENT_TIMESTAMP
                WHERE id_owner=:owner AND application_id IN (SELECT id FROM vnv_recruitment_applications WHERE user_id=:user_id)';
        }
        $sql = strtr($sql, [
            'NOW()' => 'CURRENT_TIMESTAMP',
            'UTC_TIMESTAMP() + INTERVAL 24 HOUR' => "datetime('now','+24 hours')",
            'UTC_TIMESTAMP()' => 'CURRENT_TIMESTAMP', ' FOR UPDATE' => '',
            'ON DUPLICATE KEY UPDATE status=VALUES(status),interview_at=VALUES(interview_at),updated_at=VALUES(updated_at)' =>
                'ON CONFLICT(id_owner,subject_key,role_key) DO UPDATE SET status=excluded.status,interview_at=excluded.interview_at,updated_at=excluded.updated_at',
        ]);
        $this->statement = $this->pdo->prepare($sql);
    }

    public function bind($param, $value, $type = null): void { $this->statement->bindValue($param, $value); }
    public function execute(): void { $this->statement->execute(); }
    public function rowCount(): int { return $this->statement->rowCount(); }
    public function lastId(): bool|string { return $this->pdo->lastInsertId(); }
    public function fetchOne(): object|bool { $this->execute(); return $this->statement->fetch(PDO::FETCH_OBJ); }
    public function fetchAll(): array { $this->execute(); return $this->statement->fetchAll(PDO::FETCH_OBJ); }
    public function beginTransaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollback(): bool { return $this->pdo->rollBack(); }
}

function ensure(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function mustRefuse(callable $action): void
{
    try {
        $action();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Expected a refusal.');
}

$fixture = new CandidateFixture();
$repo = new VnvRecruitmentRepository(2, $fixture);
$other = new VnvRecruitmentRepository(3, $fixture);
$roles = new VnvStaffRolesRepository(2, $fixture);
$token = VnvCandidateAccess::verificationHash(bin2hex(random_bytes(32)));
$expired = VnvCandidateAccess::verificationHash(bin2hex(random_bytes(32)));
$password = bin2hex(random_bytes(20));
$hash = VnvCandidateAccess::passwordHash($password, $password);
ensure(!$repo->reserveCandidate(3, $token), 'Existing accounts must not be converted');
ensure(!$other->reserveCandidate(1, $token), 'Owner isolation');
ensure($repo->reserveCandidate(1, $token), 'Reserved');
ensure(!$repo->candidateByEmail('one@example.test'), 'Unverified account');
mustRefuse(static fn() => $other->verifyCandidate($token, $hash));
ensure($repo->verifyCandidate($token, $hash) === 1, 'Verified');
mustRefuse(static fn() => $repo->verifyCandidate($token, $hash));
ensure(!$other->candidateById(1), 'Cross-tenant read');
ensure(!isset($repo->candidateById(1)->password_hash), 'No password hash in the profile');
ensure(password_verify($password, $repo->candidateByEmail('one@example.test')->password_hash), 'Password retained');
ensure($repo->reserveCandidate(2, $expired), 'Second reservation');
$fixture->pdo->exec("UPDATE vnv_candidate_access SET expires_at='2020-01-01' WHERE application_id=2");
mustRefuse(static fn() => $repo->verifyCandidate($expired, $hash));
mustRefuse(static fn() => $repo->activateCandidate(1));
$roles->seed(1, ['role_key' => 'dj', 'additional_roles' => '[]']);
mustRefuse(static fn() => $roles->change('a1', 'host', 'requested', null, 0, false));
mustRefuse(static fn() => $roles->change('a1', 'dj', 'interview', null, 0, false));
$roles->change('a1', 'dj', 'interview', '2099-01-01T10:00', 2, true);
$fixture->pdo->exec("UPDATE vnv_staff_role_reviews SET interview_at='2020-01-01 10:00:00'");
mustRefuse(static fn() => $roles->change('a1', 'dj', 'approved', null, 2, true));
$fixture->pdo->exec("UPDATE vnv_recruitment_applications SET status='approved',completed_at='2020-01-01' WHERE id=1");
mustRefuse(static fn() => $repo->activateCandidate(1));
$roles->change('a1', 'dj', 'approved', null, 2, true);
ensure(count($roles->history('a1')) === 3, 'Audited transitions');
$roles->change('a1', 'dj', 'revoked', null, 2, true);
mustRefuse(static fn() => $repo->activateCandidate(1));
ensure((int)$fixture->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1, 'No accounts created before authorization');
$fixture->pdo->exec("UPDATE vnv_recruitment_applications SET status='withdrawn' WHERE id=1");
ensure(!$repo->candidateById(1), 'Withdrawn account blocked');
$fixture->pdo->exec("UPDATE vnv_recruitment_applications SET status='approved',phone='(305) 555-0199' WHERE id=1");
$fixture->pdo->exec("UPDATE vnv_staff_role_reviews SET status='approved' WHERE subject_key='a1'");
$repo->activateCandidate(1);
$team = $fixture->pdo->query('SELECT * FROM users WHERE level=4')->fetch(PDO::FETCH_OBJ);
ensure($team && (int)$team->id_owner === 2 && password_verify($password, $team->password), 'Level 4 activated with the verified password');
ensure((int)$fixture->pdo->query('SELECT institution_id FROM user_institutions')->fetchColumn() === 5, 'Institution linked');
ensure(!$repo->candidateByEmail('one@example.test'), 'No candidate login after activation');
ensure($fixture->pdo->query('SELECT password_hash FROM vnv_candidate_access WHERE application_id=1')->fetchColumn() === null,
    'No duplicate password hash');
mustRefuse(static fn() => $repo->activateCandidate(1));
$fixture->pdo->exec("INSERT INTO orders VALUES
    (1,2,'2027-01-04',NULL,'01:00','02:00',0),
    (2,2,'2027-01-03',NULL,'22:00','01:30',0),
    (3,2,'2026-12-30','2027-01-05','12:00','12:00',0),
    (4,2,'2027-01-04',NULL,'02:00','03:00',0),
    (5,2,'2027-01-04',NULL,'01:00','02:00',1),
    (6,3,'2027-01-04',NULL,'01:00','02:00',0);
    INSERT INTO orders_staff_invites VALUES (1,8,1),(2,9,1),(3,10,0),(3,11,1),(4,12,1),(5,13,1),(6,14,1);
    INSERT INTO orders_suborder VALUES (1,3,0),(2,3,1),(3,1,0);
    INSERT INTO orders_suborder_staff_invites VALUES (1,15,1),(1,16,0),(2,17,1),(3,18,1);");
$order = $fixture->pdo->query('SELECT * FROM orders WHERE id=1')->fetch(PDO::FETCH_OBJ);
$conflicts = $roles->conflictingUsers($order);
sort($conflicts);
ensure($conflicts === [9,11,15], 'Only active confirmed assignments from other orders in the same tenant');
mustRefuse(static fn() => (new VnvStaffRolesRepository(3, $fixture))->conflictingUsers($order));
echo "VNV candidate access: verified email, one-time challenge, tenant isolation and approval gates passed.\n";
