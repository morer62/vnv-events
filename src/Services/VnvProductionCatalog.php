<?php

namespace App\Services;

final class VnvProductionCatalog
{
    public const FEE_INCLUDES = 'The fixed fee covers your producer and the plans in your approved proposal, including the run of show for the work you book. In VNV-Q, your team can see the schedule, who owns each task and which decisions need approval.';
    public const SUPPLIER_COSTS = 'Catering, sound, staffing and rentals are priced separately, even when VNV supplies them.';
    public const DIRECT_COSTS = 'We quote materials, fabrication, rentals, extra staff, installation, technical services and third-party costs separately. You approve those costs before we commit to them.';
    public const GUEST_TIERS = ['Up to 75 guests', '76–150 guests', '151–250 guests', '251–500 guests'];
    public const MAX_PUBLISHED_GUESTS = 500;
    public const GUEST_CAPS = [75, 150, 250, self::MAX_PUBLISHED_GUESTS];
    public const CUSTOM_GUEST_TIER = '501+ guests';
    public const CUSTOM_COORDINATION = 'Includes at least two coordinators plus assistants.';
    public const LARGE_EVENT_PRICING = 'For more than 500 guests, we prepare a custom quote.';
    public const PACKAGE_RATES = [
        'event-planner' => [1500, 2250, 2950, 3750],
        'wedding-planner' => [1950, 2750, 3450, 4250],
        'day-coordinator' => [850, 1100, 1400, 1750],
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
                'name' => 'Wedding Planner', 'tiers' => array_combine(self::GUEST_TIERS, self::PACKAGE_RATES['wedding-planner']),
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
                'name' => 'Production Essential', 'price' => '$1,950',
                'summary' => 'Your team runs the event. A VNV producer plans one part of it and gives your team the instructions to carry it out.',
                'eligibility' => 'One agreed assignment for one event day, such as guest check-in, a sponsor desk or a speaker program.',
                'deliverables_heading' => 'What you receive for your chosen assignment',
                'deliverables' => [
                    'For a check-in assignment, you get an arrival plan showing where guests line up, how staff verify entry and who handles exceptions.',
                    'For a speaker program, you get the speaking order, time slots and cues for stage and microphone handoffs.',
                    'For a sponsor desk, you get a sponsor arrival list, arrival windows and instructions for directing each sponsor to its space.',
                    'For the assignment you choose, we deliver the schedule, responsibilities and handoff instructions in VNV-Q.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/corp2.jpg',
            ],
            'full-event-production' => [
                'name' => 'Full Event Production', 'price' => '$3,500',
                'summary' => 'One dedicated producer plans the whole event with you, from budget and vendor selection through rehearsal and handoff to the event-day team.',
                'eligibility' => 'One day at one venue, up to 300 guests, up to 10 sponsors and no paid ticketing. VNV supplies any catering, sound and staffing you need.',
                'deliverables' => [
                    'An itemized working budget and vendor options with prices for your approval.',
                    'A vendor schedule showing what each provider supplies, when they arrive and who handles setup.',
                    'A timed run of show and rehearsal plan covering speaker cues, microphone handoffs and service breaks. Your team receives the approved schedule, contacts and assignments in VNV-Q.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/productions/hero-productions.jpg',
            ],
            'full-event-production-plus' => [
                'name' => 'Full Event Production Plus', 'price' => '$4,500',
                'summary' => 'You get the full production plan plus the extra guest, sponsor, ticketing or outside-vendor work your event requires.',
                'eligibility' => 'For one day at one venue, choose Plus if you have 301 to 500 guests, more than 10 sponsors, paid ticketing, or an outside provider for catering, sound or staffing. Any one condition is enough. Above 500 guests we quote Advanced.',
                'deliverables_heading' => 'What your producer adds, as applicable',
                'deliverables' => [
                    'For 301 to 500 guests, we map arrival flow, check-in lanes and guest desk assignments.',
                    'For more than 10 sponsors, we track each sponsor’s agreed placements, artwork deadlines and delivery.',
                    'For paid ticketing, we plan which tickets grant entry, how staff verify them and who handles exceptions.',
                    'For outside catering, sound or staffing, we confirm arrival windows, setup requirements and handoffs with those providers.',
                ],
                'route' => 'event-production', 'image' => 'assets/images/corp4.jpg',
            ],
            'advanced-production' => [
                'name' => 'Advanced & Large-Scale Production', 'price' => 'Custom quote · from $6,500',
                'summary' => 'A lead producer connects the schedules for each day, venue or operating team so crews know when and where to hand over.',
                'eligibility' => 'Multiple days, multiple venues or more than 500 guests. Your proposal sets one fixed fee for the agreed project.',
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

        foreach ($services as $slug => &$service) {
            if (isset($service['tiers'])) {
                $service['product_slug'] = self::PACKAGE_SLUGS[$slug];
                $service['tier_inclusions'] = $slug === 'day-coordinator'
                    ? ['Dedicated coordinator', 'Dedicated coordinator', 'Includes one assistant coordinator', 'Includes one assistant coordinator']
                    : ['Up to 3 scheduled planning meetings', 'Up to 4 scheduled planning meetings', 'Up to 5 scheduled planning meetings', 'Up to 6 scheduled planning meetings'];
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

    public static function phases(): array
    {
        return [
            ['name' => 'Discover', 'summary' => 'Identify your audience, purpose, budget and the decision that will make the event worth doing.'],
            ['name' => 'Design the Scope', 'summary' => 'Agree on deliverables, priorities, approvals and the people responsible for each part.'],
            ['name' => 'Build the System', 'summary' => 'Select vendors, prepare the run of show and give your team its schedule, tasks and guest workflow.'],
            ['name' => 'Produce the Event', 'summary' => 'Hand the approved schedule and assignments to the event team. A separately booked Day Coordinator runs the on-site schedule.'],
            ['name' => 'Close & Recap', 'summary' => 'Reconcile the work, deliver the agreed reporting and record what should change next time.'],
        ];
    }
}
