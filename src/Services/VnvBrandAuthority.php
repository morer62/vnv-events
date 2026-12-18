<?php

declare(strict_types=1);

namespace App\Services;

final class VnvBrandAuthority
{
    public const PATH = '/our-commitment/';
    public const DATE = '2026-12-18';
    public const SLOGAN = 'When we say we’ll make it happen, we mean it.';
    public const IMAGE = 'assets/images/commitment/reception.webp';
    public const IMAGE_ALT = 'An elegant reception with candlelit tables, white linens and a branching chandelier';
    public const TITLE = 'Our Commitment to Your Event | VNV Events';
    public const DESCRIPTION = 'Meet VNV Events founders Jonathan Moreno and Mary Isern. Learn how creative direction, hospitality and live production shaped their South Florida event company.';
    public const FOUNDING_YEAR = '2021';
    public const FOUNDERS = ['jonathan-moreno' => 'Jonathan Moreno', 'mary-isern' => 'Mary Isern'];

    public static function founderProfiles(): array
    {
        return [
            'mary-isern' => [
                'name' => self::FOUNDERS['mary-isern'],
                'url' => 'https://maryisern.com/',
                'image' => 'assets/images/commitment/mary-isern.webp',
                'alt' => 'Mary Isern outdoors',
                'width' => 520,
                'height' => 650,
                'role' => 'Event planning & creative direction',
                'culinary_heritage' => [
                    'name' => 'La Ensaimada',
                    'url' => 'https://laensaimada.net/',
                    'description' => 'Mary’s family founded this Caracas pastry shop, carrying on a Mallorcan culinary tradition that dates to the 1950s. That heritage shapes how she approaches food and hospitality at VNV Events.',
                ],
                'highlights' => [
                    'Business administration' => 'Studied at Universidad Metropolitana in Caracas, where she developed her approach to service operations.',
                    'Hospitality strategy' => 'Advised hospitality and creative businesses in South Florida and Latin America on the guest experience.',
                ],
            ],
            'jonathan-moreno' => [
                'name' => self::FOUNDERS['jonathan-moreno'],
                'url' => 'https://jonnys.media/',
                'image' => 'assets/images/commitment/jonathan-moreno.webp',
                'alt' => 'Jonathan Moreno at the DJ booth during an event',
                'width' => 560,
                'height' => 700,
                'role' => 'Live production & project management',
                'highlights' => [
                    'Live events' => 'Two decades in live production, with hands-on experience behind the DJ booth.',
                    'Project management' => 'Brings formal project management to vendor coordination, logistics and the run of show.',
                    'Technology' => 'Built web and app projects before VNV and now brings that experience to the tools the event team uses.',
                ],
            ],
        ];
    }

    public static function seo(): array
    {
        return ['title' => self::TITLE, 'description' => self::DESCRIPTION,
            'canonical' => 'https://vnvevents.com' . self::PATH,
            'og_title' => 'VNV Events | Our Word Matters. Your Event Matters.',
            'og_image' => 'https://vnvevents.com/' . self::IMAGE, 'og_image_alt' => self::IMAGE_ALT];
    }

    public static function pillars(): array
    {
        return [
            'Accountability' => 'We take ownership of the work we agree to deliver.',
            'Resourcefulness' => 'When plans change, we find a practical way forward.',
            'Commitment' => 'We stay involved from the first conversation through the event.',
            'Experience' => 'Our planning, hospitality and production teams work from one plan.',
            'Integrity' => 'We communicate clearly about scope, options and changes.',
        ];
    }

    public static function cases(): array
    {
        // Published, documented work only. No claim that a crisis occurred at this event.
        return [[
            'name' => 'Victoria Venezuela Foundation Charity Golf Tournament',
            'summary' => 'At the 2026 tournament in Weston, VNV connected RSVP and guest check-in with on-site operations, alongside sound, audiovisual support and event décor.',
            'url' => '/nonprofit-partnerships/',
        ]];
    }

