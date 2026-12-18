<?php

namespace App\Services;

use DomainException;

final class VnvProductionsFormGuard
{
    public const PARTNERSHIP = 'vnv_partnership_request';
    public const QUICK = 'vnv_productions_quick_request';
    public const SPONSOR = 'public_sponsor_request';
    public const BREAK_CLUB = 'vnv_break_club_join';
    public const WATERFRONT = 'vnv_waterfront_apply';
    public const SUPPORT = 'vnv_support_request';
    public const PODCAST_GUEST = 'vnv_podcast_guest_application';
    public const RECRUITMENT = 'vnv_work_with_us';

    public static function requireVerified(int $ownerId, string $action, mixed $token): float
    {
        if (!is_string($token) || $token === '' || strlen($token) > 4096) {
            throw new DomainException('Please complete the security check and try again.');
        }

        $secret = trim((string)($_ENV['RECAPTCHA_SECRET_KEY'] ?? ''));
        if ($secret === '') {
            error_log('VNV Productions form security is missing the reCAPTCHA secret.');
            throw new DomainException('Security verification is temporarily unavailable. Please try again shortly.');
        }

        $ip = GourmetLeadRateLimiter::resolveClientIp($_SERVER);
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => $ip]),
            'timeout' => 6,
            'follow_location' => 0,
        ]]);
        $response = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
        $assessment = $response !== false ? json_decode($response, true) : null;
        if (!is_array($assessment)) {
            error_log('VNV Productions could not get a valid reCAPTCHA response.');
            throw new DomainException('Security verification is temporarily unavailable. Please try again shortly.');
        }

        $configuredScore = $_ENV['RECAPTCHA_MIN_SCORE'] ?? 0.5;
        $minimumScore = is_numeric($configuredScore) ? min(1.0, max(0.5, (float)$configuredScore)) : 0.5;
        $score = self::verifiedScore($assessment, $action, $minimumScore);
        if ($score === null) {
            throw new DomainException('Security verification failed. Please try again. If the issue continues, call (305) 204-5427.');
        }

        // Invalid tokens must never create rate-limit rows in the shared database.
        $rate = (new GourmetLeadRateLimiter())->consume($ownerId, $action, $ip);
        if (!$rate['allowed']) {
            throw new DomainException('Too many requests. Please wait a few minutes before trying again.');
        }

        return $score;
    }

    public static function verifiedScore(array $assessment, string $action, float $minimumScore): ?float
    {
        $hostname = $assessment['hostname'] ?? null;
        $isFormHost = match ($hostname) {
            'vnvevents.com', 'www.vnvevents.com' => true,
            'waterfront.vnvevents.com' => $action === self::WATERFRONT,
            default => false,
        };
        if (($assessment['success'] ?? null) !== true
            || !empty($assessment['error-codes'])
            || ($assessment['action'] ?? null) !== $action
            || !$isFormHost
        ) {
            return null;
        }

        $score = $assessment['score'] ?? null;
        return (is_int($score) || is_float($score)) && $score >= $minimumScore && $score <= 1
            ? (float)$score
            : null;
    }
}
