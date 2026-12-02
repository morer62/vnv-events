<?php

namespace App\Services;

use App\Entity\User;
use App\Repositories\Connection;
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
        return ($_ENV["WATERFRONT_LAUNCH"] ?? "") === "1";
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
            : SiteContext::publicBaseUrl() . "/" . self::PATH;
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
                "Thank you for your interest in The Waterfront Mom Club. Confirm your email using this link to send your application to our team for review.\n\n$link\n\nFounding membership starts free after approval. Experiences may have their own admission prices. You can update your interests from the verified application page. This link expires in 24 hours.",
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
                "This link has expired. Submit the interest form again to request a new one.",
            );
        }
        return $row;
    }

    public function confirm(string $token): void
    {
        $row = $this->verify($token);
        $this->write(
            "UPDATE vnv_waterfront_applications SET verified_at=COALESCE(verified_at,UTC_TIMESTAMP()) WHERE id=:id AND owner_id=:owner",
            ["id" => $row["id"], "owner" => $this->owner],
        );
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
            if (!$row || !$row["verified_at"] || $row["status"] !== "APPLIED") {
                throw new DomainException(
                    "Choose an email-confirmed application awaiting review.",
                );
            }
            $memberId = null;
            if ($decision === "APPROVED") {
                $this->write(
                    "INSERT INTO vnv_break_members (owner_id,name,email,phone,party_size,category,status,consent_at,confirmed_at) VALUES (:owner,:name,:email,:phone,1,'SOCIAL','ACTIVE',:consent,:verified) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",
                    [
                        "owner" => $this->owner,
                        "name" => $row["name"],
                        "email" => $row["email"],
                        "phone" => $row["phone"],
                        "consent" => $row["consent_at"],
                        "verified" => $row["verified_at"],
                    ],
                );
                $member = $this->one(
                    "SELECT id FROM vnv_break_members WHERE owner_id=:owner AND email=:email FOR UPDATE",
                    ["owner" => $this->owner, "email" => $row["email"]],
                );
                $memberId = (int) $member["id"];
                $this->write(
                    "UPDATE vnv_break_members SET status='ACTIVE',confirmed_at=COALESCE(confirmed_at,:verified),consent_at=:consent,unsubscribed_at=NULL WHERE id=:id AND owner_id=:owner",
                    [
                        "verified" => $row["verified_at"],
                        "consent" => $row["consent_at"],
                        "id" => $memberId,
                        "owner" => $this->owner,
                    ],
                );
            }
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

    public function sendWelcome(int $id): void
    {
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
            $url = SiteContext::publicBaseUrl() . "/" . self::MEMBER;
            $sent = ($this->send)(
                $row["email"],
                "Welcome to The Waterfront Mom Club",
                "Hi {$row["name"]},\n\nYour founding membership in The Waterfront Mom Club has been approved and is free. Sign in or create your VNV client account with this email to open your member space:\n$url\n\nYour host will share confirmed club events and any admission price before you reserve. We look forward to meeting you.\n\nThe Waterfront Mom Club\nProduced by VNV Events",
            );
            if (!$sent) {
                throw new DomainException(
                    "Membership is approved. The welcome email could not be sent; you can retry it.",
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
            "SELECT a.* FROM vnv_waterfront_applications a WHERE a.owner_id=:owner AND a.email=:email AND a.status='APPROVED' AND a.verified_at IS NOT NULL",
            [
                "owner" => $this->owner,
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
        $size = getimagesize($file["tmp_name"]);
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
        $image = imagecreatefromstring(file_get_contents($file["tmp_name"]));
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
        $this->query(
            "SELECT e.*,w.experience FROM vnv_break_events e JOIN vnv_waterfront_events w ON w.event_id=e.id AND w.owner_id=e.owner_id WHERE e.owner_id=:owner ORDER BY e.starts_at",
            ["owner" => $this->owner],
        );
        return array_map(static fn($r) => (array) $r, $this->db->fetchAll());
    }

    public function saveEvent(array $input): int
    {
        $experience = self::text($input, "experience", 60);
        if (!isset(WaterfrontExperiences::all()[$experience])) {
            throw new DomainException("Choose an experience.");
        }
        $id = (int) ($input["event_id"] ?? 0);
        if (
            $id &&
            !$this->one(
                "SELECT event_id FROM vnv_waterfront_events WHERE owner_id=:owner AND event_id=:id",
                ["owner" => $this->owner, "id" => $id],
            )
        ) {
            throw new DomainException("Choose a Waterfront event.");
        }
        $events = new BreakClubService($this->db);
        return $events->saveEvent($input, function (int $event) use (
            $experience,
        ) {
            $this->write(
                "INSERT INTO vnv_waterfront_events (event_id,owner_id,experience) VALUES (:event,:owner,:experience) ON DUPLICATE KEY UPDATE experience=VALUES(experience)",
                [
                    "event" => $event,
                    "owner" => $this->owner,
                    "experience" => $experience,
                ],
            );
        });
    }

    public function invite(int $event, int $application): void
    {
        $row = $this->one(
            "SELECT a.member_id FROM vnv_waterfront_applications a JOIN vnv_waterfront_events e ON e.owner_id=a.owner_id WHERE a.id=:application AND a.owner_id=:owner AND a.status='APPROVED' AND e.event_id=:event",
            [
                "application" => $application,
                "owner" => $this->owner,
                "event" => $event,
            ],
        );
        if (!$row) {
            throw new DomainException(
                "Choose an approved member and a club event.",
            );
        }
        (new BreakClubService($this->db))->invite(
            $event,
            (int) $row["member_id"],
        );
    }

    public function memberEvents(User $user): array
    {
        $member = $this->member($user);
        if (!$member) {
            return [];
        }
        $allowed = array_column($this->events(), "id");
        return array_values(
            array_filter(
                (new BreakClubService($this->db))->memberEvents(
                    (int) $member["member_id"],
                ),
                static fn($event) => in_array($event["id"], $allowed),
            ),
        );
    }

    public function checkout(User $user, int $event): string
    {
        $member = $this->member($user);
        if (
            !$member ||
            !$this->one(
                "SELECT event_id FROM vnv_waterfront_events WHERE owner_id=:owner AND event_id=:event",
                ["owner" => $this->owner, "event" => $event],
            )
        ) {
            throw new DomainException("Choose an available club invitation.");
        }
        return (new BreakClubService($this->db))->checkout(
            $event,
            (int) $member["member_id"],
        );
    }
}
