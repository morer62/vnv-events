<?php

declare(strict_types=1);

namespace App\Services;

/** One browser receipt, issued only after the ordinary request was saved. */
final class PublicEventRequestReceipt
{
    private const SESSION_KEY = 'vnv_public_event_request_receipts';

    public static function issue(array &$session, int $requestId, string $formSource, ?int $now = null): ?string
    {
        if ($requestId < 1) return null;
        $now ??= time();
        $receipts = array_filter($session[self::SESSION_KEY] ?? [], static fn(array $r): bool => $r['expires'] > $now);
        $token = bin2hex(random_bytes(16));
        $receipts[$token] = ['expires' => $now + 900, 'payload' => [
            'event_id' => 'event-request-' . $requestId,
            'form_name' => 'public_event_request',
            'form_source' => substr(preg_replace('/[^a-zA-Z0-9_-]/','',$formSource) ?: 'public_event_request',0,80),
        ]];
        $session[self::SESSION_KEY] = array_slice($receipts, -8, null, true);
        return $token;
    }

    public static function take(array &$session, mixed $token, ?int $now = null): ?array
    {
        if (!is_string($token) || !preg_match('/\A[0-9a-f]{32}\z/D',$token)) return null;
        $receipt = $session[self::SESSION_KEY][$token] ?? null;
        unset($session[self::SESSION_KEY][$token]);
        return $receipt && $receipt['expires'] > ($now ?? time()) ? $receipt['payload'] : null;
    }
}
