<?php

namespace App\Services;

use App\Entity\User;
use App\Repositories\Connection;
use App\Repositories\LeadIntakeRepository;
use App\Utils\SiteContext;
use DomainException;

final class WaterfrontClub
{
    public const NAME = "The Waterfront Mom Club";
    public const PATH = "vnv-events-productions/the-waterfront-mom-club";
    public const ADMIN = "panel/event-productions/waterfront";
    public const MEMBER = "panel/waterfront";
    public static function launched(): bool
    {
        return true; // Public replacement approved by Jonathan on December 2, 2026.
    }
    private Connection $db;
    private int $owner;
    private \Closure $send;

    public function __construct(?Connection $db = null, ?\Closure $send = null)
    {
        if (SiteContext::siteKey() !== "vnvevents") {
            throw new DomainException("This club is unavailable on this site.");
        }
        $this->db = $db ?? new Connection();
        $this->owner = SiteContext::businessOwnerId();
        $this->send =
            $send ??
            fn($email, $subject, $body) => (new EmailService(
                $this->owner,
            ))->sendSimpleEmail($email, $subject, $body, false);
    }

    public static function url(): string
    {
        $base = trim((string) ($_ENV["WATERFRONT_PUBLIC_URL"] ?? ""));
        return $base !== ""
            ? rtrim($base, "/")
            : "https://waterfront.vnvevents.com";
    }

    private function query(string $sql, array $params): void
    {
        $this->db->query($sql);
        foreach ($params as $key => $value) {
            $this->db->bind(":" . $key, $value);
        }
    }

    private function one(string $sql, array $params): ?array
    {
        $this->query($sql, $params);
        $row = $this->db->fetchOne();
        return $row ? (array) $row : null;
    }

    private function write(string $sql, array $params): void
    {
        $this->query($sql, $params);
        $this->db->execute();
    }

