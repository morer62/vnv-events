<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class VnvStaffRoles
{
    public const STATUSES = [
        'requested' => 'Interview requested', 'interview' => 'Interview scheduled',
        'approved' => 'Approved', 'declined' => 'Declined', 'revoked' => 'Revoked',
    ];
    public const TRANSITIONS = [
        '' => ['requested'], 'requested' => ['interview', 'declined'],
        'interview' => ['interview', 'approved', 'declined'], 'approved' => ['revoked'],
        'declined' => ['requested'], 'revoked' => ['requested'],
    ];

    public static function summary(array $catalog, array $reviews): array
    {
        $summary = ['approved' => [], 'pending' => []];
        foreach ($catalog as $key => $role) {
            $status = $reviews[$key]->status ?? '';
            if ($status === 'approved') {
                $summary['approved'][] = $role->label;
            } elseif (in_array($status, ['requested', 'interview'], true)) {
                $summary['pending'][] = $role->label;
            }
        }
        return $summary;
    }

    public static function next(?object $current, string $status, mixed $date, bool $manager, bool $eligible): ?string
    {
        $previous = $current->status ?? '';
        if (!in_array($status, self::TRANSITIONS[$previous] ?? [], true) || (!$manager && $status !== 'requested')) {
            throw new DomainException('This role cannot move to that status.');
        }
        if ($status === 'requested') {
            return null;
        }
        $zone = new DateTimeZone('America/New_York');
        $now = new DateTimeImmutable('now', $zone);
        if ($status === 'interview') {
            $when = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date, $zone) : false;
            if (!$when || $when->format('Y-m-d\TH:i') !== $date || $when <= $now) {
                throw new DomainException('Choose a future interview time in Eastern time.');
            }
            return $when->format('Y-m-d H:i:s');
        }
        if ($status === 'approved' && (!$eligible || empty($current->interview_at)
            || new DateTimeImmutable($current->interview_at, $zone) > $now)) {
            throw new DomainException('Complete the interview and any required training before approval.');
        }
        return $current->interview_at ?? null;
    }

    public static function confirmExisting(string $subject, ?object $current, string $status, bool $manager, int $actor): void
    {
        if (!$manager || $actor < 1 || $current !== null || $status !== 'approved' || !preg_match('/^u[1-9][0-9]*$/D', $subject)) {
            throw new DomainException('An existing role can only be confirmed once for established staff.');
        }
    }

    public static function matches(object $order, string $rosterStatus, array $approved, string $role, mixed $weekly): bool
    {
        if ($rosterStatus !== 'staff' || !$approved || ($role !== '' && !isset($approved[$role])) || !is_array($weekly)) {
            return false;
        }
        return self::covers($weekly, (string)$order->event_date, (string)$order->start_time, (string)$order->end_time,
            $order->event_end_date ?? null);
    }

    /** The same end-date convention as orders, including legacy overnight bookings. */
    public static function window(object $order): ?array
    {
        $to = OrderEventDetails::end($order);
        if (!$to) {
            return null;
        }
        $day = (string)$order->event_date;
        $clock = (string)$order->start_time;
        $clock = strlen($clock) === 5 ? $clock . ':00' : $clock;
        $end = (string)$order->end_time;
        $end = strlen($end) === 5 ? $end . ':00' : $end;
        $from = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $day . ' ' . $clock, $to->getTimezone());
        if (!$from || $from->format('Y-m-d H:i:s') !== $day . ' ' . $clock
            || $to->format('H:i:s') !== $end) {
            return null;
        }
        return [$from, $to];
    }

    public static function overlaps(object $order, object $other): bool
    {
        if ((int)$order->id === (int)$other->id) {
            return false;
        }
        $first = self::window($order);
        $second = self::window($other);
        // A confirmed event with incomplete times cannot be assumed free.
        return !$first || !$second || ($first[0] < $second[1] && $second[0] < $first[1]);
    }

    /** Return a match only for a full shift within the declared Eastern time windows. */
    public static function covers(array $weekly, string $day, string $start, string $end, ?string $endDate = null): bool
    {
        if (!$endDate && substr($start, 0, 5) === substr($end, 0, 5)) {
            return false;
        }
        $window = self::window((object)['event_date' => $day, 'start_time' => $start, 'end_time' => $end,
            'event_end_date' => $endDate]);
        if (!$window) {
            return false;
        }
        [$from, $to] = $window;
        $time = static function (DateTimeImmutable $date, string $clock): ?DateTimeImmutable {
            if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $clock)) {
                return null;
            }
            $value = $date->setTime((int)substr($clock, 0, 2), (int)substr($clock, 3, 2));
            return $value->format('H:i') === $clock ? $value : null;
        };
        $covered = $from;
        for ($date = $from->setTime(0, 0)->modify('-1 day'); $date < $to && $covered < $to; $date = $date->modify('+1 day')) {
            if ($date > $covered) {
                return false;
            }
            $shift = $weekly[strtolower($date->format('D'))] ?? [];
            if (($shift['status'] ?? '') !== 'available' || !is_string($shift['start'] ?? null)
                || !is_string($shift['end'] ?? null) || $shift['start'] === $shift['end']) {
                continue;
            }
            $open = $time($date, $shift['start']);
            $close = $time($date->modify($shift['start'] > $shift['end'] ? '+1 day' : '+0 days'), $shift['end']);
            if ($open && $close && $open <= $covered && $close > $covered) {
                $covered = $close;
            }
        }
        return $covered >= $to;
    }
}
