<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\VnvRecruitmentRepository;
use App\Utils\SiteContext;
use DomainException;
use Throwable;

/** A verified applicant is not a team session. Never issue a User, API token or autologin cookie here. */
final class VnvCandidateAccess
{
    public const PATH = 'work-with-us/candidate/';
    private const SESSION = 'vnv_candidate_session';

    public static function authenticate(string $email, string $password): bool
    {
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || isset($_SESSION['user'])
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
            || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            return false;
        }
        try {
            $owner = VnvRecruitment::owner();
            $limit = (new GourmetLeadRateLimiter())->consume($owner, 'vnv_candidate_login');
            if (!$limit['allowed'] || in_array($limit['reason'], ['storage_unavailable', 'lock_unavailable'], true)) {
                return false;
            }
            $account = (new VnvRecruitmentRepository($owner))->candidateByEmail(strtolower($email));
            if (!$account || !HashService::verifyPassword($password, $account->password_hash)) {
                return false;
            }
            self::start((int)$account->id);
            return true;
        } catch (Throwable $e) {
            error_log('Candidate login unavailable: ' . get_class($e));
            return false;
        }
    }

    public static function start(int $application): void
    {
        if ($application < 1 || isset($_SESSION['user']) || !session_regenerate_id(true)) {
            throw new DomainException('Please sign in again.');
        }
        unset($_SESSION['vnv_recruitment_csrf']);
        $_SESSION[self::SESSION] = ['id' => $application, 'until' => time() + 3600];
    }

    public static function currentId(): int
    {
        $session = $_SESSION[self::SESSION] ?? [];
        if (isset($_SESSION['user']) || ($session['until'] ?? 0) < time()) {
            self::end();
            return 0;
        }
        return (int)($session['id'] ?? 0);
    }

    public static function end(): void
    {
        unset($_SESSION[self::SESSION], $_SESSION['vnv_recruitment_csrf']['candidate']);
    }

    public static function passwordHash(mixed $password, mixed $confirm): string
    {
        if (!is_string($password) || $password !== $confirm || strlen($password) < 8
            || strlen($password) > 72 || str_contains($password, "\0") || trim($password) === '') {
            throw new DomainException('Enter matching passwords of at least 8 characters and at most 72 bytes.');
        }
        return HashService::hashPassword($password);
    }

    public static function verificationHash(mixed $token): string
    {
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            throw new DomainException('This verification link is invalid or expired.');
        }
        return hash('sha256', $token);
    }

    public static function sendVerification(VnvRecruitmentRepository $repository, int $id, string $email): bool
    {
        $token = bin2hex(random_bytes(32));
        if (!$repository->reserveCandidate($id, self::verificationHash($token))) {
            return false;
        }
        $url = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . self::PATH . '?verify=' . $token;
        return (new EmailService(VnvRecruitment::owner()))->sendSimpleEmail(
            $email,
            'VNV Events | Verify your application email',
            '<p><a href="' . $url . '">Verify your email and set your password</a></p><p>This link expires in 24 hours.</p>'
        );
    }
}
