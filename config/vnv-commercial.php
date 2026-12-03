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
            'card' => ['service_photos/pasta_station_1.webp', 'A live pasta station ready for service', 'Chef-led pasta, paella, brunch and other stations prepared for your guests.', 'Explore food stations', 'pasta-station'],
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
            'url' => 'product-category/bar-beverage/',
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
            'url' => 'product-category/decor-floral-design/',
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
            'url' => 'product-category/custom-photo-sets/',
            'card' => ['deco4.png', 'A floral installation in front of a draped backdrop', 'Branded photo moments, themed sets and red-carpet installations.', 'Explore photo set concepts'],
            'products' => [],
            'request' => [['custom-photo-sets', 'Custom Photo Sets']],
            'concepts' => [['magazine-cover-photo-set', 'Magazine cover experiences and illuminated cabins'], ['themed-scenic-office', 'Themed photography environments'], ['sponsor-activation-set', 'Sponsor photo installations']],
        ],
        'backdrops-scenic-design' => [
            'name' => 'Backdrops & Scenic Design',
            'url' => 'product-category/backdrops-scenic-design/',
            'card' => ['deco5.jpg', 'A custom outdoor backdrop with gold panels and florals', 'Custom backdrops, draping and scenic elements for stages and entrances.', 'View backdrops', 'custom-foam-board-or-fabric-backdrops', 'Custom backdrops'],
            'products' => ['custom-foam-board-or-fabric-backdrops', 'event-drapes-curtains', 'luxury-event-backdrops-champagne-wall-grass-wall-floral-walls', 'fabric-ceiling-draping-price-per-linear-foot'],
            'request' => [['backdrops-draping', 'Backdrops & Draping']],
            'concepts' => [['themed-scenic-office', 'Modular scenic panels and themed walls']],
        ],
        'event-branding-printing' => [
            'name' => 'Event Branding & Printing',
            'url' => 'product-category/event-branding-printing/',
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
            'url' => 'product-category/photo-booth-experiences/',
            'card' => ['media4.jpg', 'A portrait setup with a softbox and a white backdrop', 'Classic prints, 360-degree video and glam photo booth options.', 'Compare photo booths'],
            'card_price' => 'Classic booth from $650 for 3 hours',
            'products' => [],
            'request' => [['photo-booth', 'Photo Booth']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#booth-types',
        ],
        'photography' => [
            'name' => 'Photography',
            'url' => 'product-category/photography/',
            'card' => ['media3.jpg', 'An event photographer photographing a couple', 'Coverage for celebrations, corporate events and on-site portraits.', 'View photography packages', 'photography-services'],
            'products' => ['photography-services'],
            'request' => [['photography', 'Photography']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'videography' => [
            'name' => 'Videography',
            'url' => 'product-category/videography/',
            'card' => ['media5.jpg', 'A camera operator filming a live event', 'Event films and highlight reels with additional drone options.', 'View video packages', 'professional-videography-drone-services'],
            'products' => ['professional-videography-drone-services'],
            'request' => [['videography', 'Videography & Drone']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'podcast-production' => [
            'name' => 'Podcast Production',
            'url' => 'vnv-sessions/',
            // Illustrative photograph by Jakub Żerdzicki, https://unsplash.com/photos/wE1wOCWUXHE.
            'card' => ['commercial-2027/podcast-recording.webp', 'A camera and professional microphones set up for podcast recording', 'Studio recording and production support for podcasts and interviews.', 'Explore podcast production'],
            'products' => [],
            'request' => [['podcast-production', 'Podcast Production']],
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
            'url' => 'product-category/logistics-infrastructure/',
            'card' => ['rentals3.jpg', 'A structured event tent with furnished guest tables', 'Tents, seating, venue setup and rentals for event operations.', 'View logistics and rentals'],
            'products' => ['round-cake-dessert-tables--white', 'single-seater-throne-gold-white'],
            'request' => [['venue-rental', 'Venue Rental'], ['tents', 'Tents'], ['chairs', 'Chairs'], ['tables', 'Tables'], ['linens-chargers', 'Linens & Chargers'], ['coolers', 'Coolers']],
            'reference' => 'party-tents-and-event-rental-services-in-south-florida/',
        ],
    ],
];

foreach ($divisions as $key => &$division) {
    $division['subdivisions'] = $subdivisions[$key];
    $division['links'] = array_column($division['subdivisions'], 'url', 'name');
}
unset($division);

return $divisions;
