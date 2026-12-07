<?php

namespace App\Services;

final class VnvCommercialIntake
{
    public const PRODUCTION_SERVICES = ['Event Production', 'Production Essential', 'Full Event Production', 'Full Event Production Plus', 'Advanced Production'];

    private static function optionalCount(array $fields, string $key, string $label): ?int
    {
        $raw = $fields[$key] ?? '';
        if ($raw === '') return null;
        $count = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($count === false) throw new \InvalidArgumentException($label . ' must be a positive whole number.');
        return $count;
    }

    public static function project(array $services, array $fields): array
    {
        // An enquiry about inventory is not consent to introduce a sponsor to a nonprofit.
        $destinations = [
            'Nonprofit Partnerships' => 'NONPROFIT',
            'Full Event Production' => 'CORPORATE',
            'Full Event Production Plus' => 'CORPORATE',
            'Event Production' => 'CORPORATE',
            'Production Essential' => 'CORPORATE',
            'Advanced Production' => 'CORPORATE',
            'Brand Activation' => 'ACTIVATION',
            'Sponsorship Opportunities' => 'CORPORATE',
            'Event Software Demo' => 'CORPORATE',
        ];
        $matched = array_intersect_key($destinations, array_flip($services));
        $program = $matched ? reset($matched) : null;
        if ($program === 'NONPROFIT' && !CauseOnCueIntake::APPLICATIONS_OPEN) {
            throw new \InvalidArgumentException(CauseOnCueIntake::CLOSED_MESSAGE);
        }
        $read = static function (string $name, int $length) use ($fields, $program): string {
            $value = $fields[$name] ?? '';
            return $program && is_string($value) ? mb_substr(trim(preg_replace('/[[:cntrl:]]+/', ' ', $value)), 0, $length) : '';
        };
        $organization = $read('organization_name', 180);
        $budget = $read('budget_range', 80);
        $eventType = $read('project_event_type', 100);
        $notes = [];
        foreach (['Organization' => $organization, 'Estimated budget' => $budget, 'Event type' => $eventType] as $label => $value) {
            if ($value !== '') $notes[] = $label . ': ' . $value;
        }
        $isProduction = (bool)array_intersect($services, self::PRODUCTION_SERVICES);
        $peakGuests = $isProduction ? self::optionalCount($fields, 'peak_daily_guests', 'Guest count on the busiest day') : null;
        $eventDays = $isProduction ? self::optionalCount($fields, 'event_days', 'Number of event days') : null;
        if ($peakGuests !== null) $notes[] = 'Estimated guests on the busiest day: ' . number_format($peakGuests);
        if ($eventDays !== null) $notes[] = 'Number of event days: ' . number_format($eventDays);
        if ($peakGuests !== null && $eventDays !== null) {
            $quote = VnvProductionCatalog::productionQuote($peakGuests, $eventDays);
            $service = VnvProductionCatalog::services()[$quote['service']]['name'];
            if ($quote['total'] === null) {
                $notes[] = 'Production fee estimate: ' . $service . ' — custom quote from $' . number_format($quote['first_day']) . ' for the first event day. The proposal prices each additional day and confirms coverage.';
            } else {
                $breakdown = '$' . number_format($quote['first_day']) . ' for the first day';
                if ($eventDays > 1) $breakdown .= ' + ' . ($eventDays - 1) . ' additional ' . ($eventDays === 2 ? 'day' : 'days') . ' at $' . number_format($quote['additional_day']) . ' each';
                $notes[] = 'Production fee estimate: ' . $service . ' — $' . number_format($quote['total']) . ' (' . $breakdown . '). The written proposal confirms the fee. Direct event costs are quoted separately.';
            }
        }
        $guests = filter_var($fields['guest_count'] ?? null, FILTER_VALIDATE_INT);
        if (!$isProduction && $guests > 0) {
            $requestedPackages = array_intersect_key([
                'Event Planner' => 'event-planner', 'Wedding Planner' => 'wedding-planner', 'Event Coordinator' => 'day-coordinator',
            ], array_flip($services));
            if ($guests > VnvProductionCatalog::MAX_PUBLISHED_GUESTS) {
                foreach ($requestedPackages as $label => $key) {
                    $notes[] = ($key === 'day-coordinator' ? 'Day Coordinator' : $label)
                        . ' (' . VnvProductionCatalog::CUSTOM_GUEST_TIER . ') — Custom quote'
                        . ($key === 'day-coordinator' ? '. ' . VnvProductionCatalog::CUSTOM_COORDINATION : '');
                }
                if ($program === 'ACTIVATION') $notes[] = VnvProductionCatalog::LARGE_EVENT_PRICING;
            } else {
                foreach (VnvProductionCatalog::GUEST_CAPS as $index => $cap) {
                    if ($guests > $cap) continue;
                    foreach ($requestedPackages as $label => $key) {
                        $name = $key === 'day-coordinator' ? 'Day Coordinator' : $label;
                        $priceKey = $key === 'wedding-planner' ? 'event-planner' : $key;
                        $notes[] = $name . ' (' . VnvProductionCatalog::GUEST_TIERS[$index] . ') — $' . number_format(VnvProductionCatalog::PACKAGE_RATES[$priceKey][$index]);
                    }
                    break;
                }
            }
        }
        return ['program' => $program, 'organization_name' => $organization, 'budget_range' => $budget,
            'event_type' => $eventType, 'peak_daily_guests' => $peakGuests, 'event_days' => $eventDays,
            'notes' => implode("\n", $notes)];
    }
}
