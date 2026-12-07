<?php

namespace App\Services;

final class VnvProductionCatalog
{
    public const FEE_INCLUDES = 'Every production package includes a VNV planner, a dedicated VNV on-site coordinator and VNV-Q. Your planner builds the budget, vendor schedule and run of show. On each booked event day, your coordinator directs arrivals, setup and program cues. Your team shares the schedule, assignments and approvals in VNV-Q at no extra charge.';
    public const SPONSOR_SCOPE = 'You secure your sponsors. We coordinate the sponsors you confirm, including arrival times, placements and agreed benefits. There is no cap on sponsors or vendors, and their numbers do not change your production fee.';
    public const PRODUCTION_DAY_RULE = 'Use the highest guest count on any one event day to choose your package. Count each additional event day once, even when the daily guest counts differ.';
    public const ADDITIONAL_PRODUCTION_DAY = 1500;
    private const PRODUCTION_RATES = [
        'production-essential' => ['through' => 100, 'tier' => 0],
        'full-event-production' => ['through' => 300, 'tier' => 1],
        'full-event-production-plus' => ['through' => 500, 'tier' => 2],
        'advanced-production' => ['through' => null, 'minimum' => 6500],
    ];
    public const SUPPLIER_COSTS = 'Catering, sound, rentals and event staff beyond the included planner and coordinator are priced separately, even when VNV supplies them.';
    public const DIRECT_COSTS = 'We quote materials, fabrication, rentals, extra staff, installation, technical services and third-party costs separately. You approve those costs before we commit to them.';
    public const GUEST_TIERS = ['Up to 100 guests', '101–300 guests', '301–500 guests'];
    public const MAX_PUBLISHED_GUESTS = 500;
    public const GUEST_CAPS = [100, 300, self::MAX_PUBLISHED_GUESTS];
    // 500 remains in Plus; custom scope begins with the next guest.
    public const CUSTOM_GUEST_TIER = '501+ guests';
    public const CUSTOM_COORDINATION = 'Includes at least two coordinators plus assistants.';
    public const LARGE_EVENT_PRICING = 'For more than 500 guests, we prepare a custom quote.';
    public const PACKAGE_RATES = [
        'event-planner' => [1500, 2950, 3750],
        'day-coordinator' => [850, 1400, 1750],
    ];
    public const PACKAGE_SLUGS = [
        'event-planner' => 'event-planner-packages',
        'wedding-planner' => 'wedding-planner-packages',
        'day-coordinator' => 'day-coordinator-packages',
    ];
    public const PLANNING_DETAILS = 'We manage your budget and timeline, select and coordinate vendors, and track checklists, RSVPs and follow-up in VNV-Q.';
    public const PLANNING_EXTRAS = 'Additional planning meetings are $150 each. Add a welcome party, rehearsal, brunch or another event day to the program for $500 per additional day.';
    public const COORDINATION_DETAILS = 'A dedicated coordinator leads vendor arrivals, setup, the timeline and guest flow, and resolves on-site issues. Each tier covers one event day with up to 10 on-site hours.';
    public const COORDINATION_EXTRAS = 'Additional on-site hours are $180 each. Each additional event day costs 75% of your selected tier.';

