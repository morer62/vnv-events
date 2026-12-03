<?php

$divisions = [
    'gourmet-hospitality' => [
        'name' => 'Gourmet & Hospitality',
        'icon' => 'utensils',
        'accent' => 'herbs',
        'summary' => 'Catering, live food stations, bar and event staffing.',
        'image' => 'assets/images/service_photos/pasta_station_1.webp',
        'alt' => 'A staffed pasta station with chafing dishes and serving plates',
    ],
    'visual-experiences' => [
        'name' => 'Visual Experiences',
        'icon' => 'wand-magic-sparkles',
        'accent' => 'orchid',
        'summary' => 'Décor, scenic design, branded displays and lighting.',
        'image' => 'assets/images/commercial-2027/visual.webp',
        'alt' => 'Floral arch at an outdoor event',
    ],
    'entertainment-media' => [
        'name' => 'Entertainment & Media',
        'icon' => 'camera-retro',
        'accent' => 'ocean',
        'summary' => 'DJ, audio, photography, video and podcast production.',
        'image' => 'assets/images/commercial-2027/media.webp',
        'alt' => 'Event photography of a couple with a veil in motion',
    ],
    'event-production' => [
        'name' => 'Event Production',
        'icon' => 'clipboard-check',
        'accent' => 'amber',
        'summary' => 'Planning, coordination, logistics and on-site execution.',
        'image' => 'assets/images/commercial-2027/production.webp',
        'alt' => 'A staged event with projection, uplighting and a live performance',
    ],
];

