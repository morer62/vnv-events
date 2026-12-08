<?php

$divisions = [
    'gourmet-hospitality' => [
        'name' => 'Gourmet & Hospitality',
        'icon' => 'utensils',
        'accent' => 'herbs',
        'summary' => 'Catering, live food stations, bar and event staffing.',
        'image' => 'assets/images/service_photos/pasta_station_1.webp',
        'alt' => 'A staffed pasta station with chafing dishes and serving plates',
        'landing' => ['name' => 'Gourmet & Hospitality', 'url' => 'services/gourmet-hospitality/'],
    ],
    'visual-experiences' => [
        'name' => 'Visual Experiences',
        'icon' => 'wand-magic-sparkles',
        'accent' => 'orchid',
        'summary' => 'Décor, scenic design, branded displays and lighting.',
        'image' => 'assets/images/commercial-2027/visual.webp',
        'alt' => 'Floral arch at an outdoor event',
        'landing' => ['name' => 'Visual Experiences', 'url' => 'services/visual-experiences/'],
    ],
    'entertainment-media' => [
        'name' => 'Entertainment & Media',
        'icon' => 'camera-retro',
        'accent' => 'ocean',
        'summary' => 'DJ, audio, photography, video and podcast production.',
        'image' => 'assets/images/commercial-2027/media.webp',
        'alt' => 'Event photography of a couple with a veil in motion',
        'landing' => ['name' => 'Entertainment & Media', 'url' => 'services/entertainment-media/'],
    ],
    'event-production' => [
        'name' => 'Event Production',
        'icon' => 'clipboard-check',
        'accent' => 'amber',
        'summary' => 'Planning, coordination, logistics and on-site execution.',
        'image' => 'assets/images/commercial-2027/production.webp',
        'alt' => 'A staged event with projection, uplighting and a live performance',
        'landing' => [
            'name' => 'Planning & Coordination',
            'url' => 'services/planning-coordination/',
            'summary' => 'Event planning, day-of coordination and venue logistics.',
            'subdivisions' => ['planning-coordination', 'logistics-infrastructure'],
        ],
    ],
];

