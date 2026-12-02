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
$_SESSION = [];
$pdo = new PDO($dsn);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(
    file_get_contents(dirname(__DIR__) . "/db/20261125_vnv_break_club.sql"),
);
$pdo->exec(
    file_get_contents(dirname(__DIR__) . "/db/20261202_waterfront_club.sql"),
);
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
$service->updateApplication($token, [
    "experience" => "morning-terrace",
    "message" => "Please keep me in the loop.",
]);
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
$service->sendWelcome((int) $row["id"]);
$service->sendWelcome((int) $row["id"]);
ok(count($mail) === 2, "welcome retry is idempotent");
$user = new App\Entity\User(
    45,
    "QA",
    "Mom",
    "qa@example.test",
    "unused",
    null,
    1,
    null,
    5,
    null,
    2,
    [],
    0,
    "FREE",
    "1",
);
ok(
    $service->member($user) === null,
    "restored unverified account cannot read member data",
);
$_SESSION["vnv_credentials_verified_for"] = 45;
ok(
    $service->member($user)["email"] === "qa@example.test",
    "approved email owner can open free membership",
);
$service->updateProfile($user, [
    "biography" => "A short bio",
    "interests" => "Cooking, yoga",
]);
ok($service->member($user)["biography"] === "A short bio", "profile is saved");
$when = (new DateTimeImmutable("tomorrow"))->format("Y-m-d") . "T10:00";
$eventInput = [
    "title" => "QA members morning",
    "location" => "QA venue",
    "price" => "35.00",
    "starts_at" => $when,
    "status" => "PUBLISHED",
    "experience" => "morning-terrace",
];
$event = $service->saveEvent($eventInput);
ok(
    count($service->memberEvents($user)) === 1,
    "approved member sees club event",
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
echo "$assertions Waterfront state, authorization, idempotency and event-isolation checks passed.\n";
