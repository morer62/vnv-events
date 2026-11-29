<?php

namespace App\Services;

final class VnvCommercialIntake
{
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
        $guests = filter_var($fields['guest_count'] ?? null, FILTER_VALIDATE_INT);
        if ($guests > 0) {
            $requestedPackages = array_intersect_key([
                'Event Planner' => 'event-planner', 'Wedding Planner' => 'wedding-planner', 'Event Coordinator' => 'day-coordinator',
            ], array_flip($services));
            if ($guests > VnvProductionCatalog::MAX_PUBLISHED_GUESTS) {
                foreach ($requestedPackages as $label => $key) {
                    $notes[] = ($key === 'day-coordinator' ? 'Day Coordinator' : $label)
                        . ' (' . VnvProductionCatalog::CUSTOM_GUEST_TIER . ') — Custom quote'
                        . ($key === 'day-coordinator' ? '. ' . VnvProductionCatalog::CUSTOM_COORDINATION : '');
                }
                if (in_array($program, ['ACTIVATION','CORPORATE'], true)) $notes[] = VnvProductionCatalog::LARGE_EVENT_PRICING;
            } else {
                foreach (VnvProductionCatalog::GUEST_CAPS as $index => $cap) {
                    if ($guests > $cap) continue;
                    foreach ($requestedPackages as $label => $key) {
                        $name = $key === 'day-coordinator' ? 'Day Coordinator' : $label;
                        $notes[] = $name . ' (' . VnvProductionCatalog::GUEST_TIERS[$index] . ') — $' . number_format(VnvProductionCatalog::PACKAGE_RATES[$key][$index]);
                    }
                    break;
                }
            }
        }
        return ['program' => $program, 'organization_name' => $organization, 'budget_range' => $budget,
            'event_type' => $eventType, 'notes' => implode("\n", $notes)];
    }
}