// Editorial content for the four division landing pages. Service URLs and card
// imagery still come from the subdivision catalog below.
$divisionEditorial = [
    'gourmet-hospitality' => [
        'meta_description' => 'Live food stations, catering menus, bar and event staff for South Florida events. One team for food and hospitality.',
        'eyebrow' => 'VNV Gourmet & Hospitality',
        'title_before' => 'Catering & ',
        'title_accent' => 'hospitality',
        'title_after' => ' for South Florida events',
        'subtitle' => 'Food stations, catering menus, bar and staff, planned by one team.',
        'hero_image' => 'assets/images/vnv-gourmet-hero-small-fast.webp',
        'hero_alt' => 'Catering spread prepared for a VNV Gourmet event',
        'pillars' => [
            ['title' => 'Prepared in front of your guests', 'description' => 'Our live stations are cooked and served on site.'],
            ['title' => 'Food, bar and staff together', 'description' => 'One plan for the menu, the bar and the people serving it.'],
            ['title' => 'Menus built around your event', 'description' => 'Options shaped by your guests, your venue and your timing.'],
        ],
        'services_heading' => 'What are you serving?',
        'services' => [
            ['key' => 'live-food-stations', 'description' => 'Pasta, crepes, tacos and other chef-led stations, served live.'],
            ['key' => 'catering', 'name' => 'Catering Menus', 'description' => 'Full catering for weddings, private parties and corporate events.'],
            ['key' => 'corporate-boxed-meals', 'description' => 'Individually packed meals for meetings and office events.'],
            ['key' => 'gourmet-to-go', 'description' => 'Chef-prepared trays and boxes for pickup, with delivery options by address.'],
            ['key' => 'bar-beverage', 'description' => 'Bartenders and bar setup for your guests.'],
            ['key' => 'event-staffing', 'description' => 'Servers and staff for setup, service and breakdown.'],
        ],
        'featured' => [
            ['name' => 'Pasta Station', 'description' => 'Pasta and sauces prepared to order for each guest.', 'url' => 'pasta-station-catering-south-florida/', 'image' => 'assets/images/service_photos/pasta_station_1.webp', 'alt' => 'Pasta station prepared for service'],
            ['name' => 'Appetizer Station', 'description' => 'Seven chef-made bites per guest to open the night.', 'url' => 'appetizer-catering-south-florida/', 'image' => 'assets/images/vnv-gourmet-to-go/signature-appetizer-box.webp', 'alt' => 'Assorted appetizer bites'],
            ['name' => 'Crepes Station', 'description' => 'Sweet and savory crepes made on the spot.', 'url' => 'crepes-catering-south-florida/', 'image' => 'assets/images/service_photos/crepes_station_1.webp', 'alt' => 'Crepes prepared for service'],
            ['name' => 'Taco Station', 'description' => "Tacos built fresh with your guests' choice of fillings.", 'url' => 'taco-station-catering-south-florida/', 'image' => 'assets/images/service_photos/tacos.webp', 'alt' => 'Tacos prepared for service'],
        ],
    ],
    'visual-experiences' => [
        'meta_description' => 'Décor, florals, backdrops, lighting and LED for South Florida events. Designed and set up by the VNV team.',
        'eyebrow' => 'VNV Visual Experiences',
        'title_before' => 'Décor & ',
        'title_accent' => 'visual experiences',
        'title_after' => '',
        'subtitle' => 'Florals, backdrops, lighting and LED that turn a venue into your event.',
        'hero_image' => 'assets/images/deco8.jpeg',
        'hero_alt' => 'An event room set with floral arrangements and string lights',
        'pillars' => [
            ['title' => 'Designed around your theme', 'description' => 'Every piece starts from your style, colors and story.'],
            ['title' => 'Set up by our team', 'description' => 'Installation and breakdown coordinated for your event.'],
            ['title' => 'Made for the photos', 'description' => 'Spaces your guests will want to stand in.'],
        ],
        'services_heading' => 'How should your event look?',
        'services' => [
            ['key' => 'decor-floral-design', 'description' => 'Florals, centerpieces and arches styled to your theme.'],
            ['key' => 'immersive-experiences', 'name' => 'Immersive Experiences & Photo Sets', 'description' => 'Themed rooms and photo sets your guests walk into.'],
            ['key' => 'backdrops-scenic-design', 'description' => 'Backdrops, draping and scenic pieces that frame the room.'],
            ['key' => 'event-branding-printing', 'description' => 'Neon signs, welcome boards and printed pieces with your name or brand.'],
        ],
    ],
    'entertainment-media' => [
        'meta_description' => 'DJs, sound, photo booths, photography, video and live streaming for South Florida events.',
        'eyebrow' => 'VNV Entertainment & Media',
        'title_before' => 'Entertainment & ',
        'title_accent' => 'media',
        'title_after' => '',
        'subtitle' => 'Music that sets the energy, and photo and video that keep the night.',
        'hero_image' => 'assets/images/case-studies/victoria-venezuela-2026-P4316.webp',
        'hero_alt' => 'Speaker using a microphone at the Victoria Venezuela Foundation golf tournament',
        'pillars' => [
            ['title' => 'DJs who read the room', 'description' => 'The music follows your crowd, not a fixed playlist.'],
            ['title' => 'Sound set up for your space', 'description' => 'Audio planned for your venue, speeches and show.'],
            ['title' => "Content you'll actually use", 'description' => 'Photos and video ready to share after your event.'],
        ],
        'services_heading' => 'Set the energy',
        'services' => [
            ['key' => 'dj-music', 'url' => 'vnv-live/', 'description' => 'DJs, karaoke and live music for every kind of crowd.'],
            ['key' => 'professional-audio', 'description' => 'Speakers, mics and sound for speeches and shows.'],
            ['key' => 'photo-booth-experiences', 'description' => 'Print, 360° and glam booths your guests line up for.'],
            ['key' => 'photography', 'description' => 'The big moments and the small details, captured.'],
            ['key' => 'videography', 'description' => 'Highlight films and full coverage of your event.'],
            ['key' => 'live-streaming', 'description' => "Bring guests who can't be there into the room."],
            ['key' => 'content-production', 'description' => 'Reels and branded content made from your event.'],
            ['key' => 'led-digital-experiences', 'description' => 'LED screens for content, sponsors and live feeds.'],
            ['key' => 'lighting-special-effects', 'description' => 'Lighting and effects that change the mood of the room.'],
            ['key' => 'staging-dance-floors', 'description' => 'Stages and dance floors sized to your venue.'],
        ],
    ],
    'event-production' => [
        'meta_description' => 'Event planning, day-of coordination and logistics for South Florida events, with VNV-Q keeping everyone on one plan.',
        'eyebrow' => 'VNV Planning & Coordination',
        'title_before' => 'Planning & ',
        'title_accent' => 'coordination',
        'title_after' => '',
        'subtitle' => 'A planner before the event, a coordinator on the day, and one shared plan.',
        'hero_image' => 'assets/images/case-studies/victoria-venezuela-2026-P4189.webp',
        'hero_alt' => 'Event registration team coordinating guests at the Victoria Venezuela Foundation golf tournament',
        'pillars' => [
            ['title' => 'One plan, one timeline', 'description' => 'Budget, vendors and schedule in one place.'],
            ['title' => 'One point of contact', 'description' => 'Your planner keeps vendors moving in the same direction.'],
            ['title' => 'Someone in charge on the day', 'description' => 'A dedicated coordinator runs the schedule on site.'],
        ],
        'services_heading' => 'How much help do you need?',
        'services' => [
            ['key' => 'planning-coordination', 'name' => 'Event Planning', 'description' => 'A planner who builds the budget, vendors and timeline with you.'],
            ['key' => 'planning-coordination', 'name' => 'Day-of Coordination', 'description' => 'A coordinator who runs your schedule on the event day.'],
            ['key' => 'full-event-production', 'image' => 'assets/images/case-studies/victoria-venezuela-2026-P4189.webp', 'alt' => 'Event registration team coordinating guests at the Victoria Venezuela Foundation golf tournament', 'description' => 'For larger events that need full production management.'],
            ['key' => 'logistics-infrastructure', 'description' => 'Tents, rentals and setup logistics for your venue.'],
        ],
        'platform' => ['title' => 'Powered by VNV-Q', 'description' => 'Your budget, vendors and timeline in one client portal, shared with your planner.', 'url' => 'vnv-support', 'link' => 'How VNV-Q works'],
    ],
];