$subdivisions = [
    'gourmet-hospitality' => [
        'catering' => [
            'name' => 'Catering',
            'url' => 'vnv-gourmet/',
            'products' => ['hors-doeuvres-21-77-per-guest-min-25', 'brunch-specials', 'corporate-team-appreciation-catering-22-5-p-p-min-50', 'vnv-events-entree-sides-from-18-00-per-guest-min-25', 'seasonal-holiday-catering-minimum-15-guests-pricing-is-per-person', 'luxury-caviar-bar-experience', 'candy-cart'],
            'request' => [['catering', 'Catering'], ['appetizers', 'Appetizers'], ['brunch-stations', 'Brunch Stations'], ['entr-es-sides', 'Entrées & Sides'], ['sushi-boat-packages', 'Sushi Boat Packages']],
        ],
        'live-food-stations' => [
            'name' => 'Live Food Stations',
            'url' => 'catering-stations-south-florida/',
            'products' => ['pasta-station', 'taco-station', 'pizza-station', 'paella-tapas-station-from-27-77-per-guest-min-25', 'crepes-station-1999-per-guest-25-guest-minimum-buffet-style', 'artisan-burger-station', 'shawarma-station', 'salad-station-19-77-per-guest-minimum-25-guests', 'd-e-s-s-e-r-t-s-19-00-per-guest-min-25'],
            'request' => [['pasta-station', 'Pasta Station'], ['taco-station', 'Taco Station'], ['pizza-station', 'Pizza Station'], ['paella-station', 'Paella Station'], ['crepes-station', 'Crepes Station'], ['artisan-burger-station', 'Artisan Burger Station'], ['shawarma-station', 'Shawarma Station'], ['salad-station', 'Salad Station'], ['dessert-station', 'Desserts']],
        ],
        'corporate-boxed-meals' => [
            'name' => 'Corporate Boxed Meals',
            'url' => 'corporate-boxed-meals-south-florida/',
            'products' => ['corporate-boxed-meals'],
            'request' => [['corporate-boxed-meals', 'Corporate Boxed Meals']],
        ],
        'gourmet-to-go' => [
            'name' => 'Gourmet To Go',
            'url' => 'gourmet-to-go',
            'products' => ['appetizer-box', 'appetizer-box-breakfast-brunch', 'dessert-box', 'brazo-gitano'],
            'request' => [['gourmet-to-go', 'Gourmet To Go']],
        ],
        'bar-beverage' => [
            'name' => 'Bar & Beverage',
            'url' => 'product-category/bar-beverage/',
            'products' => ['drinks-bartender-40-per-hour-bar-setup-for-just-80-per-event'],
            'request' => [['bartenders', 'Bartenders']],
        ],
        'event-staffing' => [
            'name' => 'Event Staffing',
            'url' => 'event-staffing/',
            'products' => ['professional-servers'],
            'request' => [['professional-servers', 'Professional Servers']],
        ],
    ],
    'visual-experiences' => [
        'decor-floral-design' => [
            'name' => 'Décor & Floral Design',
            'url' => 'product-category/decor-floral-design/',
            'products' => ['balloon-arch', 'natural-flower-arrangements-price-of-flowers-is-not-included', 'elegant-candle-set-glass-cylinder-vases-with-candles', 'hanging-greenery-installations', 'luxury-table-decoration-service-price-per-hour'],
            'request' => [['flower-decorations-arrangements', 'Flower Decorations & Arrangements'], ['wedding-arches', 'Wedding Arches'], ['balloon-decorations', 'Balloon Decorations'], ['balloon-d-cor', 'Balloon Décor'], ['chandeliers', 'Chandeliers']],
            'reference' => 'vnv-deco-flowers/',
        ],
        'immersive-experiences' => [
            'name' => 'Immersive Experiences',
            'url' => 'immersive-event-experiences/',
            'products' => ['immersive-photo-rooms'],
            'request' => [['immersive-experiences', 'Immersive Experiences']],
        ],
        'custom-photo-sets' => [
            'name' => 'Custom Photo Sets',
            'url' => 'product-category/custom-photo-sets/',
            'products' => [],
            'request' => [['custom-photo-sets', 'Custom Photo Sets']],
            'concepts' => [['magazine-cover-photo-set', 'Magazine cover experiences and illuminated cabins'], ['themed-scenic-office', 'Themed photography environments'], ['sponsor-activation-set', 'Sponsor photo installations']],
        ],
        'backdrops-scenic-design' => [
            'name' => 'Backdrops & Scenic Design',
            'url' => 'product-category/backdrops-scenic-design/',
            'products' => ['custom-foam-board-or-fabric-backdrops', 'event-drapes-curtains', 'luxury-event-backdrops-champagne-wall-grass-wall-floral-walls', 'fabric-ceiling-draping-price-per-linear-foot'],
            'request' => [['backdrops-draping', 'Backdrops & Draping']],
            'concepts' => [['themed-scenic-office', 'Modular scenic panels and themed walls']],
        ],
        'event-branding-printing' => [
            'name' => 'Event Branding & Printing',
            'url' => 'product-category/event-branding-printing/',
            'products' => ['custom-neon-signs', 'custom-welcome-boards-seating-charts', 'custom-dance-floor-wraps'],
            'request' => [['event-branding-printing', 'Event Branding & Printing'], ['welcome-boards-seating-charts', 'Welcome Boards & Seating Charts']],
            'reference' => 'sponsor-activation-production/',
            'concepts' => [['sponsor-activation-set', 'Printed panels, banners and sponsor signage']],
        ],
        'led-digital-experiences' => [
            'name' => 'LED & Digital Experiences',
            'url' => 'product-category/led-digital-experiences/',
            'products' => ['led-screen-rental-high-definition-displays-for-your-event'],
            'request' => [['led-digital-experiences', 'LED & Digital Experiences']],
            'concepts' => [['modular-led-tunnel', 'Modular RGB and illuminated entrance tunnels']],
        ],
        'lighting-special-effects' => [
            'name' => 'Lighting & Special Effects',
            'url' => 'product-category/lighting-special-effects/',
            'products' => ['event-add-ons-dancing-on-the-clouds', 'moving-head-wash-light-led', 'event-add-ons-monogram-projection', 'fog-and-bubble-machine', 'uplighting-rental-min-6', 'event-add-ons-confetti-cannons', 'event-add-ons-cold-spark-machines', 'event-add-ons-co2-cannons'],
            'request' => [['monogram-projection', 'Monogram Projection'], ['uplighting', 'Uplighting'], ['cold-sparks-co-confetti-cannons', 'Cold Sparks / CO₂ / Confetti Cannons']],
        ],
        'staging-dance-floors' => [
            'name' => 'Staging & Dance Floors',
            'url' => 'product-category/staging-dance-floors/',
            'products' => ['custom-dance-floor-wraps', 'luxury-event-carpets-mirrored-aisle-runners'],
            'request' => [['dance-floor', 'Dance Floor'], ['staging', 'Staging']],
        ],
    ],
    'entertainment-media' => [
        'dj-music' => [
            'name' => 'DJ & Music',
            'url' => 'product-category/dj-music/',
            'products' => ['dj-sound-services-for-events'],
            'request' => [['dj-and-karaoke-services', 'Dj and Karaoke Services']],
            'reference' => 'vnv-live/',
        ],
        'professional-audio' => [
            'name' => 'Professional Audio',
            'url' => 'product-category/professional-audio/',
            'products' => [],
            'request' => [['professional-audio', 'Professional Audio']],
            'reference' => 'vnv-live/',
        ],
        'photo-booth-experiences' => [
            'name' => 'Photo Booth Experiences',
            'url' => 'product-category/photo-booth-experiences/',
            'products' => [],
            'request' => [['photo-booth', 'Photo Booth']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#booth-types',
        ],
        'photography' => [
            'name' => 'Photography',
            'url' => 'product-category/photography/',
            'products' => ['photography-services'],
            'request' => [['photography', 'Photography']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'videography' => [
            'name' => 'Videography',
            'url' => 'product-category/videography/',
            'products' => ['professional-videography-drone-services'],
            'request' => [['videography', 'Videography & Drone']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/#photo-video-packages',
        ],
        'podcast-production' => [
            'name' => 'Podcast Production',
            'url' => 'vnv-sessions/',
            'products' => [],
            'request' => [['podcast-production', 'Podcast Production']],
        ],
        'live-streaming' => [
            'name' => 'Live Streaming',
            'url' => 'product-category/live-streaming/',
            'products' => ['streaming-services'],
            'request' => [['live-streaming', 'Live Streaming']],
        ],
        'content-production' => [
            'name' => 'Content Production',
            'url' => 'product-category/content-production/',
            'products' => ['professional-videography-drone-services'],
            'request' => [['content-production', 'Content Production']],
            'reference' => 'photo-booth-rental-video-photography-services-in-south-florida/',
        ],
    ],
    'event-production' => [
        'planning-coordination' => [
            'name' => 'Planning & Coordination',
            'url' => 'event-planners/',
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