    public static function services(): array
    {
        $services = [
            'event-planner' => [
                'name' => 'Event Planner', 'tiers' => array_combine(self::GUEST_TIERS, self::PACKAGE_RATES['event-planner']),
                'summary' => 'Plan a private celebration, fundraiser or corporate event with one budget, a vendor plan and a schedule your team can follow.',
                'details' => self::PLANNING_DETAILS, 'extras' => self::PLANNING_EXTRAS,
                'route' => 'event-planners', 'image' => 'assets/images/planner2.jpg',
            ],
            'wedding-planner' => [
                'name' => 'Wedding Planner', 'tiers' => array_combine(self::GUEST_TIERS, self::PACKAGE_RATES['event-planner']),
                'summary' => 'Plan your ceremony and reception together, from vendor selection and etiquette to guest accommodations and the wedding timeline.',
                'details' => self::PLANNING_DETAILS, 'extras' => self::PLANNING_EXTRAS,
                'route' => 'event-planners', 'image' => 'assets/images/planner1.jpg',
            ],
            'day-coordinator' => [
                'name' => 'Day Coordinator', 'tiers' => array_combine(self::GUEST_TIERS, self::PACKAGE_RATES['day-coordinator']),
                'summary' => 'Hand your finished schedule to a dedicated on-site coordinator who runs the event day.',
                'details' => self::COORDINATION_DETAILS, 'extras' => self::COORDINATION_EXTRAS,
                'route' => 'event-planners', 'image' => 'assets/images/planner3.jpg',
            ],
            'production-essential' => [
                'name' => 'Production Essential',
                'summary' => 'Your VNV planner works with your vendor’s planner to agree on timing and responsibilities. Your dedicated VNV coordinator runs the event day.',
                'deliverables' => [
                    'A working budget and a shared schedule in VNV-Q showing who supplies each item, when it arrives and who approves changes.',
                    'A timed run of show covering guest arrival, service and program cues, with a named contact for each handoff.',
                    'On-site direction of setup, check-in and the program, including handoffs to your vendors and confirmed sponsors.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/corp2.jpg',
            ],
            'full-event-production' => [
                'name' => 'Full Event Production',
                'summary' => 'Your VNV planner aligns your venue, vendors and program. Your on-site coordinator directs setup, guest flow and the show from one schedule.',
                'deliverables' => [
                    'An itemized working budget and vendor options with prices for your approval.',
                    'A vendor schedule showing what each provider supplies, when they arrive and who handles setup.',
                    'A timed run of show and rehearsal plan covering speaker cues, microphone handoffs and service breaks. Your team receives the approved schedule, contacts and assignments in VNV-Q.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/productions/hero-productions.jpg',
            ],
            'full-event-production-plus' => [
                'name' => 'Full Event Production Plus',
                'summary' => 'Your VNV planner and on-site coordinator organize check-in, service and program timing for a larger audience.',
                'deliverables' => [
                    'An arrival plan showing where check-in lanes open, who verifies entry and who resolves guest-list exceptions.',
                    'A vendor and sponsor schedule with load-in windows, artwork deadlines and agreed placements.',
                    'A timed run of show in VNV-Q that your coordinator uses to direct guest services, speakers and vendor handoffs on site.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/corp4.jpg',
            ],
            'advanced-production' => [
                'name' => 'Advanced & Large-Scale Production',
                'summary' => 'Your VNV planner and on-site coordinator connect the guest, vendor and show teams through one master schedule. Your proposal identifies the crew and resources for the crowd you expect.',
                'deliverables' => [
                    'A master run of show with a schedule for each day, venue or operating area in scope.',
                    'A load-in, changeover and load-out plan showing when crews, vendors and equipment move between spaces.',
                    'A list of team leads, handoff times and escalation contacts so changes reach the right people across the event.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/corp3.jpg',
            ],
            'brand-activation' => [
                'name' => 'Brand Activation Management', 'price' => '$1,500 for the first event day + $500 for each additional day',
                'summary' => 'We plan your standalone activation, vendor specifications, installation schedule and handoff. When VNV produces your event, its activation is included in the production fee.',
                'route' => 'sponsor-activation-production', 'image' => 'assets/video/production-films/v4/trade-show-booth.webp',
            ],
            'sponsorship-opportunities' => [
                'name' => 'Sponsorship Opportunities', 'price' => 'Custom pricing',
                'summary' => 'Sponsorship rights and benefits are priced for the specific event, audience, available inventory and organizer approval.',
                'route' => 'sponsor-activation-production', 'image' => 'assets/images/case-studies/victoria-venezuela-2026-P4794.webp',
            ],
            'vnv-q-demo' => [
                'name' => 'VNV-Q Event Software', 'price' => 'Included within the agreed scope',
                'summary' => 'Your producers, guest desk and partners share the tools and permissions specified in your agreement.',
                'route' => 'vnv-support', 'image' => 'assets/video/production-films/v8/cuebook.webp',
            ],
        ];

        $previousCap = 0;
        foreach (self::PRODUCTION_RATES as $slug => $rate) {
            $cap = $rate['through'];
            $price = '$' . number_format(self::productionFee($rate));
            $services[$slug]['price'] = $cap === null ? 'Custom quote · from ' . $price : $price;
            $range = $cap === null ? ($previousCap + 1) . '+' : ($previousCap ? ($previousCap + 1) . '–' . $cap : 'Up to ' . $cap);
            $services[$slug]['eligibility'] = $range . ' guests on the busiest event day.';
            $services[$slug]['additional_days'] = $cap === null
                ? 'Your custom proposal prices the first day and each additional event day.'
                : '+$' . number_format(self::ADDITIONAL_PRODUCTION_DAY) . ' for each additional event day.';
            $previousCap = $cap;
        }

        foreach ($services as $slug => &$service) {
            if (isset($service['tiers'])) {
                $service['product_slug'] = self::PACKAGE_SLUGS[$slug];
                $service['tier_inclusions'] = $slug === 'day-coordinator'
                    ? ['Dedicated coordinator', 'Coordinator + one assistant', 'Coordinator + one assistant']
                    : ['Up to 3 scheduled planning meetings', 'Up to 5 scheduled planning meetings', 'Up to 6 scheduled planning meetings'];
                $service['quote_tier'] = [
                    'label' => self::CUSTOM_GUEST_TIER, 'price' => 'Custom quote',
                    'details' => $slug === 'day-coordinator' ? self::CUSTOM_COORDINATION : 'We scope the planning team and scheduled meetings for your event.',
                ];
                $service['price'] = 'Starting at $' . number_format(reset($service['tiers']));
            }
            $service['request_service'] = $slug;
        }
        unset($service);
        return $services;
    }

    public static function productionQuote(int $peakGuests, int $eventDays): array
    {
        if ($peakGuests < 1 || $eventDays < 1) {
            throw new \InvalidArgumentException('Enter a positive daily guest count and event day count.');
        }
        foreach (self::PRODUCTION_RATES as $service => $rate) {
            if ($rate['through'] !== null && $peakGuests > $rate['through']) {
                continue;
            }
            $additionalDay = $rate['through'] === null ? null : self::ADDITIONAL_PRODUCTION_DAY;
            $fee = self::productionFee($rate);
            if ($additionalDay !== null && $eventDays - 1 > intdiv(PHP_INT_MAX - $fee, $additionalDay)) {
                throw new \InvalidArgumentException('Event day count exceeds the supported range.');
            }
            return [
                'service' => $service, 'first_day' => $fee, 'additional_day' => $additionalDay,
                'days' => $eventDays, 'total' => $additionalDay === null ? null : $fee + ($eventDays - 1) * $additionalDay,
            ];
        }
        throw new \LogicException('The production catalog requires an open-ended guest tier.');
    }

    private static function productionFee(array $rate): int
    {
        if (!isset($rate['tier'])) return $rate['minimum'];
        $tier = $rate['tier'];
        return self::PACKAGE_RATES['event-planner'][$tier] + self::PACKAGE_RATES['day-coordinator'][$tier];
    }

    public static function phases(): array
    {
        return [
            ['name' => 'Discover', 'summary' => 'Identify your audience, purpose, budget and the decision that will make the event worth doing.'],
            ['name' => 'Design the Scope', 'summary' => 'Agree on deliverables, priorities, approvals and the people responsible for each part.'],
            ['name' => 'Build the System', 'summary' => 'Select vendors, prepare the run of show and give your team its schedule, tasks and guest workflow.'],
            ['name' => 'Produce the Event', 'summary' => 'For production bookings, your VNV on-site coordinator uses the approved schedule to direct setup, guest arrivals, vendor handoffs and show cues.'],
            ['name' => 'Close & Recap', 'summary' => 'Reconcile the work, deliver the agreed reporting and record what should change next time.'],
        ];
    }
}
