<?php
declare(strict_types=1);

$dsn = getenv("VNV_WATERFRONT_TEST_DSN");
if (
    !$dsn ||
    !preg_match("/dbname=([a-zA-Z0-9_]*waterfront_test[a-zA-Z0-9_]*)/", $dsn)
) {
    exit("Use a disposable waterfront_test schema.\n");
}
spl_autoload_register(static function ($name) {
    if (str_starts_with($name, "App\\")) {
        require dirname(__DIR__) .
            "/src/" .
            str_replace("\\", "/", substr($name, 4)) .
            ".php";
    }
});
$_ENV["DATABASE_URL"] = $dsn;
$_ENV["SITE_KEY"] = "vnvevents";
$_ENV["SITE_PUBLIC_BASE_URL"] = "https://example.test";
$_ENV["SITE_BUSINESS_USER_ID"] = "2";
$_ENV["VNV_SECRET_KEY"] = str_repeat("a", 64);
$_SESSION = [];
$pdo = new PDO($dsn);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(
    file_get_contents(dirname(__DIR__) . "/db/20261125_vnv_break_club.sql"),
);
$pdo->exec(
    file_get_contents(dirname(__DIR__) . "/db/20261202_waterfront_club.sql"),
);
$leadMigration = file_get_contents(dirname(__DIR__) . "/db/20260813_vnv_manager_availability_lead_intake.sql");
if (!preg_match('/CREATE TABLE IF NOT EXISTS `lead_intake` \([\s\S]*?\) ENGINE=InnoDB[^;]*;/u', $leadMigration, $leadTable)) {
    throw new RuntimeException("Lead intake schema not found.");
}
$pdo->exec($leadTable[0]);
$pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT UNSIGNED PRIMARY KEY, id_owner INT UNSIGNED NOT NULL, level INT NOT NULL, email VARCHAR(190) NOT NULL, is_active TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_user INT UNSIGNED NOT NULL, id_owner INT UNSIGNED NOT NULL, id_client INT UNSIGNED NOT NULL, event_date DATE NOT NULL, address VARCHAR(255) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, id_contract INT UNSIGNED NULL, payment_status VARCHAR(20) NOT NULL DEFAULT 'pending', status_workflow VARCHAR(32) NOT NULL, payment_split_type TINYINT NOT NULL DEFAULT 2, total_team_needed INT NOT NULL DEFAULT 2, is_archived TINYINT NOT NULL DEFAULT 0) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders_contracts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_owner INT UNSIGNED NOT NULL, title VARCHAR(255) NOT NULL, content TEXT NOT NULL) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders_services (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_owner INT UNSIGNED NOT NULL, name VARCHAR(100) NOT NULL, description TEXT NULL, price DECIMAL(10,2) NOT NULL, is_variable CHAR(3) NOT NULL, is_archived TINYINT NOT NULL DEFAULT 0) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders_services_assigned (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_order INT UNSIGNED NOT NULL, id_service INT UNSIGNED NOT NULL, quantity INT NOT NULL, unit_price DECIMAL(10,2) NOT NULL, description TEXT NULL, subtotal DECIMAL(10,2) NOT NULL, id_owner INT UNSIGNED NOT NULL, is_variable CHAR(3) NOT NULL, variable_price DECIMAL(10,2) NULL) ENGINE=InnoDB");
$pdo->exec(file_get_contents(dirname(__DIR__) . "/db/20261207_waterfront_membership_entitlements.sql"));
$pdo->exec("CREATE TABLE IF NOT EXISTS document_logs (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_order INT UNSIGNED NOT NULL, id_user INT UNSIGNED NOT NULL, doc_type VARCHAR(40) NOT NULL) ENGINE=InnoDB");
$pdo->exec("INSERT INTO vnv_break_members (owner_id,name,email,phone,party_size,companion_name,category,status,consent_at,unsubscribed_at) VALUES (2,'Legacy Mom','qa@example.test','3055550100',2,'Legacy Guest','PARENT','UNSUBSCRIBED',UTC_TIMESTAMP(),UTC_TIMESTAMP())");
$legacyBefore = $pdo->query("SELECT * FROM vnv_break_members")->fetchAll(PDO::FETCH_ASSOC);
$pdo->exec(
    file_get_contents(dirname(__DIR__) . "/db/20261202_waterfront_club.sql"),
);
$assertions = 0;
function ok(bool $pass, string $label): void
{
    global $assertions;
    if (!$pass) {
        throw new RuntimeException($label);
    }
    $assertions++;
}
function refuses(callable $action): bool
{
    try {
        $action();
        return false;
    } catch (DomainException $e) {
        return true;
    }
}
$mail = [];
$db = new App\Repositories\Connection();
$service = new App\Services\WaterfrontClub($db, static function (
    $email,
    $subject,
    $body,
) use (&$mail) {
    $mail[] = [$email, $body];
    return true;
});
$input = [
    "name" => "QA Mom",
    "email" => "qa@example.test",
    "phone" => "3055550100",
    "city" => "Boca Raton",
    "county" => "Palm Beach",
    "social_url" => "https://www.instagram.com/qa",
    "experience" => "mimosa-cruise",
    "message" => "I would love to meet local moms.",
    "consent" => "1",
];
ok(
    App\Services\WaterfrontClub::applicant($input)["email"] ===
        "qa@example.test",
    "valid application parses",
);
foreach (
    [
        "social_url" => "javascript:alert(1)",
        "county" => "Miami-Dade",
        "phone" => "123",
        "experience" => "unknown",
        "consent" => "0",
    ]
    as $field => $value
) {
    ok(
        refuses(
            fn() => App\Services\WaterfrontClub::applicant(
                array_replace($input, [$field => $value]),
            ),
        ),
        "invalid " . $field . " rejected",
    );
}
$service->apply($input);
$service->apply(array_replace($input, ["name" => "Unverified replacement"]));
ok(
    count($mail) === 1 && count($service->applications()) === 1,
    "duplicate submission and mail are limited",
);
preg_match("/verify=([a-f0-9]{64})/", $mail[0][1], $match);
$token = $match[1];
$row = $service->verify($token);
ok(!$row["verified_at"], "email scanner GET does not confirm");
ok(
    refuses(fn() => $service->review((int) $row["id"], "APPROVED", 2)),
    "unconfirmed email cannot be approved",
);
$service->confirm($token);
$service->confirm($token);
ok(
    (int) $pdo->query("SELECT COUNT(*) FROM lead_intake WHERE id_owner=2 AND source='waterfront_club'")->fetchColumn() === 1,
    "verified application creates one idempotent CRM lead",
);
$service->updateApplication($token, [
    "experience" => "morning-terrace",
    "message" => "Please keep me in the loop.",
]);
$lead = $pdo->query("SELECT * FROM lead_intake WHERE id_owner=2 AND source='waterfront_club'")->fetch(PDO::FETCH_ASSOC);
ok(
    $lead["contact_name"] === "QA Mom" &&
    $lead["email"] === "qa@example.test" &&
    $lead["status"] === "NEW" &&
    json_decode($lead["payload_json"], true)["experience"] === "morning-terrace",
    "CRM lead retains contact and updated interests",
);
$pdo->exec("UPDATE lead_intake SET status='ARCHIVED' WHERE id=" . (int) $lead["id"]);
$service->updateApplication($token, ["experience" => "mimosa-cruise", "message" => "A new preference"]);
ok(
    $pdo->query("SELECT status FROM lead_intake WHERE id=" . (int) $lead["id"])->fetchColumn() === "ARCHIVED" &&
    (int) $pdo->query("SELECT COUNT(*) FROM lead_intake WHERE id_owner=2 AND source='waterfront_club'")->fetchColumn() === 1,
    "archived CRM lead is not reopened or duplicated",
);
$service->updateApplication($token, [
    "experience" => "morning-terrace",
    "message" => "Please keep me in the loop.",
]);
ok(refuses(fn() => $service->review((int) $row["id"], "APPROVED", 2)), 'legacy email proof alone cannot approve an unlinked VNV account');
$user = new App\Entity\User(
    45, "QA", "Mom", "qa@example.test", "unused", null, 1, null, 5,
    null, 2, [], 0, "FREE", "1",
);
ok($service->member($user) === null, "restored unverified account cannot read member data");
$_SESSION["vnv_credentials_verified_for"] = 45;
ok($service->applicationForUser($user) === null, 'account with a matching unverified email cannot read the legacy application');
$pdo->exec("INSERT INTO users (id,id_owner,level,email) VALUES (45,2,5,'qa@example.test'),(46,2,5,'other@example.test')");
$service->applyFromAccount($user, $input);
ok($service->pendingVerificationForUser($user), 'legacy application awaits a fresh account-binding email proof');
preg_match('/verify=([a-f0-9]{64})/', $mail[array_key_last($mail)][1], $claimMatch);
$service->confirm($claimMatch[1]);
ok((int)$service->applicationForUser($user)["vnv_user_id"] === 45, 'email proof binds the legacy application to the exact VNV account');
$service->review((int) $row["id"], "APPROVED", 2);
ok(
    $pdo->query("SELECT * FROM vnv_break_members")->fetchAll(PDO::FETCH_ASSOC) === $legacyBefore,
    "new approval preserves legacy unsubscribe, companion and history exactly",
);
ok($pdo->query("SELECT status FROM vnv_waterfront_applications")->fetchColumn() === 'APPROVED', 'new membership approval is independent');
ok(
    $pdo
        ->query("SELECT experience FROM vnv_waterfront_applications")
        ->fetchColumn() === "morning-terrace",
    "interest updated with inbox proof",
);
ok($service->member($user) === null, "approval alone never grants paid membership");
$pdo->exec("INSERT INTO orders_contracts (id_owner,title,content) VALUES (2,'Annual agreement','Membership agreement approved for QA'),(3,'Other tenant agreement','Do not use')");
ok(refuses(fn() => $service->createMembershipOrder((int) $row["id"], 2, '100.00', 2)), 'another tenant contract is rejected');
ok(refuses(fn() => $service->createMembershipOrder((int) $row["id"], 1, '0', 2)), 'missing annual fee is rejected');
$orderId = $service->createMembershipOrder((int) $row["id"], 1, '100.00', 2);
ok((int)$pdo->query("SELECT is_archived FROM orders WHERE id=$orderId")->fetchColumn() === 1 &&
   (int)$pdo->query("SELECT is_waterfront_membership FROM orders WHERE id=$orderId")->fetchColumn() === 1,
   'membership order is explicitly marked and excluded from event execution');