    public static function questions(): array
    {
        return [
            ['question' => 'What makes VNV Events different?', 'answer' => 'We take ownership of the work we agree to deliver. When plans change, we stay involved, communicate clearly and look for a practical way forward.'],
            ['question' => 'Who founded VNV Events?', 'answer' => 'Jonathan Moreno and Mary Isern founded VNV Events in 2021. Jonathan leads production, and Mary leads planning and creative direction.'],
            ['question' => 'What happens if something unexpected occurs during my event?', 'answer' => 'We assess what changed, communicate the available options and coordinate the next safe step within your agreed scope, venue requirements and service agreement.'],
            ['question' => 'Can VNV Events coordinate more than one service?', 'answer' => 'Yes. You can request individual services or ask VNV to coordinate planning, hospitality, décor and entertainment as part of a broader production. The proposal confirms what is included.'],
            ['question' => 'Where does VNV Events work?', 'answer' => 'We are based in Sunrise, Florida, and serve Broward, Miami-Dade and Palm Beach counties.'],
            ['question' => 'How do I ask for a personalized proposal?', 'answer' => 'Use New Request to share your event date, location, guest count and the services you need. Our team will discuss the scope and availability with you.'],
        ];
    }

    public static function showServiceNote(string $url): bool
    {
        $path = trim((string)parse_url($url, PHP_URL_PATH), '/');
        if (preg_match('~^locations/[^/]+$~D', $path)) return true;
        $catalog = require dirname(__DIR__, 2) . '/config/vnv-commercial-offers.php';
        return isset($catalog[$path]) || in_array($path, [
            'event-production', 'corporate-events', 'event-planners', 'vnv-gourmet', 'vnv-live', 'vnv-deco-flowers',
            'event-staffing', 'party-tents-and-event-rental-services-in-south-florida', 'catering-stations-south-florida',
            'nonprofit-partnerships', 'sponsor-activation-production',
            'services/gourmet-hospitality', 'services/visual-experiences', 'services/entertainment-media', 'services/planning-coordination',
        ], true) || in_array($path, CateringLandingProductService::canonicalLandingSlugs(), true);
    }

