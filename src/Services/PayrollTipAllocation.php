<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

/** Integer arithmetic throughout. Each participant gets a share, including explicit 0%. */
final class PayrollTipAllocation
{
    public static function cents(string $amount): int
    {
        if (!preg_match('/\A(\d{1,12})(?:\.(\d{1,2})0*)?\z/', $amount, $match)) {
            throw new DomainException('Invalid payment amount.');
        }
        return (int)$match[1] * 100 + (int)str_pad($match[2] ?? '', 2, '0');
    }

    public static function split(int $cents, array $attendees, string $mode, array $percentages): array
    {
        if ($cents <= 0 || $cents > intdiv(PHP_INT_MAX, 10000)) {
            throw new DomainException('Invalid tip amount.');
        }
        if (!$attendees || count($attendees) > 500 || !in_array($mode, ['equal', 'percent'], true)) {
            throw new DomainException('Select the attendees and a valid split method.');
        }
        $weights = [];
        foreach ($attendees as $rawId) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
            if (!$id || isset($weights[$id])) {
                throw new DomainException('Choose each attendee only once.');
            }
            if ($mode === 'equal') {
                $weights[$id] = 1;
                continue;
            }
            $value = $percentages[$id] ?? '';
            if (!is_string($value) || !preg_match('/\A(\d{1,3})(?:\.(\d{1,2}))?\z/', $value, $match)) {
                throw new DomainException('Enter a percentage for each attendee, with up to two decimal places.');
            }
            $weights[$id] = (int)$match[1] * 100 + (int)str_pad($match[2] ?? '', 2, '0');
        }
        $sum = array_sum($weights);
        if ($mode === 'percent' && $sum !== 10000) {
            throw new DomainException('Percentages must total exactly 100%.');
        }
        $shares = $remainders = [];
        $unassigned = $cents;
        ksort($weights, SORT_NUMERIC);
        foreach ($weights as $id => $weight) {
            $weighted = $cents * $weight;
            $share = intdiv($weighted, $sum);
            $shares[$id] = ['weight'=>$weight, 'amount_cents'=>$share];
            $remainders[$id] = $weighted % $sum;
            $unassigned -= $share;
        }
        // Stable sort: the lowest user ID wins ties, regardless of form ordering.
        arsort($remainders, SORT_NUMERIC);
        foreach (array_slice(array_keys($remainders), 0, $unassigned) as $id) {
            ++$shares[$id]['amount_cents'];
        }
        return $shares;
    }
}
