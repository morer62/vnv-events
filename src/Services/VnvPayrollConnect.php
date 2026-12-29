<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use App\Repositories\PaymentProvidersRepository;
use App\Utils\SiteContext;
use DomainException;
use RuntimeException;
use Stripe\Account;
use Stripe\StripeClient;

/** VNV-only Express onboarding. Neither the employee nor a legacy account can select the destination. */
final class VnvPayrollConnect
{
    private const OWNER = 2;
    private const PROVIDER = 3;
    public const PATH = 'panel/planner-hub/team/payroll/pending';

    private static function scope(): void
    {
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || VnvRecruitment::owner() !== self::OWNER) {
            throw new DomainException('Not available for this company.');
        }
    }

    public static function employee(): int
    {
        self::scope();
        $user = LoginService::getSession();
        $id = (int)$user?->getId();
        $institution = filter_var($_SESSION['current_institution_id'] ?? 0, FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>0]]);
        if (!$user || $id < 1 || $user->getLevel() !== 4 || $user->getIsActive() !== 1
            || $institution === false || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== $id
            || (new PayrollTipService(new Connection()))->ownerFor($id, 4, $institution) !== self::OWNER) {
            throw new DomainException('Sign in to your VNV Events team account.');
        }
        return $id;
    }

    /** @return array{id:string,client:StripeClient} */
    public static function platform(): array
    {
        self::scope();
        $db = new Connection();
        $db->query("SELECT p.platform_id,p.provider_id,c.id AS verified_id
            FROM vnv_payroll_platform p JOIN payment_providers_credentials c ON c.id_owner=p.owner_id
            WHERE p.owner_id=:owner AND c.provider_type='stripe' AND c.environment='production'
              AND c.is_verified=1 AND (c.site_key IS NULL OR c.site_key IN ('global','vnvevents'))");
        $db->bind(':owner', self::OWNER);
        $rows = $db->fetchAll();
        $pin = $rows[0] ?? null;
        if (count($rows) !== 1 || (int)$pin->provider_id !== self::PROVIDER
            || (int)$pin->verified_id !== self::PROVIDER || !self::accountId($pin->platform_id)) {
            throw new RuntimeException('Payroll platform unavailable.');
        }
        // Do not call getActiveProviderForOwner(): it mutates customer payment settings.
        $provider = (new PaymentProvidersRepository())->getById(self::PROVIDER, self::OWNER);
        if (!$provider || $provider->provider_type !== 'stripe' || $provider->environment !== 'production'
            || (int)$provider->is_verified !== 1 || !in_array($provider->site_key, [null,'global','vnvevents'], true)
            || strtoupper((string)$provider->currency) !== 'USD'
            || !str_starts_with((string)$provider->api_key, 'sk_live_')) {
            throw new RuntimeException('Payroll provider unavailable.');
        }
        $client = new StripeClient($provider->api_key);
        $account = $client->accounts->retrieve();
        if ($account->id !== $pin->platform_id) {
            throw new RuntimeException('Payroll platform mismatch.');
        }
        return ['id'=>$pin->platform_id, 'client'=>$client];
    }

    private static function accountId(mixed $value): bool
    {
        return is_string($value) && preg_match('/\Aacct_[a-zA-Z0-9]{1,95}\z/D', $value) === 1;
    }

    private static function mapping(Connection $db, int $employee, string $platform): ?object
    {
        $db->query('SELECT platform_id,account_id,created_at FROM vnv_payroll_recipients
            WHERE owner_id=:owner AND user_id=:employee');
        $db->bind(':owner', self::OWNER);
        $db->bind(':employee', $employee);
        $row = $db->fetchOne();
        if (!$row) {
            return null;
        }
        if ($row->platform_id !== $platform || $row->account_id === $platform) {
            throw new RuntimeException('Payroll recipient mismatch.');
        }
        return $row;
    }

    private static function connected(array $platform, int $employee, string $id): Account
    {
        if (!self::accountId($id) || $id === $platform['id']) {
            throw new RuntimeException('Payroll recipient not verified.');
        }
        $account = $platform['client']->accounts->retrieve($id);
        if ($account->id !== $id || $account->type !== 'express' || !empty($account->deleted)
            || (string)($account->metadata->vnv_payroll_owner ?? '') !== (string)self::OWNER
            || (string)($account->metadata->vnv_payroll_user ?? '') !== (string)$employee) {
            throw new RuntimeException('Payroll recipient not verified.');
        }
        return $account;
    }

    private static function ready(Account $account): bool
    {
        return ($account->capabilities->transfers ?? null) === 'active'
            && $account->payouts_enabled === true
            && isset($account->requirements) && empty($account->requirements->disabled_reason);
    }

    public static function recipient(int $userId, bool $forPayment = false): ?string
    {
        self::scope();
        if ($userId < 1) {
            return null;
        }
        $platform = self::platform();
        $row = self::mapping(new Connection(), $userId, $platform['id']);
        if (!$row || !self::accountId($row->account_id)) {
            return null;
        }
        $account = self::connected($platform, $userId, $row->account_id);
        return !$forPayment || self::ready($account) ? $account->id : null;
    }

    /** Return only presentation states. Never accept a return URL as evidence of verification. */
    public static function status(): string
    {
        $employee = self::employee();
        $platform = self::platform();
        $row = self::mapping(new Connection(), $employee, $platform['id']);
        if (!$row) {
            return 'new';
        }
        if (!self::accountId($row->account_id)) {
            self::checkReservation($row, $employee, $platform['id']);
            return 'continue';
        }
        $account = self::connected($platform, $employee, $row->account_id);
        if (self::ready($account)) {
            return 'ready';
        }
        return !empty($account->details_submitted) && empty($account->requirements->currently_due)
            ? 'review' : 'continue';
    }

    private static function reservation(int $employee, string $platform): string
    {
        return 'pending_' . hash('sha256', 'vnv-payroll-v1:' . self::OWNER . ':' . $employee . ':' . $platform);
    }

    private static function checkReservation(object $row, int $employee, string $platform): void
    {
        // Stripe may discard its idempotency key after 24 hours. Fail closed on uncertain older requests.
        $created = strtotime((string)$row->created_at . ' UTC');
        if ($row->account_id !== self::reservation($employee, $platform) || !$created
            || $created > time() + 60 || time() - $created >= 23 * 3600) {
            throw new RuntimeException('Payroll setup requires manual review.');
        }
    }

    private static function createRecipient(Connection $db, int $employee, array $platform): string
    {
        $key = self::reservation($employee, $platform['id']);
        // Commit a unique reservation before making any network call. Concurrent requests share one key.
        $db->query('INSERT INTO vnv_payroll_recipients (owner_id,user_id,platform_id,account_id,created_at)
            VALUES (:owner,:employee,:platform,:reservation,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE user_id=user_id');
        $db->bind(':owner', self::OWNER);
        $db->bind(':employee', $employee);
        $db->bind(':platform', $platform['id']);
        $db->bind(':reservation', $key);
        $db->execute();
        $row = self::mapping($db, $employee, $platform['id']);
        if (!$row) {
            throw new RuntimeException('Unable to reserve recipient.');
        }
        if (self::accountId($row->account_id)) {
            return $row->account_id;
        }
        self::checkReservation($row, $employee, $platform['id']);
        $account = $platform['client']->accounts->create([
            'type'=>'express',
            'country'=>'US',
            'capabilities'=>['transfers'=>['requested'=>true]],
            'metadata'=>['vnv_payroll_owner'=>(string)self::OWNER, 'vnv_payroll_user'=>(string)$employee],
        ], ['idempotency_key'=>$key]);
        $id = self::connected($platform, $employee, (string)$account->id)->id;
        $db->query('UPDATE vnv_payroll_recipients SET account_id=:account
            WHERE owner_id=:owner AND user_id=:employee AND platform_id=:platform AND account_id=:reservation');
        $db->bind(':account', $id);
        $db->bind(':owner', self::OWNER);
        $db->bind(':employee', $employee);
        $db->bind(':platform', $platform['id']);
        $db->bind(':reservation', $key);
        $db->execute();
        if (self::mapping($db, $employee, $platform['id'])?->account_id !== $id) {
            throw new RuntimeException('Unable to confirm payroll recipient.');
        }
        return $id;
    }

    public static function onboarding(): string
    {
        $employee = self::employee();
        $platform = self::platform();
        $db = new Connection();
        $row = self::mapping($db, $employee, $platform['id']);
        $id = $row && self::accountId($row->account_id)
            ? $row->account_id : self::createRecipient($db, $employee, $platform);
        if (self::ready(self::connected($platform, $employee, $id))) {
            throw new DomainException('Your payroll account is already ready.');
        }
        $return = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . self::PATH;
        $link = $platform['client']->accountLinks->create([
            'account'=>$id, 'type'=>'account_onboarding',
            'refresh_url'=>$return . '?refresh=1', 'return_url'=>$return,
        ]);
        if (!preg_match('~\Ahttps://connect\.stripe\.com/[^\x00-\x20\x7f]+\z~D', (string)$link->url)) {
            throw new RuntimeException('Invalid onboarding link.');
        }
        return $link->url;
    }
}