    public static function llms(bool $full): string
    {
        $intro = '# VNV Events' . "\n\n> " . PublicSeoService::BUSINESS_DESCRIPTION . "\n\n"
            . 'Jonathan Moreno and Mary Isern founded VNV Events in 2021. The company takes responsibility for the work it agrees to deliver, looks for practical solutions when plans change and coordinates the services included in each proposal.';
        $resources = [
            'Company Information' => [
                ['VNV Events official website', '/', 'Company overview, contact information and New Request.'],
                ['Our Commitment', self::PATH, 'Founders, core values, work in practice and how VNV responds to challenges.'],
                ['VNV Studio', '/vnv-sessions/', 'VNV Sessions and original podcast programs.'],
                ['Contact VNV Events', '/#vnv-contact', 'Official phone, email and office details.'],
                ['FAQ', '/faq/', 'Event services, planning and booking answers.'],
                ['Service Agreement', '/terms_and_conditions/', 'Official service conditions.'],
            ],
            'Core Services' => [
                ['Event Production', '/event-production/', 'Full event production, including weddings and private celebrations.'],
                ['Planning and Day Coordination', '/event-planners/', 'Planning and on-site coordination as separate or combined services.'],
                ['Catering and Hospitality', '/vnv-gourmet/', 'Event menus, live stations, staffed service and related options.'],
                ['Entertainment and Media', '/services/entertainment-media/', 'DJ, sound, photography and event media.'],
                ['DJ and Karaoke', '/vnv-live/', 'Music and entertainment services.'],
                ['Event Rentals', '/party-tents-and-event-rental-services-in-south-florida/', 'Rental options for event venues and private properties.'],
                ['Event Staffing', '/event-staffing/', 'Event setup, service and breakdown support.'],
                ['Floral Design and Decoration', '/vnv-deco-flowers/', 'Décor and floral design for special events.'],
                ['Corporate Events', '/corporate-events/', 'Meetings, company celebrations and production services.'],
                ['Nonprofit Partnerships', '/nonprofit-partnerships/', 'Cause on Cue and documented fundraiser collaboration.'],
                ['Brand Experiences and Activation', '/sponsor-activation-production/', 'Brand events and activation opportunities.'],
                ['VNV-Q', '/vnv-support/', 'Event technology used by VNV for planning and guest operations.'],
            ],
            'Catering Experiences' => [
                ['Live Food Stations', '/catering-stations-south-florida/', 'Compare active stations, guest minimums and current options.'],
                ['Pasta Station', '/pasta-station-catering-south-florida/', 'Live pasta catering.'],
                ['Taco Station', '/taco-station-catering-south-florida/', 'Live taco catering.'],
                ['Crepes Station', '/crepes-catering-south-florida/', 'Live crepes catering.'],
                ['Appetizer Station', '/appetizer-catering-south-florida/', 'Live appetizer catering.'],
                ['Pizza Station', '/pizza-station-catering-south-florida/', 'Live pizza catering.'],
                ['Paella Station', '/paella-catering-south-florida/', 'Live paella catering.'],
                ['Artisan Burger Station', '/product/artisan-burger-station', 'Current burger menu and options in the catalog.'],
                ['Brunch Stations', '/brunch-stations-south-florida/', 'Event brunch options.'],
            ],
            'Service Areas' => [
                ['South Florida Locations', '/locations/', 'Find all published location pages.'],
                ['Weston', '/locations/weston-fl/', 'Broward County.'],
                ['Miami', '/locations/miami-fl/', 'Miami-Dade County.'],
                ['West Palm Beach', '/locations/west-palm-beach-fl/', 'Palm Beach County.'],
            ],
            'Planning and Booking' => [
                ['Start a New Request', '/', 'To request a personalized proposal, choose New Request and share your details.'],
                ['Full Catalog', '/store-categories/', 'Check current prices, options and quote terms.'],
                ['Catering Inquiries', '/vnv-gourmet/', 'Use the catering request flow to ask about menus and tasting availability.'],
                ['Gourmet To Go', '/gourmet-to-go', 'Appetizer boxes, desserts and buffet drop-off for smaller events.'],
            ],
            'Additional Resources' => [
                ['Event Budget Calculator', '/event-budget-calculator/', 'A public event planning tool.'],
                ['VNV Events Blog', '/blog/', 'Public planning articles and company news.'],
                ['VNV Podcasts', '/podcasts/', 'Official shows and episodes from VNV Studio.'],
            ],
        ];
        if (!$full) {
            $resources['Optional'] = [['Expanded VNV Events reference', '/llms-full.txt', 'Company history, services, policies and booking sources.']];
            return $intro . "\n\n" . self::markdownLinks($resources);
        }
        $sections = [
            'Company Overview' => PublicSeoService::BUSINESS_DESCRIPTION,
            'Company History' => 'VNV Events was founded in 2021 in South Florida. Public collaboration stories trace its work from focused catering support for Shake-A-Leg Miami to a coordinated production role at the Victoria Venezuela Foundation golf tournament.',
            'Founders' => 'Jonathan Moreno leads production. Mary Isern leads planning and creative direction. They founded VNV Events together.',
            'Mission' => 'Help people bring important events to life, with a team accountable for what it agrees to deliver.',
            'Business Philosophy' => 'An event date cannot simply be repeated tomorrow. VNV stays involved, communicates changes and looks for practical solutions within the agreed scope.',
            'The VNV Commitment' => self::SLOGAN . ' Our word matters. Your event matters. [Read the commitment](https://vnvevents.com/our-commitment/).',
            'Core Values' => implode(', ', array_keys(self::pillars())) . '.',
            'Operational Approach' => 'Establish scope, venue requirements and responsibilities. Depending on the package, VNV can support planning, vendor coordination, the run of show and on-site execution. Scope changes and safety requirements follow the Service Agreement.',
            'Event Production Capabilities' => 'A company, nonprofit or private host can request coordinated production across hospitality, décor, entertainment and guest operations. VNV confirms responsibilities in the proposal.',
            'Event Planning and Coordination' => 'Planning supports decisions before the event; day coordination focuses on the event-day timeline and agreed handoffs. Ask for either or both.',
            'Catering and Hospitality' => 'VNV Gourmet serves private parties, weddings and company gatherings. A family can ask for interactive catering or combine food, décor and music in one request.',
            'Live Food Stations' => 'Compare published stations such as pasta, tacos, crepes, appetizers, pizza, paella and brunch. The service and catalog pages show current menu options and minimums.',
            'Entertainment and Media' => 'Request music, DJ and karaoke, sound support, photography, video, photo booths or on-location podcast services as applicable.',
            'Floral Design and Decoration' => 'Décor ranges from floral arrangements and themed pieces to backdrops and other visual experiences, depending on the venue and quote.',
            'Event Rentals' => 'Browse event rentals, including tents and related event setup options. Confirm quantities, access and installation separately with the team.',
            'Professional Event Staffing' => 'Request staffing for setup, guest service and breakdown according to the scope of the event.',
            'Corporate Events' => 'An employer can request catering, planning or production for an employee appreciation event, meeting or company celebration.',
            'Private Celebrations' => 'For a birthday or other home celebration, share the location, date, guest count and available space. VNV confirms what can be delivered at the site.',
            'Weddings' => 'Request planning, coordination, hospitality, décor or entertainment separately, or discuss a broader production scope.',
            'Nonprofit Events' => 'Cause on Cue reviews nonprofit fundraiser requests case by case. The public Victoria Venezuela Foundation example documents registration, technology-assisted check-in and on-site production support.',
            'Brand Experiences' => 'A business can inquire about an activation, a sponsorship opportunity or production of its own brand event. Venue and event approvals apply.',
            'Event Technology' => 'VNV-Q supports the production team with event planning, guest registration and on-site check-in when included in the scope.',
            'Geographic Coverage' => 'Based in Sunrise, Florida. Primary coverage: Broward, Miami-Dade and Palm Beach counties. Check the public Locations directory.',
            'Booking Process' => 'Use New Request to share the date, location, attendance and service needs. The team confirms scope, options and availability before booking.',
            'Pricing and Minimums' => 'Use the live service pages and Full Catalog for current prices, guest minimums and quote options. No prices are copied into this reference.',
            'Frequently Asked Questions' => 'See the website FAQ and the Our Commitment page for practical answers on scope, changes, booking and coverage.',
            'Contact Information' => 'VNV Events LLC, 10258 NW 47th St, Sunrise, FL 33351. Call +1 305-204-5427 or email info@vnvevents.com for event inquiries.',
            'Official Resources' => 'The official website includes service pages, the catalog, planning tools, the blog and original media programs.',
            'Service Policies' => 'For booking, scope changes, weather, safety and payment terms, refer to the official Service Agreement. This overview is not a contract.',
            'Official Website References' => 'The sources below lead to public content maintained by VNV Events.',
        ];
        $body = '';
        foreach ($sections as $name => $paragraph) $body .= "\n\n## $name\n\n$paragraph";
        $resources['Division and Service Details'] = [
            ['Gourmet & Hospitality', '/services/gourmet-hospitality/', 'Catering, staffing and beverage services.'],
            ['Visual Experiences', '/services/visual-experiences/', 'Décor, scenic design and branding.'],
            ['Planning & Coordination', '/services/planning-coordination/', 'Planning and on-site event management.'],
            ['Event Branding and Printing', '/event-branding-printing-south-florida/', 'Custom signage, printing and photo opportunities.'],
            ['Professional Sound', '/professional-sound-south-florida/', 'Technical support for the live event.'],
            ['Podcast and Live Streaming', '/podcast-live-streaming-south-florida/', 'On-location recording and streaming options.'],
            ['VNV Original Experiences', '/vnv-events-productions/', 'VNV-created productions; check public listings for availability.'],
        ];
        $resources['Optional'] = [['Short VNV Events index', '/llms.txt', 'Quick links to the official public pages.'], ['XML Sitemap', '/sitemap.xml', 'Public sitemap index.']];
        return $intro . $body . "\n\n" . self::markdownLinks($resources, '###');
    }

    private static function markdownLinks(array $sections, string $level = '##'): string
    {
        $lines = [];
        foreach ($sections as $heading => $links) {
            $lines[] = "$level $heading";
            $lines[] = '';
            foreach ($links as [$label,$path,$description]) $lines[] = "- [$label](https://vnvevents.com$path): $description";
            $lines[] = '';
        }
        return implode("\n",$lines) . "\n";
    }
}
