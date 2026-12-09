<?php

use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
    http_response_code(404);
    return;
}

$title = 'Podcast & Live Streaming at Your Event | South Florida | VNV Events';
$description = 'We bring a full podcast set to your wedding, networking or corporate event. 1 to 3 cameras, live streaming and edited episodes.';
$canonical = SiteContext::DEFAULT_PUBLIC_BASE_URL . '/podcast-live-streaming-south-florida/';
$heroImage = 'assets/images/commercial-2027/podcast-recording.webp';

$faqs = [
    ['Can I rent your podcast studio?', 'No. Our studio is for our own shows and partner projects. We bring the setup to your event.'],
    ['Why one camera in Essential?', 'We record in 4K and frame it three ways in the edit, so it looks like a multi-camera shoot.'],
    ["What's the minimum booking?", '2 hours. Extra hours are billed per package.'],
    ['When do I get the files?', 'Raw files in 48 hours. Edited episodes and clips within 7 business days.'],
    ['Can you stream to YouTube, Instagram or LinkedIn?', 'Yes. Included in Premium, available as an add-on in the others.'],
    ['Which areas do you serve?', 'Broward, Miami-Dade and Palm Beach.'],
];

$packages = [
    [
        'name' => 'Essential',
        'slug' => 'event-podcast-essential',
        'price' => 650,
        'extra_hour' => 250,
        'features' => ['One 4K camera framed three ways (wide and two close-ups)', '2 mics, 2 chairs, basic lighting', '1 technician', 'Raw files in 48 hours'],
    ],
    [
        'name' => 'Signature',
        'slug' => 'event-podcast-signature',
        'price' => 950,
        'extra_hour' => 350,
        'features' => ['Two cameras, up to 4 mics', 'Sofa or two armchairs, lighting', '1 technician', 'Edited episode + 3 short clips'],
        'popular' => true,
    ],
    [
        'name' => 'Premium',
        'slug' => 'event-podcast-premium',
        'price' => 1450,
        'extra_hour' => 500,
        'features' => ['Three cameras with live switching, up to 4 mics', 'Full set and lighting', '2 technicians', 'Live streaming, edited episode + 5 short clips'],
    ],
];

echo TemplateResponse::render(__DIR__ . '/index.twig', [
    'hero_image' => $heroImage,
    'packages' => $packages,
    'faqs' => $faqs,
    'skip_base_inter_font' => true,
    'seo' => [
        'title' => $title,
        'description' => $description,
        'canonical' => $canonical,
        'og_image' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/' . $heroImage,
        'og_image_alt' => 'Portable camera and microphone setup for recording',
    ],
    'schemaJson' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                '@id' => $canonical . '#service',
                'name' => 'Podcast & Live Streaming',
                'serviceType' => 'On-location podcast production and live streaming',
                'url' => $canonical,
                'description' => $description,
                'provider' => ['@type' => 'Organization', 'name' => 'VNV Events', 'url' => SiteContext::DEFAULT_PUBLIC_BASE_URL . '/'],
                'areaServed' => array_map(
                    static fn (string $county): array => ['@type' => 'AdministrativeArea', 'name' => $county],
                    ['Broward County', 'Miami-Dade County', 'Palm Beach County'],
                ),
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonical . '#faq',
                'mainEntity' => array_map(static fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
                ], $faqs),
            ],
        ],
    ],
]);
