<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use App\Utils\SiteContext;

final class OrderEventDetails
{
    public static function enabled(int $owner): bool
    {
        return SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY
            && $owner === (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? SiteContext::DEFAULT_BUSINESS_OWNER_ID);
    }

    private static function day(string $value): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('America/New_York'));
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new DomainException('Enter a valid event date.');
        }
        return $date;
    }

    private static function clock(string $value): string
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $value)) {
            throw new DomainException('Enter the event start and end times.');
        }
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    public static function fromForm(array $input, string $day, string $start, string $end): array
    {
        $first = self::day($day);
        $overnight = self::clock($end) <= self::clock($start);
        $defaultEnd = $overnight ? $first->modify('+1 day') : $first;
        $last = self::day((string)(($input['event_end_date'] ?? '') ?: $defaultEnd->format('Y-m-d')));
        $service = self::day((string)(($input['service_date'] ?? '') ?: $day));
        if ($last < $defaultEnd || $service < $first || $service > $last) {
            throw new DomainException('Check the event dates and make sure the service date is within the event.');
        }
        $billing = '';
        if (($input['different_billing_address'] ?? '') === '1') {
            $billing = trim((string)($input['invoice_billing_address'] ?? ''));
            if ($billing === '' || mb_strlen($billing) > 500) {
                throw new DomainException('Enter a billing address of up to 500 characters.');
            }
        }
        return [
            'event_end_date' => $last->format('Y-m-d'),
            'service_date' => $service->format('Y-m-d'),
            'invoice_billing_address' => $billing,
        ];
    }

    public static function end(object $order): ?DateTimeImmutable
    {
        try {
            $start = self::day((string)$order->event_date);
            $startTime = self::clock((string)($order->start_time ?? ''));
            $endTime = self::clock((string)($order->end_time ?? ''));
            $last = !empty($order->event_end_date) ? self::day((string)$order->event_end_date)
                : ($endTime <= $startTime ? $start->modify('+1 day') : $start);
            $finish = $last->modify($endTime);
            return $finish > $start->modify($startTime) ? $finish : null;
        } catch (DomainException) {
            return null;
        }
    }

    public static function billingAddress(object $order): string
    {
        $address = $order->invoice_billing_address ?? $order->billing_address ?? '';
        return trim((string)$address) ?: (string)($order->address ?? '');
    }

    /** Shared first-page header. Only use order and contact data, never card credentials. */
    public static function pdfHeader(object $order, object $contact, ?string $billing = null): string
    {
        $esc = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $start = $end = $service = '—';
        try {
            $first = self::day((string)$order->event_date);
            $service = self::day((string)(($order->service_date ?? '') ?: $order->event_date))->format('M j, Y');
            $start = $first->modify(self::clock((string)($order->start_time ?? '')))->format('M j, Y · g:i A');
            $end = self::end($order)?->format('M j, Y · g:i A') ?? '—';
        } catch (DomainException) {
            // Old records can lack a time; never fabricate a date from today's clock.
        }
        $name = trim((string)($contact->name ?? $contact->client_name ?? '') . ' ' . (string)($contact->lastname ?? ''));
        $rows = [
            ['Event starts', $start, 'Event ends', $end],
            ['Service date', $service, 'Contact', $name],
            ['Email', $contact->email ?? $contact->client_email ?? '', 'Phone', $contact->phone ?? $contact->client_phone ?? ''],
            ['Event location', $order->address ?? '', 'Billing address', $billing ?? self::billingAddress($order)],
        ];
        $html = '<table style="width:100%;border-collapse:collapse;table-layout:fixed;font-size:10px;color:#153936;margin:8px 0 14px;">';
        foreach ($rows as [$left, $a, $right, $b]) {
            $html .= '<tr>';
            foreach ([[$left,$a],[$right,$b]] as [$label,$value]) {
                $html .= '<td style="width:50%;padding:6px 9px;vertical-align:top;border:1px solid #d1ddd6;word-wrap:break-word;">'
                    . '<strong>' . $label . '</strong><br>' . $esc($value !== '' ? $value : '—') . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</table>';
    }
}