    public static function text(array $input, string $key, int $max): string
    {
        $value = $input[$key] ?? "";
        if (
            !is_string($value) ||
            mb_strlen($value) > $max ||
            preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value)
        ) {
            throw new DomainException(
                "Please check the " . str_replace("_", " ", $key) . " field.",
            );
        }
        return trim($value);
    }

    public static function applicant(array $input): array
    {
        $data = [];
        foreach (
            [
                "name" => 150,
                "email" => 190,
                "phone" => 32,
                "city" => 120,
                "county" => 40,
                "social_url" => 500,
                "experience" => 60,
                "message" => 3000,
            ]
            as $key => $max
        ) {
            $data[$key] = self::text($input, $key, $max);
        }
        $data["email"] = strtolower($data["email"]);
        if (
            !$data["name"] ||
            !filter_var($data["email"], FILTER_VALIDATE_EMAIL) ||
            !preg_match('/^[+0-9() .-]+$/D', $data["phone"]) ||
            !preg_match(
                '/^\d{7,15}$/D',
                preg_replace("/\D/", "", $data["phone"]),
            )
        ) {
            throw new DomainException(
                "Please enter your name, email and a valid phone number.",
            );
        }
        if (
            !$data["city"] ||
            !in_array($data["county"], ["Broward", "Palm Beach"], true)
        ) {
            throw new DomainException(
                "Please select your county and enter your city. Membership is for mothers in Broward and Palm Beach County.",
            );
        }
        $host = strtolower(
            (string) parse_url($data["social_url"], PHP_URL_HOST),
        );
        if (
            !filter_var($data["social_url"], FILTER_VALIDATE_URL) ||
            parse_url($data["social_url"], PHP_URL_SCHEME) !== "https" ||
            !in_array(
                preg_replace("/^www\./", "", $host),
                [
                    "instagram.com",
                    "facebook.com",
                    "linkedin.com",
                    "tiktok.com",
                    "threads.net",
                    "threads.com",
                ],
                true,
            ) ||
            parse_url($data["social_url"], PHP_URL_USER) !== null ||
            parse_url($data["social_url"], PHP_URL_PASS) !== null
        ) {
            throw new DomainException(
                "Please add an HTTPS link to your Instagram, Facebook, LinkedIn, TikTok or Threads profile.",
            );
        }
        if (!isset(WaterfrontExperiences::all()[$data["experience"]])) {
            throw new DomainException("Please choose an experience.");
        }
        if (($input["consent"] ?? "") !== "1") {
            throw new DomainException(
                "Please agree to be contacted about your application.",
            );
        }
        return $data;
    }

    public function apply(array $input): void
    {
        $data = self::applicant($input);
        $token = bin2hex(random_bytes(32));
        $source = preg_replace(
            "/[^a-zA-Z0-9_.-]/",
            "",
            self::text($input, "utm_source", 100),
        );
        $campaign = preg_replace(
            "/[^a-zA-Z0-9_.-]/",
            "",
            self::text($input, "utm_campaign", 100),
        );
        $this->db->beginTransaction();
        try {
            $this->write(
                "INSERT INTO vnv_waterfront_applications (owner_id,email,name,phone,city,county,social_url,experience,message,consent_at,source,utm_campaign) VALUES (:owner,:email,:name,:phone,:city,:county,:social_url,:experience,:message,UTC_TIMESTAMP(),:source,:campaign) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",
                $data + [
                    "owner" => $this->owner,
                    "source" => $source,
                    "campaign" => $campaign,
                ],
            );
            $row = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE owner_id=:owner AND email=:email FOR UPDATE",
                ["owner" => $this->owner, "email" => $data["email"]],
            );
            if (
                $row["verification_expires_at"] &&
                strtotime($row["verification_expires_at"] . " UTC") >
                    time() + 82800
            ) {
                $this->db->commit();
                return;
            }
            // Applicant edits are staged behind inbox proof. Verified member details never
            // change solely because someone knows the member's email address.
            if ($row["verified_at"] === null && $row["status"] === "APPLIED") {
                $this->write(
                    "UPDATE vnv_waterfront_applications SET name=:name,phone=:phone,city=:city,county=:county,social_url=:social_url,experience=:experience,message=:message,consent_at=UTC_TIMESTAMP() WHERE owner_id=:owner AND email=:email",
                    $data + ["owner" => $this->owner],
                );
            }
            $this->write(
                "UPDATE vnv_waterfront_applications SET verification_hash=:hash,verification_expires_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY) WHERE id=:id AND owner_id=:owner",
                [
                    "hash" => hash("sha256", $token),
                    "id" => $row["id"],
                    "owner" => $this->owner,
                ],
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $link = self::url() . "?verify=" . $token;
        try {
            $sent = ($this->send)(
                $data["email"],
                "Your Waterfront Mom Club application",
                "Thank you for your interest in The Waterfront Mom Club. Confirm your email using this link to send your application to our team for review.\n\n$link\n\nMembership is by application and has a private annual fee. Approval does not activate membership; if approved, our team will send your agreement and secure payment link. Experiences may have separate admission prices. This link expires in 24 hours.",
            );
            if (!$sent) {
                throw new \RuntimeException("Confirmation delivery failed.");
            }
        } catch (\Throwable $e) {
            $this->write(
                "UPDATE vnv_waterfront_applications SET verification_expires_at=NULL WHERE owner_id=:owner AND email=:email AND verification_hash=:hash",
                [
                    "owner" => $this->owner,
                    "email" => $data["email"],
                    "hash" => hash("sha256", $token),
                ],
            );
            throw new DomainException(
                "We saved your interest but could not send the confirmation. Please try again shortly.",
            );
        }
    }

    public function applyFromAccount(User $user, array $input): void
    {
        if ($user->getLevel() !== 5 || (int) $user->getOwner() !== $this->owner ||
            !BreakClubService::hasVerifiedLogin($user)) {
            throw new DomainException("Sign in to your VNV client account first.");
        }
        $data = self::applicant(array_replace($input, [
            "name" => trim($user->getName() . " " . $user->getLastname()),
            "email" => $user->getEmail(),
        ]));
        if ($data["email"] !== strtolower(trim($user->getEmail()))) {
            throw new DomainException("Use the email on your signed-in account.");
        }
        $verificationToken = null;
        $this->db->beginTransaction();
        try {
            $this->write(
                "INSERT INTO vnv_waterfront_applications (owner_id,email,name,phone,city,county,social_url,experience,message,consent_at,source,verification_user_id) VALUES (:owner,:email,:name,:phone,:city,:county,:social_url,:experience,:message,UTC_TIMESTAMP(),'vnv_account',:user) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",
                $data + ["owner" => $this->owner, "user" => (int) $user->getId()],
            );
            $application = $this->one(
                "SELECT id,status,source,verified_at,vnv_user_id,verification_user_id,verification_expires_at FROM vnv_waterfront_applications WHERE owner_id=:owner AND email=:email FOR UPDATE",
                ["owner" => $this->owner, "email" => $data["email"]],
            );
            if ($application["vnv_user_id"] && (int) $application["vnv_user_id"] !== (int) $user->getId()) {
                throw new DomainException("This application is linked to another VNV account.");
            }
            if ($application["status"] === "APPLIED" &&
                ($application["source"] === "vnv_account" || (int) $application["vnv_user_id"] === (int) $user->getId())) {
                $this->write(
                    "UPDATE vnv_waterfront_applications SET name=:name,phone=:phone,city=:city,county=:county,social_url=:social_url,experience=:experience,message=:message,consent_at=UTC_TIMESTAMP(),source='vnv_account' WHERE id=:id AND owner_id=:owner",
                    [
                        "name" => $data["name"], "phone" => $data["phone"],
                        "city" => $data["city"], "county" => $data["county"],
                        "social_url" => $data["social_url"], "experience" => $data["experience"],
                        "message" => $data["message"], "id" => $application["id"], "owner" => $this->owner,
                    ],
                );
            }
            if (!$application["vnv_user_id"] &&
                (!$application["verification_expires_at"] ||
                    (int) $application["verification_user_id"] !== (int) $user->getId() ||
                    strtotime($application["verification_expires_at"] . " UTC") <= time() + 86100)) {
                $verificationToken = bin2hex(random_bytes(32));
                $this->write(
                    "UPDATE vnv_waterfront_applications SET verification_hash=:hash,verification_expires_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 DAY),verification_user_id=:user WHERE id=:id AND owner_id=:owner",
                    ["hash" => hash("sha256", $verificationToken), "id" => $application["id"], "owner" => $this->owner, "user" => (int) $user->getId()],
                );
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        if ($verificationToken !== null) {
            $link = self::url() . "?verify=" . $verificationToken;
            try {
                $sent = ($this->send)(
                    $data["email"],
                    "Your Waterfront Mom Club application",
                    "Thank you for your interest in The Waterfront Mom Club. Confirm your email using this link to send your application to our team for review.\n\n$link\n\nMembership is by application and has a private annual fee. Approval does not activate membership; if approved, our team will send your agreement and secure payment link. Experiences may have separate admission prices. This link expires in 24 hours.",
                );
                if (!$sent) {
                    throw new \RuntimeException("Confirmation delivery failed.");
                }
            } catch (\Throwable $e) {
                $this->write(
                    "UPDATE vnv_waterfront_applications SET verification_expires_at=NULL WHERE id=:id AND owner_id=:owner AND verification_hash=:hash",
                    ["id" => $application["id"], "owner" => $this->owner, "hash" => hash("sha256", $verificationToken)],
                );
                throw new DomainException("We saved your request but could not send the confirmation. Please try again shortly.");
            }
        } elseif ($application["verified_at"] && (int) $application["vnv_user_id"] === (int) $user->getId()) {
            $this->syncLead((int) $application["id"]);
        }
    }

    public function applicationForUser(User $user): ?array
    {
        if ($user->getLevel() !== 5 || (int) $user->getOwner() !== $this->owner ||
            !BreakClubService::hasVerifiedLogin($user)) {
            return null;
        }
        return $this->one(
            "SELECT * FROM vnv_waterfront_applications WHERE owner_id=:owner AND email=:email AND vnv_user_id=:user AND verified_at IS NOT NULL",
            ["owner" => $this->owner, "email" => strtolower(trim($user->getEmail())), "user" => (int) $user->getId()],
        );
    }

    public function pendingVerificationForUser(User $user): bool
    {
        if ($user->getLevel() !== 5 || (int) $user->getOwner() !== $this->owner ||
            !BreakClubService::hasVerifiedLogin($user)) {
            return false;
        }
        return $this->one(
            "SELECT id FROM vnv_waterfront_applications WHERE owner_id=:owner AND email=:email AND status IN ('APPLIED','APPROVED') AND vnv_user_id IS NULL AND verification_user_id=:user LIMIT 1",
            ["owner" => $this->owner, "email" => strtolower(trim($user->getEmail())), "user" => (int) $user->getId()],
        ) !== null;
    }

    public function resendVerificationForUser(User $user): void
    {
        if (!$this->pendingVerificationForUser($user)) {
            throw new DomainException("No pending application was found for this account.");
        }
        $application = $this->one(
            "SELECT phone,city,county,social_url,experience,message FROM vnv_waterfront_applications WHERE owner_id=:owner AND email=:email AND status IN ('APPLIED','APPROVED') AND vnv_user_id IS NULL AND verification_user_id=:user LIMIT 1",
            ["owner" => $this->owner, "email" => strtolower(trim($user->getEmail())), "user" => (int) $user->getId()],
        );
        if (!$application) {
            throw new DomainException("No pending application was found for this account.");
        }
        $this->applyFromAccount($user, $application + ["consent" => "1"]);
    }

    public function verify(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw new DomainException("This application link is invalid.");
        }
        $row = $this->one(
            "SELECT * FROM vnv_waterfront_applications WHERE owner_id=:owner AND verification_hash=:hash AND verification_expires_at>UTC_TIMESTAMP()",
            ["owner" => $this->owner, "hash" => hash("sha256", $token)],
        );
        if (!$row) {
            throw new DomainException(
                "This link has expired. Sign in to your VNV account and request a new confirmation.",
            );
        }
        return $row;
    }

    public function confirm(string $token): void
    {
        $row = $this->verify($token);
        $this->write(
            "UPDATE vnv_waterfront_applications SET verified_at=COALESCE(verified_at,UTC_TIMESTAMP()),vnv_user_id=COALESCE(vnv_user_id,verification_user_id) WHERE id=:id AND owner_id=:owner",
            ["id" => $row["id"], "owner" => $this->owner],
        );
        $this->syncLead((int) $row["id"]);
    }

    public function updateApplication(string $token, array $input): void
    {
        $row = $this->verify($token);
        if (!$row["verified_at"] || $row["status"] === "WITHDRAWN") {
            throw new DomainException(
                "Confirm your email before updating your interests.",
            );
        }
        $experience = self::text($input, "experience", 60);
        if (!isset(WaterfrontExperiences::all()[$experience])) {
            throw new DomainException("Choose an experience.");
        }
        $this->write(
            "UPDATE vnv_waterfront_applications SET experience=:experience,message=:message WHERE owner_id=:owner AND id=:id",
            [
                "experience" => $experience,
                "message" => self::text($input, "message", 3000),
                "owner" => $this->owner,
                "id" => $row["id"],
            ],
        );
        $this->syncLead((int) $row["id"]);
    }

    private function syncLead(int $applicationId): void
    {
        try {
            $application = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner AND verified_at IS NOT NULL",
                ["id" => $applicationId, "owner" => $this->owner],
            );
            if (!$application) {
                return;
            }

            $externalId = "waterfront-application-" . $applicationId;
            $this->query(
                "SELECT id,status FROM lead_intake WHERE id_owner=:owner AND source=:source AND external_id=:external LIMIT 1",
                ["owner" => $this->owner, "source" => "waterfront_club", "external" => $externalId],
            );
            $existing = $this->db->fetchOne();
            $lead = [
                "contact_name" => $application["name"],
                "email" => $application["email"],
                "phone" => $application["phone"],
                "service_requested" => "Waterfront Mom Club membership",
                "availability_status" => "NEEDS_MANUAL_REVIEW",
                "payload_json" => json_encode([
                    "application_id" => $applicationId,
                    "city" => $application["city"],
                    "county" => $application["county"],
                    "experience" => $application["experience"],
                    "message" => $application["message"],
                    "social_url" => $application["social_url"],
                    "consent_at" => $application["consent_at"],
                    "verified_at" => $application["verified_at"],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ];
            $repository = new LeadIntakeRepository($this->db);
            if ($existing) {
                if (($existing->status ?? "") !== "ARCHIVED") {
                    $repository->update($this->owner, (int) $existing->id, $lead);
                }
                return;
            }
            $repository->upsert($this->owner, $lead + [
                "source" => "waterfront_club",
                "external_id" => $externalId,
                "channel" => "website",
                "setup_minutes" => 0,
                "status" => "NEW",
            ]);
        } catch (\Throwable $error) {
            // Confirmation remains valid even if the CRM is temporarily unavailable.
            error_log("Waterfront CRM sync: " . get_class($error));
        }
    }

    public function review(int $id, string $decision, int $staff): void
    {
        if (
            !in_array($decision, ["APPROVED", "DECLINED"], true) ||
            $staff < 1
        ) {
            throw new DomainException("Choose a review decision.");
        }
        $this->db->beginTransaction();
        try {
            $row = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner FOR UPDATE",
                ["id" => $id, "owner" => $this->owner],
            );
            if (!$row || !$row["verified_at"] || !$row["vnv_user_id"] || $row["status"] !== "APPLIED") {
                throw new DomainException(
                    "Choose an email-confirmed application linked to a VNV client account and awaiting review.",
                );
            }
            // Approval belongs only to the new club. Preserve every legacy
            // membership status, unsubscribe preference and companion unchanged.
            $memberId = $row["member_id"];
            $this->write(
                "UPDATE vnv_waterfront_applications SET status=:status,member_id=:member,reviewed_by=:staff,reviewed_at=UTC_TIMESTAMP() WHERE id=:id AND owner_id=:owner",
                [
                    "status" => $decision,
                    "member" => $memberId,
                    "staff" => $staff,
                    "id" => $id,
                    "owner" => $this->owner,
                ],
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function applications(): array
    {
        $this->query(
            "SELECT * FROM vnv_waterfront_applications WHERE owner_id=:owner ORDER BY created_at DESC LIMIT 300",
            ["owner" => $this->owner],
        );
        return array_map(static fn($r) => (array) $r, $this->db->fetchAll());
    }

    public function membershipContracts(): array
    {
        $this->query(
            "SELECT id,title FROM orders_contracts WHERE id_owner=:owner AND TRIM(content)<>'' ORDER BY id DESC",
            ["owner" => $this->owner],
        );
        return array_map(static fn($row) => (array) $row, $this->db->fetchAll());
    }

    public function createMembershipOrder(int $applicationId, int $contractId, string $annualFee, int $staff): int
    {
        if ($applicationId < 1 || $contractId < 1 || $staff < 1 ||
            !preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $annualFee) ||
            (float) $annualFee <= 0) {
            throw new DomainException("Choose a reviewed applicant, annual fee and signed-off contract.");
        }
        $fee = number_format((float) $annualFee, 2, '.', '');
        $this->db->beginTransaction();
        try {
            $application = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner FOR UPDATE",
                ["id" => $applicationId, "owner" => $this->owner],
            );
            if (!$application || $application["status"] !== "APPROVED" || !$application["verified_at"] || !$application["vnv_user_id"] ||
                !empty($application["membership_order_id"])) {
                throw new DomainException("Choose an approved application without an existing membership order.");
            }
            $client = $this->one(
                "SELECT id FROM users WHERE id=:user AND id_owner=:owner AND level=5 AND LOWER(email)=:email AND is_active=1 LIMIT 1",
                ["user" => (int) $application["vnv_user_id"], "owner" => $this->owner, "email" => strtolower(trim($application["email"]))],
            );
            $contract = $this->one(
                "SELECT id FROM orders_contracts WHERE id=:id AND id_owner=:owner AND TRIM(content)<>'' LIMIT 1",
                ["id" => $contractId, "owner" => $this->owner],
            );
            if (!$client || !$contract) {
                throw new DomainException("The applicant needs an active VNV client account and a Waterfront membership contract owned by VNV.");
            }
            $service = $this->one(
                "SELECT id FROM orders_services WHERE id_owner=:owner AND name='Waterfront Mom Club Annual Membership' AND is_variable='YES' AND is_archived=0 LIMIT 1",
                ["owner" => $this->owner],
            );
            if (!$service) {
                $this->write(
                    "INSERT INTO orders_services (id_owner,name,description,price,is_variable,is_archived) VALUES (:owner,'Waterfront Mom Club Annual Membership','Private annual membership',0,'YES',0)",
                    ["owner" => $this->owner],
                );
                $service = ["id" => (int) $this->db->lastId()];
            }
            $this->write(
                "INSERT INTO orders (id_user,id_owner,id_client,event_date,address,start_time,end_time,id_contract,payment_status,status_workflow,payment_split_type,total_team_needed,is_archived,is_waterfront_membership) VALUES (:staff,:owner,:client,CURDATE(),'Waterfront Mom Club membership','00:00:00','00:00:00',:contract,'pending','INVOICE_DRAFT',1,0,1,1)",
                ["staff" => $staff, "owner" => $this->owner, "client" => (int) $client["id"], "contract" => $contractId],
            );
            $orderId = (int) $this->db->lastId();
            $this->write(
                "INSERT INTO orders_services_assigned (id_order,id_service,quantity,unit_price,description,subtotal,id_owner,is_variable,variable_price) VALUES (:order,:service,1,:price,'One-year Waterfront Mom Club membership',:subtotal,:owner,'YES',:variable_price)",
                ["order" => $orderId, "service" => (int) $service["id"], "price" => $fee,
                 "subtotal" => $fee, "owner" => $this->owner, "variable_price" => $fee],
            );
            $this->write(
                "UPDATE vnv_waterfront_applications SET membership_order_id=:order WHERE id=:id AND owner_id=:owner",
                ["order" => $orderId, "id" => $applicationId, "owner" => $this->owner],
            );
            $this->audit($applicationId, $staff, "ORDER_CREATED", null, $orderId);
            $this->db->commit();
            return $orderId;
        } catch (\Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    public function membershipLink(int $applicationId): string
    {
        $application = $this->one(
            "SELECT email,vnv_user_id,membership_order_id FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner AND status='APPROVED'",
            ["id" => $applicationId, "owner" => $this->owner],
        );
        $orderId = (int) ($application["membership_order_id"] ?? 0);
        $order = $orderId > 0 ? $this->membershipOrder($orderId) : null;
        if (!$application || !$order || (int) $application["vnv_user_id"] !== (int) $order["id_client"] ||
            strtolower(trim($order["client_email"])) !== strtolower(trim($application["email"]))) {
            throw new DomainException("Attach a matching membership order first.");
        }
        return self::orderAccessUrl($orderId, (int) $order["id_client"]);
    }

    private function membershipOrder(int $orderId): ?array
    {
        return $this->one(
            "SELECT o.id,o.id_client,o.id_contract,o.status_workflow,u.email AS client_email
             FROM orders o JOIN users u ON u.id=o.id_client AND u.id_owner=o.id_owner
             WHERE o.id=:id AND o.id_owner=:owner AND o.is_archived=1 AND o.is_waterfront_membership=1 AND u.level=5 LIMIT 1",
            ["id" => $orderId, "owner" => $this->owner],
        );
    }

    public function attachMembershipOrder(int $applicationId, int $orderId, int $staff): void
    {
        if ($applicationId < 1 || $orderId < 1 || $staff < 1) {
            throw new DomainException("Choose an application and a membership order.");
        }
        $this->db->beginTransaction();
        try {
            $application = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner FOR UPDATE",
                ["id" => $applicationId, "owner" => $this->owner],
            );
            $order = $application ? $this->membershipOrder($orderId) : null;
            if (!$application || $application["status"] !== "APPROVED" || !$application["verified_at"] ||
                (int) $application["vnv_user_id"] !== (int) ($order["id_client"] ?? 0) ||
                !$order || strtolower(trim($order["client_email"])) !== strtolower(trim($application["email"])) ||
                (int) $order["id_contract"] < 1 ||
                !in_array($order["status_workflow"], ["INVOICE_DRAFT", "INVOICE_READY", "INVOICE_PARTIAL", "INVOICE_PAID"], true)) {
                throw new DomainException("Use an approved application and a VNV order for the same client with a contract attached.");
            }
            $duplicate = $this->one(
                "SELECT id FROM vnv_waterfront_applications WHERE owner_id=:owner AND membership_order_id=:order AND id<>:id LIMIT 1",
                ["owner" => $this->owner, "order" => $orderId, "id" => $applicationId],
            );
            if ($duplicate || (!empty($application["membership_order_id"]) && (int) $application["membership_order_id"] !== $orderId)) {
                throw new DomainException("This membership already has a different order, or this order belongs to another application.");
            }
            $this->write(
                "UPDATE vnv_waterfront_applications SET membership_order_id=:order WHERE id=:id AND owner_id=:owner",
                ["order" => $orderId, "id" => $applicationId, "owner" => $this->owner],
            );
            $this->audit($applicationId, $staff, "ORDER_LINKED", null, $orderId);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function audit(int $applicationId, int $staff, string $action, ?string $reason, ?int $orderId): void
    {
        $this->write(
            "INSERT INTO vnv_waterfront_membership_audit (owner_id,application_id,actor_id,action,reason,order_id) VALUES (:owner,:application,:staff,:action,:reason,:order)",
            ["owner" => $this->owner, "application" => $applicationId, "staff" => $staff,
             "action" => $action, "reason" => $reason, "order" => $orderId],
        );
    }

    private static function orderAccessUrl(int $orderId, int $clientId): string
    {
        $secret = (string) ($_ENV["VNV_SECRET_KEY"] ?? "");
        if (strlen($secret) < 32) {
            throw new \RuntimeException("VNV order link signing is not configured.");
        }
        $payload = ["order_id" => $orderId, "user_id" => $clientId, "exp" => time() + 86400 * 30];
        $payload["hash"] = hash_hmac("sha256", json_encode($payload), $secret);
        return rtrim(SiteContext::publicBaseUrl(), "/") . "/order-access?token=" . rawurlencode(base64_encode(json_encode($payload)));
    }

    public function sendWelcome(int $id, string $subject, string $message): void
    {
        $subject = self::text(["subject" => $subject], "subject", 180);
        $message = self::text(["message" => $message], "message", 3000);
        if (mb_strlen($subject) < 8 || mb_strlen($message) < 20) {
            throw new DomainException("Enter the approved email subject and message before sending.");
        }
        $this->db->beginTransaction();
        try {
            $row = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner AND status='APPROVED' FOR UPDATE",
                ["id" => $id, "owner" => $this->owner],
            );
            if (!$row) {
                throw new DomainException("Choose an approved membership.");
            }
            if ($row["welcome_sent_at"]) {
                $this->db->commit();
                return;
            }
            $orderId = (int) ($row["membership_order_id"] ?? 0);
            $order = $orderId > 0 ? $this->membershipOrder($orderId) : null;
            if (!$order || (int) $row["vnv_user_id"] !== (int) $order["id_client"] ||
                strtolower(trim($order["client_email"])) !== strtolower(trim($row["email"])) ||
                (int) $order["id_contract"] < 1) {
                throw new DomainException("Attach a contract-backed membership order for this client before sending an invitation.");
            }
            $url = self::orderAccessUrl($orderId, (int) $order["id_client"]);
            $sent = ($this->send)(
                $row["email"],
                $subject,
                $message . "\n\n" . $url,
            );
            if (!$sent) {
                throw new DomainException(
                    "The invitation could not be sent; you can retry it.",
                );
            }
            $this->write(
                "UPDATE vnv_waterfront_applications SET welcome_sent_at=UTC_TIMESTAMP() WHERE id=:id AND owner_id=:owner",
                ["id" => $id, "owner" => $this->owner],
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function activateMembership(int $applicationId, int $staff, string $startDay): void
    {
        $start = \DateTimeImmutable::createFromFormat('!Y-m-d', $startDay, new \DateTimeZone('America/New_York'));
        if ($applicationId < 1 || $staff < 1 || !$start || $start->format('Y-m-d') !== $startDay) {
            throw new DomainException("Choose a valid membership and start date.");
        }
        $this->db->beginTransaction();
        try {
            $application = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner FOR UPDATE",
                ["id" => $applicationId, "owner" => $this->owner],
            );
            $orderId = (int) ($application["membership_order_id"] ?? 0);
            $order = $orderId > 0 ? $this->membershipOrder($orderId) : null;
            if (!$application || $application["status"] !== "APPROVED" || !$application["verified_at"] ||
                (int) $application["vnv_user_id"] !== (int) ($order["id_client"] ?? 0) ||
                !$order || strtolower(trim($order["client_email"])) !== strtolower(trim($application["email"])) ||
                $order["status_workflow"] !== "INVOICE_PAID" ||
                !empty($application["suspended_at"]) || !empty($application["membership_expires_at"])) {
                throw new DomainException("Membership needs an approved application, a signed and paid VNV order, and no existing term or suspension.");
            }
            $signature = $this->one(
                "SELECT id FROM document_logs WHERE id_order=:order AND id_user=:client AND doc_type='contract_signed' LIMIT 1",
                ["order" => $orderId, "client" => (int) $order["id_client"]],
            );
            if (!$signature) {
                throw new DomainException("The member must sign the VNV agreement before activation.");
            }
            $startsAt = $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $expiresAt = $start->modify('+1 year')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $this->write(
                "UPDATE vnv_waterfront_applications SET membership_starts_at=:starts,membership_expires_at=:expires WHERE id=:id AND owner_id=:owner",
                ["starts" => $startsAt, "expires" => $expiresAt, "id" => $applicationId, "owner" => $this->owner],
            );
            $this->audit($applicationId, $staff, "ACTIVATED", $startDay, $orderId);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function suspendMembership(int $applicationId, int $staff, string $reason): void
    {
        $reason = trim($reason);
        if ($applicationId < 1 || $staff < 1 || mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
            throw new DomainException("Provide a suspension reason of 10 to 500 characters.");
        }
        $this->db->beginTransaction();
        try {
            $application = $this->one(
                "SELECT * FROM vnv_waterfront_applications WHERE id=:id AND owner_id=:owner FOR UPDATE",
                ["id" => $applicationId, "owner" => $this->owner],
            );
            if (!$application || $application["status"] !== "APPROVED" || !$application["membership_expires_at"] || $application["suspended_at"]) {
                throw new DomainException("Choose an active, unsuspended membership.");
            }
            $this->write(
                "UPDATE vnv_waterfront_applications SET suspended_at=UTC_TIMESTAMP(),suspension_reason=:reason WHERE id=:id AND owner_id=:owner",
                ["reason" => $reason, "id" => $applicationId, "owner" => $this->owner],
            );
            $this->audit($applicationId, $staff, "SUSPENDED", $reason, (int) $application["membership_order_id"]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function member(User $user): ?array
    {
        if (
            !BreakClubService::hasVerifiedLogin($user) ||
            $user->getLevel() !== 5 ||
            (int) $user->getOwner() !== $this->owner
        ) {
            return null;
        }
        return $this->one(
            "SELECT a.* FROM vnv_waterfront_applications a
             JOIN orders o ON o.id=a.membership_order_id AND o.id_owner=a.owner_id
               AND o.id_client=:order_user AND o.is_waterfront_membership=1 AND o.status_workflow='INVOICE_PAID'
             WHERE a.owner_id=:owner AND a.vnv_user_id=:app_user AND a.email=:email AND a.status='APPROVED'
               AND a.verified_at IS NOT NULL AND a.suspended_at IS NULL
               AND a.membership_starts_at<=UTC_TIMESTAMP() AND a.membership_expires_at>UTC_TIMESTAMP()
               AND EXISTS (SELECT 1 FROM document_logs d WHERE d.id_order=o.id AND d.id_user=o.id_client AND d.doc_type='contract_signed')",
            [
                "owner" => $this->owner,
                "order_user" => (int) $user->getId(),
                "app_user" => (int) $user->getId(),
                "email" => strtolower(trim($user->getEmail())),
            ],
        );
    }

    public function updateProfile(User $user, array $input): void
    {
        $member = $this->member($user);
        if (!$member) {
            throw new DomainException("An approved membership is required.");
        }
        $this->write(
            "UPDATE vnv_waterfront_applications SET biography=:bio,interests=:interests,directory_opt_in=:opt WHERE id=:id AND owner_id=:owner",
            [
                "bio" => self::text($input, "biography", 1000),
                "interests" => self::text($input, "interests", 500),
                "opt" => ($input["directory_opt_in"] ?? "") === "1" ? 1 : 0,
                "id" => $member["id"],
                "owner" => $this->owner,
            ],
        );
    }

    public function savePhoto(User $user, array $file): void
    {
        $member = $this->member($user);
        if (!$member) {
            throw new DomainException("An approved membership is required.");
        }
        if (
            ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
            ($file["size"] ?? 0) > 5 * 1024 * 1024 ||
            !is_uploaded_file($file["tmp_name"] ?? "")
        ) {
            throw new DomainException(
                "Choose a JPG, PNG or WebP photo up to 5 MB.",
            );
        }
        $size = @getimagesize($file["tmp_name"]);
        if (
            !$size ||
            !in_array(
                $size[2],
                [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP],
                true,
            ) ||
            $size[0] * $size[1] > 16000000
        ) {
            throw new DomainException(
                "Choose a photo with supported dimensions.",
            );
        }
        $image = @imagecreatefromstring(file_get_contents($file["tmp_name"]));
        if (!$image) {
            throw new DomainException("This photo could not be read.");
        }
        $edge = min($size[0], $size[1]);
        $target = imagecreatetruecolor(600, 600);
        imagefill($target, 0, 0, imagecolorallocate($target, 247, 244, 236));
        imagecopyresampled(
            $target,
            $image,
            0,
            0,
            (int) (($size[0] - $edge) / 2),
            (int) (($size[1] - $edge) / 2),
            600,
            600,
            $edge,
            $edge,
        );
        $folder = dirname(__DIR__, 2) . "/var/waterfront/" . $this->owner;
        if (
            !is_dir($folder) &&
            !mkdir($folder, 0700, true) &&
            !is_dir($folder)
        ) {
            throw new \RuntimeException("Photo storage unavailable.");
        }
        $key = bin2hex(random_bytes(24));
        if (!imagejpeg($target, $folder . "/" . $key . ".jpg", 88)) {
            throw new \RuntimeException("Photo save failed.");
        }
        imagedestroy($image);
        imagedestroy($target);
        try {
            $this->write(
                "UPDATE vnv_waterfront_applications SET photo_key=:photo WHERE owner_id=:owner AND id=:id",
                [
                    "photo" => $key,
                    "owner" => $this->owner,
                    "id" => $member["id"],
                ],
            );
        } catch (\Throwable $e) {
            unlink($folder . "/" . $key . ".jpg");
            throw $e;
        }
        $previous = $member["photo_key"] ?? "";
        if (
            preg_match('/^[a-f0-9]{48}$/D', $previous) &&
            is_file($folder . "/" . $previous . ".jpg")
        ) {
            unlink($folder . "/" . $previous . ".jpg");
        }
    }

    public function photo(User $user): string
    {
        $member = $this->member($user);
        $key = $member["photo_key"] ?? "";
        if (!preg_match('/^[a-f0-9]{48}$/D', $key)) {
            throw new DomainException("Photo unavailable.");
        }
        $path =
            dirname(__DIR__, 2) .
            "/var/waterfront/" .
            $this->owner .
            "/" .
            $key .
            ".jpg";
        if (!is_file($path)) {
            throw new DomainException("Photo unavailable.");
        }
        return $path;
    }

    public function events(): array
    {
        $this->query("SELECT * FROM vnv_waterfront_club_events WHERE owner_id=:owner ORDER BY starts_at", ["owner" => $this->owner]);
        return array_map(static fn($row) => (array) $row, $this->db->fetchAll());
    }

    public function saveEvent(array $input): int
    {
        $experience = self::text($input, "experience", 60);
        $title = self::text($input, "title", 160);
        $location = self::text($input, "location", 255);
        $when = self::text($input, "starts_at", 30);
        $endWhen = self::text($input, "ends_at", 30);
        $price = self::text($input, "price", 16);
        $status = self::text($input, "status", 16);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $when, new \DateTimeZone('America/New_York'));
        $endsAt = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $endWhen, new \DateTimeZone('America/New_York'));
        if (!isset(WaterfrontExperiences::all()[$experience]) || !$title || !$location || !$date ||
            $date->format('Y-m-d\TH:i') !== $when || !$endsAt || $endsAt->format('Y-m-d\TH:i') !== $endWhen ||
            $endsAt <= $date || !preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $price) ||
            !in_array($status, ['DRAFT','PUBLISHED','CANCELLED'], true)) {
            throw new DomainException('Check the event title, location, date, planned admission and experience.');
        }
        $id = (int)($input['event_id'] ?? 0);
        $params = ['owner' => $this->owner, 'title' => $title, 'location' => $location, 'starts' => $date->format('Y-m-d H:i:s'), 'ends' => $endsAt->format('Y-m-d H:i:s'), 'price' => (int) round((float)$price*100), 'status' => $status, 'experience' => $experience];
        if ($id) {
            if (!$this->one('SELECT id FROM vnv_waterfront_club_events WHERE id=:id AND owner_id=:owner', ['id'=>$id,'owner'=>$this->owner])) {
                throw new DomainException('Choose a Waterfront club event.');
            }
            $this->write('UPDATE vnv_waterfront_club_events SET title=:title,location=:location,starts_at=:starts,ends_at=:ends,price_cents=:price,status=:status,experience=:experience WHERE id=:id AND owner_id=:owner', $params + ['id'=>$id]);
            return $id;
        }
        $this->write('INSERT INTO vnv_waterfront_club_events (owner_id,title,location,starts_at,ends_at,price_cents,status,experience) VALUES (:owner,:title,:location,:starts,:ends,:price,:status,:experience)', $params);
        return (int)$this->db->lastId();
    }

    public function memberEvents(User $user): array
    {
        if (!$this->member($user)) {
            return [];
        }
        $this->query("SELECT *,NULL AS registration_status FROM vnv_waterfront_club_events WHERE owner_id=:owner AND status='PUBLISHED' AND starts_at>:now ORDER BY starts_at", ['owner'=>$this->owner,'now'=>(new \DateTimeImmutable('now',new \DateTimeZone('America/New_York')))->format('Y-m-d H:i:s')]);
        return array_map(static fn($row)=>(array)$row, $this->db->fetchAll());
    }
}
