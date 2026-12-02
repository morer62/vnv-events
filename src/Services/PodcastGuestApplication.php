<?php
namespace App\Services;

use App\Repositories\LeadIntakeRepository;
use App\Utils\SiteContext;
use DomainException;

final class PodcastGuestApplication
{
    public static function validate(array $input): array
    {
        $data = [];
        foreach (
            [
                "name" => 150,
                "email" => 190,
                "phone" => 32,
                "company" => 180,
                "profession" => 150,
                "county" => 40,
                "story" => 2000,
                "social_url" => 500,
            ]
            as $key => $length
        ) {
            $data[$key] = WaterfrontClub::text($input, $key, $length);
        }
        if (
            !$data["name"] ||
            !filter_var($data["email"], FILTER_VALIDATE_EMAIL) ||
            !$data["profession"] ||
            mb_strlen($data["story"]) < 20
        ) {
            throw new DomainException(
                "Add your name, email, professional role and the story you would like to share.",
            );
        }
        if (
            !in_array(
                $data["county"],
                ["Miami-Dade", "Broward", "Palm Beach"],
                true,
            )
        ) {
            throw new DomainException(
                "Guest applications are for Miami-Dade, Broward and Palm Beach professionals.",
            );
        }
        if (($input["sunday"] ?? "") !== "1") {
            throw new DomainException(
                "Please confirm that you can record on a Sunday in Sunrise.",
            );
        }
        if (($input["consent"] ?? "") !== "1") {
            throw new DomainException(
                "Please agree to be contacted about your guest application.",
            );
        }
        if (
            $data["social_url"] !== "" &&
            (!filter_var($data["social_url"], FILTER_VALIDATE_URL) ||
                parse_url($data["social_url"], PHP_URL_SCHEME) !== "https")
        ) {
            throw new DomainException(
                "Please check the HTTPS link to your work.",
            );
        }
        $data["email"] = strtolower($data["email"]);
        return $data;
    }

    public static function save(array $input): void
    {
        if (SiteContext::siteKey() !== "vnvevents") {
            throw new DomainException("This program belongs to VNV Events.");
        }
        $data = self::validate($input);
        (new LeadIntakeRepository())->upsert(SiteContext::businessOwnerId(), [
            "source" => "ground_floor_guest_application",
            "external_id" => hash("sha256", $data["email"]),
            "channel" => "website",
            "contact_name" => $data["name"],
            "email" => $data["email"],
            "phone" => $data["phone"],
            "service_requested" => "The Ground Floor · Guest application",
            "venue" => "VNV Studio · Sunrise",
            "status" => "NEW",
            "payload_json" => json_encode(
                $data + [
                    "recording_day" => "Sunday",
                    "consent_at" => gmdate("c"),
                ],
                JSON_THROW_ON_ERROR,
            ),
        ]);
    }
}