$subdivisions = [
    'gourmet-hospitality' => [
        'catering' => [
            'name' => 'Catering',
            'url' => 'vnv-gourmet/',
            'card' => ['store-category-catering.jpg', 'A catered buffet with several dishes', 'Full-service menus for weddings, private parties and corporate gatherings.', 'View catering menus', 'hors-doeuvres-21-77-per-guest-min-25', 'Appetizers'],
            'products' => ['hors-doeuvres-21-77-per-guest-min-25', 'brunch-specials', 'corporate-team-appreciation-catering-22-5-p-p-min-50', 'vnv-events-entree-sides-from-18-00-per-guest-min-25', 'seasonal-holiday-catering-minimum-15-guests-pricing-is-per-person', 'luxury-caviar-bar-experience', 'candy-cart'],
            'request' => [['catering', 'Catering'], ['appetizers', 'Appetizers'], ['brunch-stations', 'Brunch Stations'], ['entr-es-sides', 'Entrées & Sides'], ['sushi-boat-packages', 'Sushi Boat Packages']],
        ],
        'live-food-stations' => [
            'name' => 'Live Food Stations',
            'url' => 'catering-stations-south-florida/',
            'card' => ['service_photos/paella_station.webp', 'A paella station set up for guests beside the water', 'Chef-led pasta, paella, brunch and other stations prepared for your guests.', 'Explore food stations', 'pasta-station'],
            'products' => ['pasta-station', 'taco-station', 'pizza-station', 'paella-tapas-station-from-27-77-per-guest-min-25', 'crepes-station-1999-per-guest-25-guest-minimum-buffet-style', 'artisan-burger-station', 'shawarma-station', 'salad-station-19-77-per-guest-minimum-25-guests', 'd-e-s-s-e-r-t-s-19-00-per-guest-min-25'],
            'request' => [['pasta-station', 'Pasta Station'], ['taco-station', 'Taco Station'], ['pizza-station', 'Pizza Station'], ['paella-station', 'Paella Station'], ['crepes-station', 'Crepes Station'], ['artisan-burger-station', 'Artisan Burger Station'], ['shawarma-station', 'Shawarma Station'], ['salad-station', 'Salad Station'], ['dessert-station', 'Desserts']],
        ],
        'corporate-boxed-meals' => [
            'name' => 'Corporate Boxed Meals',
            'url' => 'corporate-boxed-meals-south-florida/',
            // Illustrative photograph by Monta Briede, https://www.pexels.com/photo/17441944/.
            'card' => ['commercial-2027/boxed-lunches.jpg', 'Croissant sandwiches in individual takeout boxes', 'Individually packaged meals for meetings, conferences and office teams.', 'View boxed meal options', 'corporate-boxed-meals'],
            'products' => ['corporate-boxed-meals'],
            'request' => [['corporate-boxed-meals', 'Corporate Boxed Meals']],
        ],
        'gourmet-to-go' => [
            'name' => 'Gourmet To Go',
            'url' => 'gourmet-to-go',
            'card' => ['vnv-gourmet-to-go/signature-appetizer-box.webp', 'An appetizer box with an assortment of small bites', 'Prepared appetizers, breakfast bites and dessert boxes for smaller gatherings.', 'View To Go menus', 'appetizer-box', 'Appetizer boxes'],
            'products' => ['appetizer-box', 'appetizer-box-breakfast-brunch', 'dessert-box', 'brazo-gitano'],
            'request' => [['gourmet-to-go', 'Gourmet To Go']],
        ],
        'bar-beverage' => [
            'name' => 'Bar & Beverage',
            'url' => 'bar-bartending-services-south-florida/',
            'card' => ['staffing2.jpg', 'A bartender pouring a drink', 'Bartenders and bar setup for private parties and corporate events.', 'View bar services', 'drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event', 'Bartending'],
            'products' => ['drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event'],
            'request' => [['bartenders', 'Bartenders']],
        ],
        'event-staffing' => [
            'name' => 'Event Staffing',
            'url' => 'event-staffing/',
            'card' => ['staffing3.jpg', 'A server attending guests at a dining table', 'Servers and event staff for setup, guest service and breakdown.', 'View staffing services', 'professional-servers', 'Servers'],
            'products' => ['professional-servers'],
            'request' => [['professional-servers', 'Professional Servers']],
        ],
    ],
    'visual-experiences' => [
        'decor-floral-design' => [
            'name' => 'Décor & Floral Design',
            'url' => 'vnv-deco-flowers/',
            'card' => ['deco6.png', 'A close view of a floral arrangement', 'Florals, balloon installations and tablescapes built around your event.', 'Explore décor options'],
            'products' => ['balloon-arch', 'natural-flower-arrangements-price-of-flowers-is-not-included', 'elegant-candle-set-glass-cylinder-vases-with-candles', 'hanging-greenery-installations', 'luxury-table-decoration-service-price-per-hour'],
            'request' => [['flower-decorations-arrangements', 'Flower Decorations & Arrangements'], ['wedding-arches', 'Wedding Arches'], ['balloon-decorations', 'Balloon Decorations'], ['balloon-d-cor', 'Balloon Décor'], ['chandeliers', 'Chandeliers']],
            'reference' => 'vnv-deco-flowers/',
        ],
        'immersive-experiences' => [
            'name' => 'Immersive Experiences',
            'url' => 'immersive-event-experiences/',
            'card' => ['production2.jpg', 'An event space with dramatic lighting and scenic elements', 'Photo rooms and themed spaces designed for guests to step inside.', 'View immersive experiences', 'immersive-photo-rooms', 'Photo rooms'],
            'products' => ['immersive-photo-rooms'],
            'request' => [['immersive-experiences', 'Immersive Experiences']],
        ],
        'custom-photo-sets' => [
            'name' => 'Custom Photo Sets',
            'url' => 'immersive-event-experiences/',
            'card' => ['deco4.png', 'A floral installation in front of a draped backdrop', 'Branded photo moments, themed sets and red-carpet installations.', 'Explore photo set concepts'],
            'products' => [],
            'request' => [['custom-photo-sets', 'Custom Photo Sets']],
            'concepts' => [['magazine-cover-photo-set', 'Magazine cover experiences and illuminated cabins'], ['themed-scenic-office', 'Themed photography environments'], ['sponsor-activation-set', 'Sponsor photo installations']],
        ],
        'backdrops-scenic-design' => [
            'name' => 'Backdrops & Scenic Design',
            'url' => 'backdrops-scenic-design-south-florida/',
            'card' => ['deco5.jpg', 'A custom outdoor backdrop with gold panels and florals', 'Custom backdrops, draping and scenic elements for stages and entrances.', 'View backdrops', 'custom-foam-board-or-fabric-backdrops', 'Custom backdrops'],
            'products' => ['custom-foam-board-or-fabric-backdrops', 'event-drapes-curtains', 'luxury-event-backdrops-champagne-wall-grass-wall-floral-walls', 'fabric-ceiling-draping-price-per-linear-foot'],
            'request' => [['backdrops-draping', 'Backdrops & Draping']],
            'concepts' => [['themed-scenic-office', 'Modular scenic panels and themed walls']],
        ],
        'event-branding-printing' => [
            'name' => 'Event Branding & Printing',
            'url' => 'event-branding-printing-south-florida/',
            'card' => ['planner5.jpg', 'An event sign displayed on an easel', 'Printed signs, booth graphics and branded finishes for live events.', 'Explore print options', 'custom-welcome-boards-seating-charts', 'Welcome boards'],
            'products' => ['custom-neon-signs', 'custom-welcome-boards-seating-charts', 'custom-dance-floor-wraps'],
            'request' => [['event-branding-printing', 'Event Branding & Printing'], ['welcome-boards-seating-charts', 'Welcome Boards & Seating Charts']],
            'reference' => 'sponsor-activation-production/',
            'concepts' => [['sponsor-activation-set', 'Printed panels, banners and sponsor signage']],
        ],
        'led-digital-experiences' => [
            'name' => 'LED & Digital Experiences',
            'url' => 'product-category/led-digital-experiences/',
            'card' => ['production4.jpg', 'A conference audience facing a large stage display', 'LED walls, video displays and illuminated installations for events.', 'Explore display options', 'led-screen-rental-high-definition-displays-for-your-event', 'LED screens'],
            'products' => ['led-screen-rental-high-definition-displays-for-your-event'],
            'request' => [['led-digital-experiences', 'LED & Digital Experiences']],
            'concepts' => [['modular-led-tunnel', 'Modular RGB and illuminated entrance tunnels']],
        ],
        'lighting-special-effects' => [
            'name' => 'Lighting & Special Effects',
            'url' => 'product-category/lighting-special-effects/',
            'card' => ['dj3.jpg', 'Purple beams crossing above an event stage', 'Uplighting, projection, cold sparks, confetti and other live effects.', 'View lighting and effects'],
            'products' => ['event-add-ons-dancing-on-the-clouds', 'moving-head-wash-light-led', 'event-add-ons-monogram-projection', 'fog-and-bubble-machine', 'uplighting-rental-min-6', 'event-add-ons-confetti-cannons', 'event-add-ons-cold-spark-machines', 'event-add-ons-co2-cannons'],
            'request' => [['monogram-projection', 'Monogram Projection'], ['uplighting', 'Uplighting'], ['cold-sparks-co-confetti-cannons', 'Cold Sparks / CO₂ / Confetti Cannons']],
        ],
        'staging-dance-floors' => [
            'name' => 'Staging & Dance Floors',
            'url' => 'product-category/staging-dance-floors/',
            'card' => ['rentals4.jpg', 'An open dance floor beneath a draped tent', 'Stages, dance floors, runways and custom floor graphics.', 'View staging options'],
            'products' => ['custom-dance-floor-wraps', 'luxury-event-carpets-mirrored-aisle-runners'],
            'request' => [['dance-floor', 'Dance Floor'], ['staging', 'Staging']],
        ],
    ],
    'entertainment-media' => [
        'dj-music' => [
            'name' => 'DJ & Music',
            'url' => 'product-category/dj-music/',
            'card' => ['dj1.jpg', 'A DJ operating a turntable and mixer', 'Live DJs, music programming and karaoke for parties and events.', 'View DJ packages', 'dj-sound-services-for-events'],
            'products' => ['dj-sound-services-for-events'],
            'request' => [['dj-and-karaoke-services', 'Dj and Karaoke Services']],
            'reference' => 'vnv-live/',
        ],
        'professional-audio' => [
            'name' => 'Professional Audio',
            'url' => 'product-category/professional-audio/',
            'card' => ['media1.jpg', 'Audio equipment set up for an outdoor event', 'Sound systems, microphones and live audio support for your venue.', 'View audio services'],
            'products' => [],
            'request' => [['professional-audio', 'Professional Audio']],
            'reference' => 'vnv-live/',
        ],
        'photo-booth-experiences' => [
            'name' => 'Photo Booth Experiences',
            'url' => 'photo-booth-rental-video-photography-services-in-south-florida/',
            'card' => ['media4.jpg', 'A portrait setup with a softbox and a white backdrop', 'Classic prints, 360-degree video and glam photo booth options.', 'Compare photo booths'],
            'card_price' => 'Classic booth from $650 for 3 hours',
            'products' => [],
            'request' => [['photo-booth', 'Photo Booth']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#booth-types',
        ],
        'photography' => [
            'name' => 'Photography',
            'url' => 'photo-booth-rental-video-photography-services-in-south-florida/',
            'card' => ['media3.jpg', 'An event photographer photographing a couple', 'Coverage for celebrations, corporate events and on-site portraits.', 'View photography packages', 'photography-services'],
            'products' => ['photography-services'],
            'request' => [['photography', 'Photography']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'videography' => [
            'name' => 'Videography',
            'url' => 'photo-booth-rental-video-photography-services-in-south-florida/',
            'card' => ['media5.jpg', 'A camera operator filming a live event', 'Event films and highlight reels with additional drone options.', 'View video packages', 'professional-videography-drone-services'],
            'products' => ['professional-videography-drone-services'],
            'request' => [['videography', 'Videography & Drone']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'live-streaming' => [
            'name' => 'Live Streaming',
            'url' => 'product-category/live-streaming/',
            'card' => ['production4.jpg', 'A live presentation on stage in a conference room', 'Stream conferences, panels and live programming to remote attendees.', 'View streaming services', 'streaming-services'],
            'products' => ['streaming-services'],
            'request' => [['live-streaming', 'Live Streaming']],
        ],
        'content-production' => [
            'name' => 'Content Production',
            'url' => 'product-category/content-production/',
            'card' => ['media2.jpg', 'A camera operator capturing an event close-up', 'Event recaps, short interviews and sponsor-ready footage.', 'Explore content services'],
            'products' => ['professional-videography-drone-services'],
            'request' => [['content-production', 'Content Production']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/',
        ],
    ],
    'event-production' => [
        'planning-coordination' => [
            'name' => 'Planning & Coordination',
            'url' => 'event-planners/',
            'card' => ['planner1.jpg', 'An event team walking through a reception space', 'Full planning, wedding planning and day-of coordination.', 'View planning packages', 'day-coordinator-packages', 'Day-of coordination'],
            'products' => ['day-coordinator-packages', 'event-planner-packages', 'wedding-planner-packages'],
            'request' => [['event-planner', 'Event Planner'], ['wedding-planner', 'Wedding Planner'], ['day-coordinator', 'Event Coordinator', 'Day Coordinator']],
        ],
        'full-event-production' => [
            'name' => 'Full Event Production',
            'url' => 'event-production/',
            'products' => ['production-essential', 'full-event-production', 'full-event-production-plus', 'advanced-production'],
            'request' => [['event-production', 'Event Production'], ['production-essential', 'Production Essential'], ['full-event-production', 'Full Event Production'], ['full-event-production-plus', 'Full Event Production Plus'], ['advanced-production', 'Advanced Production', 'Advanced & Large-Scale Production']],
        ],
        'corporate-experiences' => [
            'name' => 'Corporate Experiences',
            'url' => 'corporate-events/',
            'products' => [],
            'request' => [['corporate-experiences', 'Corporate Experiences'], ['vnv-q-demo', 'Event Software Demo']],
        ],
        'nonprofit-fundraising-events' => [
            'name' => 'Nonprofit & Fundraising Events',
            'url' => 'nonprofit-partnerships/',
            'products' => [],
            'request' => [['nonprofit-partnerships', 'Nonprofit Partnerships']],
        ],
        'brand-activations' => [
            'name' => 'Brand Activations',
            'url' => 'sponsor-activation-production/',
            'products' => ['brand-activation'],
            'request' => [['brand-activation', 'Brand Activation'], ['sponsorship-opportunities', 'Sponsorship Opportunities']],
        ],
        'logistics-infrastructure' => [
            'name' => 'Logistics & Infrastructure',
            'url' => 'party-tents-and-event-rental-services-in-south-florida/',
            'card' => ['rentals3.jpg', 'A structured event tent with furnished guest tables', 'Tents, seating, venue setup and rentals for event operations.', 'View logistics and rentals'],
            'products' => ['round-cake-dessert-tables--white', 'single-seater-throne-gold-white'],
            'request' => [['venue-rental', 'Venue Rental'], ['tents', 'Tents'], ['chairs', 'Chairs'], ['tables', 'Tables'], ['linens-chargers', 'Linens & Chargers'], ['coolers', 'Coolers']],
            'reference' => 'party-tents-and-event-rental-services-in-south-florida/',
        ],
    ],
];

// These production display services belong to Entertainment & Media. Keep their
// existing category and product URLs while moving their catalog ownership.
foreach (['led-digital-experiences', 'lighting-special-effects', 'staging-dance-floors'] as $serviceKey) {
    $subdivisions['entertainment-media'][$serviceKey] = $subdivisions['visual-experiences'][$serviceKey];
    unset($subdivisions['visual-experiences'][$serviceKey]);
}

foreach ($divisions as $key => &$division) {
    $division['editorial'] = $divisionEditorial[$key];
    $division['subdivisions'] = $subdivisions[$key];
    $division['links'] = array_column($division['subdivisions'], 'url', 'name');
}
unset($division);

return $divisions;