ok((float)$pdo->query("SELECT unit_price FROM orders_services_assigned WHERE id_order=$orderId")->fetchColumn() === 100.00,
   'private annual fee is stored in the VNV order line');
ok(refuses(fn() => $service->createMembershipOrder((int) $row["id"], 1, '100.00', 2)), 'duplicate membership order is blocked');
$service->sendWelcome((int) $row["id"], 'QA membership invitation', 'Please review the disposable QA membership agreement.');
$service->sendWelcome((int) $row["id"], 'QA membership invitation', 'Please review the disposable QA membership agreement.');
ok(count($mail) === 3 && str_contains($mail[2][1], "/order-access?token="), "private order invitation is idempotent");
ok(refuses(fn() => $service->sendWelcome((int) $row["id"], 'Short', 'No')), 'unapproved short invitation copy is rejected');
ok(refuses(fn() => $service->activateMembership((int) $row["id"], 2, date("Y-m-d"))), "unpaid membership cannot activate");
$pdo->exec("UPDATE orders SET status_workflow='INVOICE_PAID' WHERE id=$orderId");
ok(refuses(fn() => $service->activateMembership((int) $row["id"], 2, date("Y-m-d"))), "unsigned membership cannot activate");
$pdo->exec("INSERT INTO document_logs (id_order,id_user,doc_type) VALUES ($orderId,45,'contract_signed')");
$service->activateMembership((int) $row["id"], 2, (new DateTimeImmutable("yesterday"))->format("Y-m-d"));
ok(
    $service->member($user)["email"] === "qa@example.test",
    "approved email owner can open paid membership",
);
$sameEmailWrongId = new App\Entity\User(
    46, "Other", "Account", "qa@example.test", "unused", null, 1, null, 5,
    null, 2, [], 0, "FREE", "1",
);
$_SESSION["vnv_credentials_verified_for"] = 46;
ok($service->member($sameEmailWrongId) === null, 'membership cannot be read by another account with the same email');
$_SESSION["vnv_credentials_verified_for"] = 45;
$service->updateProfile($user, [
    "biography" => "A short bio",
    "interests" => "Cooking, yoga",
]);
ok($service->member($user)["biography"] === "A short bio", "profile is saved");
$testDay = (new DateTimeImmutable("third wednesday of january next year"))->format("Y-m-d");
$when = $testDay . "T10:00";
$eventInput = [
    "title" => "QA Saint Patrick Palace launch brunch",
    "location" => "Saint Patrick Palace (test only)",
    "price" => "0.00",
    "starts_at" => $when,
    "ends_at" => $testDay . "T13:00",
    "status" => "PUBLISHED",
    "experience" => "morning-terrace",
];
$event = $service->saveEvent($eventInput);
ok(
    count($service->memberEvents($user)) === 1,
    "active member sees three-hour test brunch",
);
$legacy = (new App\Services\BreakClubService($db))->saveEvent([
    "title" => "Legacy event",
    "location" => "Other venue",
    "price" => "25",
    "starts_at" => $when,
    "status" => "PUBLISHED",
]);
ok(
    count($service->memberEvents($user)) === 1,
    "legacy event is excluded from club feed",
);
ok(
    refuses(
        fn() => $service->saveEvent(array_replace($eventInput, ['event_id' => 99999])),
    ),
    "club cannot edit unrelated event",
);
ok(
    $pdo->query("SELECT title FROM vnv_break_events")->fetchColumn() === 'Legacy event',
    "club saves never alter legacy event records",
);
$service->saveEvent(array_replace($eventInput, ['event_id' => $event, 'status' => 'DRAFT']));
ok(!$service->memberEvents($user), 'draft event is hidden from members');
$service->saveEvent(array_replace($eventInput, ['event_id' => $event, 'status' => 'PUBLISHED']));
$service->suspendMembership((int) $row["id"], 2, "Violation of club participation rules");
ok($service->member($user) === null, "suspension immediately revokes club access");
ok((int)$pdo->query("SELECT COUNT(*) FROM vnv_waterfront_membership_audit WHERE application_id=" . (int)$row["id"])->fetchColumn() === 3, "order, activation and suspension are audited");
$_ENV["SITE_BUSINESS_USER_ID"] = "3";
$other = new App\Services\WaterfrontClub();
ok(
    !$other->applications() &&
        !$other->member($user) &&
        refuses(fn() => $other->review((int) $row["id"], "APPROVED", 3)) &&
        refuses(fn() => $other->saveEvent(array_replace($eventInput, ['event_id' => $event]))),
    "owner isolation",
);
$_ENV["SITE_BUSINESS_USER_ID"] = "2";
$failed = new App\Services\WaterfrontClub(null, static fn() => false);
ok(
    refuses(
        fn() => $failed->apply(
            array_replace($input, ["email" => "retry@example.test"]),
        ),
    ),
    "mail failure returns actionable error",
);
ok(
    count($service->applications()) === 2,
    "mail failure preserves pending application",
);
$privateUser = new App\Entity\User(
    46, "Private", "Member", "other@example.test", "unused", null, 1, null, 5,
    null, 2, [], 0, "FREE", "1",
);
$_SESSION["vnv_credentials_verified_for"] = 46;
$service->applyFromAccount($privateUser, array_replace($input, [
    "name" => "Spoofed name", "email" => "spoofed@example.test",
]));
$privateApplication = $pdo->query("SELECT name,email,verified_at FROM vnv_waterfront_applications WHERE email='other@example.test'")->fetch(PDO::FETCH_ASSOC);
ok(
    $privateApplication["name"] === "Private Member" &&
    $privateApplication["verified_at"] === null &&
    (int) $pdo->query("SELECT COUNT(*) FROM lead_intake WHERE id_owner=2 AND email='other@example.test' AND source='waterfront_club'")->fetchColumn() === 0,
    "signed-in application uses the account identity but does not assume email ownership",
);
ok($service->applicationForUser($privateUser) === null && $service->pendingVerificationForUser($privateUser), 'unverified application details stay private');
$privateMail = $mail[array_key_last($mail)][1];
preg_match('/verify=([a-f0-9]{64})/', $privateMail, $privateMatch);
ok(isset($privateMatch[1]), 'signed-in application sends a confirmation to the account email');
$service->confirm($privateMatch[1]);
ok(
    $pdo->query("SELECT verified_at FROM vnv_waterfront_applications WHERE email='other@example.test'")->fetchColumn() !== null &&
    (int) $pdo->query("SELECT COUNT(*) FROM lead_intake WHERE id_owner=2 AND email='other@example.test' AND source='waterfront_club'")->fetchColumn() === 1,
    'email proof unlocks review and creates one CRM lead',
);
echo "$assertions Waterfront state, authorization, idempotency and event-isolation checks passed.\n";
