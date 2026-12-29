<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use App\Entity\UserPermissions;
use App\Repositories\Connection;
use App\Utils\LocationUtils;
use App\Utils\SiteContext;
use DomainException;
use RuntimeException;

/** Private manual-payment receipts. A reference identifies a file, never grants access. */
final class VnvPayrollProof
{
    public const PREFIX = '/panel/planner-hub/team/payroll/paid/proof?ref=';
    private const LIMIT = 5 * 1024 * 1024;
    private const INVALID = 'Attach a valid PDF, PNG or JPEG payment receipt up to 5 MB.';

    private static function owner(): int
    {
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY
            || VnvRecruitment::owner() !== SiteContext::DEFAULT_BUSINESS_OWNER_ID) {
            throw new DomainException('Receipt unavailable.', 403);
        }
        return SiteContext::DEFAULT_BUSINESS_OWNER_ID;
    }

    private static function directory(bool $create): string
    {
        $root = realpath(LocationUtils::getRootLocation());
        $web = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if (!$root || !$web || empty($_SERVER['DOCUMENT_ROOT'])) {
            throw new RuntimeException('Private receipt storage is not configured.');
        }
        $normalize = static function (string $path): string {
            $path = rtrim(str_replace('\\', '/', $path), '/') . '/';
            return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
        };
        $base = str_starts_with($normalize($root), $normalize($web)) ? dirname($web) : dirname($root);
        // On shared cPanel hosts the parent of an addon domain may itself be a public site.
        if (basename($base) === 'public_html') $base = dirname($base);
        $dir = rtrim((string)($_ENV['VNV_PAYROLL_PROOF_DIR'] ?? ''), '/\\');
        $custom = $dir !== '';
        $dir = $custom ? $dir : $base . DIRECTORY_SEPARATOR . '.vnv-payroll-proofs';
        $parent = realpath(dirname($dir));
        if (!$parent || ($custom && !preg_match('~^(?:/|[a-zA-Z]:[/\\\\])~D', $dir))
            || in_array(basename($dir), ['', '.', '..'], true) || is_link($dir)) {
            throw new RuntimeException('Invalid private receipt directory.');
        }
        $candidate = $parent . DIRECTORY_SEPARATOR . basename($dir);
        if (str_starts_with($normalize($candidate), $normalize($web))
            || str_starts_with($normalize($candidate), $normalize($root))) {
            throw new RuntimeException('Receipts must be outside the website.');
        }
        if ($create && !$custom && !is_dir($candidate)) {
            @mkdir($candidate, 0700);
        }
        $resolved = realpath($candidate);
        if (!$resolved || !is_dir($resolved) || is_link($candidate)
            || $normalize($resolved) !== $normalize($candidate)
            || (DIRECTORY_SEPARATOR === '/' && (fileperms($resolved) & 0077) !== 0)) {
            throw new RuntimeException('Private receipt storage is unavailable.');
        }
        return $resolved;
    }

    /** @return array{mime:string,extension:string} */
    private static function identify(string $bytes): array
    {
        if ($bytes === '' || strlen($bytes) > self::LIMIT) {
            throw new DomainException(self::INVALID);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if ($mime === 'application/pdf' && preg_match('/^%PDF-[12]\.\d\b/', $bytes)
            && str_ends_with(rtrim($bytes), '%%EOF')) {
            return ['mime'=>$mime, 'extension'=>'pdf'];
        }
        if ($mime === 'image/png' || $mime === 'image/jpeg') {
            $info = @getimagesizefromstring($bytes);
            $png = $mime === 'image/png';
            $end = $png ? "IEND\xAE\x42\x60\x82" : "\xFF\xD9";
            if ($info && $info[0] > 0 && $info[1] > 0 && $info[2] === ($png ? IMAGETYPE_PNG : IMAGETYPE_JPEG)
                && str_ends_with($bytes, $end)) {
                return ['mime'=>$mime, 'extension'=>$png ? 'png' : 'jpg'];
            }
        }
        throw new DomainException(self::INVALID);
    }

    public static function store(array $upload): string
    {
        self::owner();
        $tmp = $upload['tmp_name'] ?? null;
        $name = $upload['name'] ?? null;
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
            || !is_string($name) || str_contains($name, "\0")) {
            throw new DomainException(self::INVALID);
        }
        $bytes = file_get_contents($tmp, false, null, 0, self::LIMIT + 1);
        if ($bytes === false) {
            throw new DomainException(self::INVALID);
        }
        $file = self::identify($bytes);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (($extension === 'jpeg' ? 'jpg' : $extension) !== $file['extension']) {
            throw new DomainException(self::INVALID);
        }
        $ref = bin2hex(random_bytes(32));
        $target = self::directory(true) . DIRECTORY_SEPARATOR . $ref;
        $stream = @fopen($target, 'xb');
        if (!$stream) {
            throw new RuntimeException('Unable to save the payment receipt.');
        }
        $ok = false;
        try {
            $ok = (DIRECTORY_SEPARATOR !== '/' || chmod($target, 0600))
                && fwrite($stream, $bytes) === strlen($bytes) && fflush($stream);
        } finally {
            fclose($stream);
            if (!$ok) {
                @unlink($target);
            }
        }
        if (!$ok) {
            throw new RuntimeException('Unable to save the payment receipt.');
        }
        return self::PREFIX . $ref;
    }

    /** Rollback only for the exact URL returned by store(), before a payment is committed. */
    public static function discard(string $url): void
    {
        if (!str_starts_with($url, self::PREFIX)) {
            return;
        }
        $ref = substr($url, strlen(self::PREFIX));
        if (!preg_match('/^[a-f0-9]{64}$/D', $ref)) {
            return;
        }
        self::owner();
        $path = self::directory(false) . DIRECTORY_SEPARATOR . $ref;
        if (is_file($path) && !is_link($path) && !@unlink($path)) {
            throw new RuntimeException('Unable to remove the uncommitted receipt.');
        }
    }

    public static function viewerOwner(User $user, Connection $db): int
    {
        $actor = (int)$user->getId();
        $level = $user->getLevel();
        $owner = self::owner();
        $institution = filter_var($_SESSION['current_institution_id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if ($actor <= 0 || $user->getIsActive() !== 1 || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== $actor
            || !in_array($level, [1,4], true) || $institution === false
            || ($level === 1 && ($actor !== $owner || (int)$user->getOwner() !== $owner))
            || (new PayrollTipService($db))->ownerFor($actor, $level, $institution) !== $owner) {
            throw new DomainException('Receipt unavailable.', 403);
        }
        return $owner;
    }

    /** A payroll history viewer must have the explicit, currently active company grant. */
    public static function requireManager(User $user, Connection $db): void
    {
        self::viewerOwner($user, $db);
        self::assertManagerGrant($user, $db);
    }

    private static function assertManagerGrant(User $user, Connection $db): void
    {
        if ($user->getLevel() === 1) {
            return;
        }
        $db->query('SELECT 1 FROM user_feature_permissions WHERE id_user=:actor AND feature_slug=:module LIMIT 1');
        $db->bind(':actor', (int)$user->getId());
        $db->bind(':module', UserPermissions::PAYROLL);
        if (!$user->hasPermissionForModule(UserPermissions::PAYROLL) || !$db->fetchOne()) {
            throw new DomainException('Receipt unavailable.', 404);
        }
    }

    /** @return array{mime:string,extension:string,bytes:string} */
    public static function read(User $user, string $ref, Connection $db): array
    {
        $owner = self::viewerOwner($user, $db);
        if (!preg_match('/^[a-f0-9]{64}$/D', $ref)) {
            throw new DomainException('Receipt unavailable.', 404);
        }
        $db->query('SELECT id_user,proof_url FROM payroll_payments WHERE id_owner=:owner AND proof_url=:proof LIMIT 2');
        $db->bind(':owner', $owner);
        $db->bind(':proof', self::PREFIX . $ref);
        $rows = $db->fetchAll();
        if (count($rows) !== 1 || $rows[0]->proof_url !== self::PREFIX . $ref) {
            throw new DomainException('Receipt unavailable.', 404);
        }
        if ((int)$rows[0]->id_user !== (int)$user->getId()) {
            self::assertManagerGrant($user, $db);
        }
        $path = self::directory(false) . DIRECTORY_SEPARATOR . $ref;
        if (is_link($path) || !is_file($path)) {
            throw new DomainException('Receipt unavailable.', 404);
        }
        $bytes = file_get_contents($path, false, null, 0, self::LIMIT + 1);
        if ($bytes === false) {
            throw new DomainException('Receipt unavailable.', 404);
        }
        return self::identify($bytes) + ['bytes'=>$bytes];
    }
}
