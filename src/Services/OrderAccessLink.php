<?php

declare(strict_types=1);

namespace App\Services;

use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Keep the existing order-access wire format. Never extend an already-issued token. */
final class OrderAccessLink
{
    public static function expires(?string $eventDate, ?int $now = null): int
    {
        $now ??= time();
        $minimum = $now + 30 * 86400;
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || !$eventDate) {
            return $minimum;
        }
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $eventDate, new DateTimeZone('America/New_York'));
        if (!$day || $day->format('Y-m-d') !== $eventDate) {
            return $minimum;
        }
        return max($minimum, $day->modify('+90 days')->setTime(23, 59, 59)->getTimestamp());
    }

    /** @return array{order_id:int,user_id:int,exp:int,hash:string} */
    public static function verify(string $token, ?int $now = null): array
    {
        return self::claims($token, 'order_id', $now);
    }

    public static function verifySuborder(mixed $token): ?array
    {
        try {
            return is_string($token) ? self::claims($token, 'suborder_id', null) : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private static function claims(string $token, string $idKey, ?int $now): array
    {
        $secret = (string)($_ENV['VNV_SECRET_KEY'] ?? '');
        $raw = strlen($token) <= 1024 ? base64_decode($token, true) : false;
        $payload = $raw === false ? null : json_decode($raw, true, 4);
        if ($secret === '' || $secret === 'mySuperSecretKey' || !is_array($payload)
            || !self::positiveId($payload[$idKey] ?? null)
            || !self::positiveId($payload['user_id'] ?? null)
            || !is_int($payload['exp'] ?? null) || $payload['exp'] < ($now ?? time())
            || !is_string($payload['hash'] ?? null)) {
            throw new InvalidArgumentException('Invalid order link.');
        }
        $fields = [$idKey => $payload[$idKey], 'user_id' => $payload['user_id'], 'exp' => $payload['exp']];
        if (!hash_equals(hash_hmac('sha256', json_encode($fields), $secret), $payload['hash'])) {
            throw new InvalidArgumentException('Invalid order link.');
        }
        return [$idKey=>(int)$fields[$idKey], 'user_id'=>(int)$fields['user_id'],
            'exp'=>$fields['exp'], 'hash'=>$payload['hash']];
    }

    private static function positiveId(mixed $value): bool
    {
        return (is_int($value) || is_string($value)) && preg_match('/^[1-9][0-9]{0,17}$/D',(string)$value) === 1;
    }

    public static function belongsTo(object $order, array $claims): bool
    {
        return (int)$order->id === $claims['order_id'] && (int)$order->id_client === $claims['user_id'];
    }
}
