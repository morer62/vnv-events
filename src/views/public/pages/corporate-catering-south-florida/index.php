<?php

use App\Services\CateringLandingProductService;
use App\Utils\Router;
use App\Utils\TemplateResponse;

$page = [
    'slug' => 'corporate-catering-south-florida',
    'meta_title' => 'Corporate Catering for Large Groups in South Florida | VNV',
    'meta_keywords' => 'corporate catering South Florida, office catering Miami, boxed lunches Broward, employee appreciation catering, corporate food stations',
    'eyebrow' => 'Corporate Catering',
    'h1' => '200 guests. One lunch break.',
    'hero_copy' => 'Tell us your headcount and lunch window. We’ll plan the stations, staffing and guest flow for your team. Corporate station pricing starts at 50 guests.',
    'hero_image' => 'assets/images/service_photos/pasta_station_2_lite.webp',
    'secondary_image' => 'assets/images/service_photos/brunch_tation_lite.webp',
    'image_alt' => 'Professional corporate catering setup by VNV Events',
    'section_title' => 'How we plan a company lunch',
    'section_copy' => 'When everyone breaks at noon, we plan where each line starts, how chefs will replenish food and when the next session begins. Pasta or tacos can anchor lunch, with appetizers on arrival or crepes for dessert.',
    'included' => [
        'Corporate station program for 50 or more guests',
        'Choice of Pasta, Appetizers, Crepes or Taco',
        'Professional station presentation',
        'A service plan based on your headcount, venue and schedule',
    ],
    'inclusion_note' => 'Final menu, service hours, equipment, delivery and dietary accommodations are confirmed in the proposal.',
    'best_for' => [
        'Recurring office breakfasts and lunches',
        'Employee appreciation programs',
        'Training days, seminars and conferences',
        'Product launches, mixers and company celebrations',
    ],
    'choices' => [
        ['title' => 'Pasta or Taco', 'copy' => 'Use one of these stations as the main corporate food experience.'],
        ['title' => 'Appetizers', 'copy' => 'Add a reception-style service moment before the main program.'],
        ['title' => 'Crepes', 'copy' => 'Add a dessert station for employee appreciation or company celebrations.'],
    ],
    'faqs' => [
        ['question' => 'How much are corporate meal boxes?', 'answer' => 'The current published meal-box price appears above when configured. Final pricing depends on menu, quantity, packaging and delivery.'],
        ['question' => 'How much is the corporate food-station package?', 'answer' => 'The current Store price and minimum appear above.'],
        ['question' => 'Can you plan lunch for 100, 200 or 500 employees?', 'answer' => 'Yes. Send the headcount, venue layout and break schedule. We’ll recommend how many serving points to use and confirm the staffing, equipment and cost in your proposal.'],
        ['question' => 'What if we have 25 to 49 guests?', 'answer' => 'Choose the regular Pasta, Appetizer, Crepes or Taco station program. Corporate station pricing begins at 50 guests.'],
        ['question' => 'Can breakfast and lunch boxes be customized?', 'answer' => 'Yes. Meal boxes are a separate format; final selections, quantities, packaging, delivery and dietary needs must be approved in advance.'],
    ],
    'cta_title' => 'When does your team break for lunch?',
    'cta_copy' => 'Share the date, venue, headcount and time available for service. We’ll confirm the menu, staffing and setup in your proposal.',
];

$router = new Router();
$router->get(function () use ($page) {
    $page['campaign_stations'] = array_filter(
        CateringLandingProductService::catalog(),
        static fn(array $station): bool => in_array($station['key'], ['pasta', 'taco', 'appetizer', 'crepes'], true)
    );
    return TemplateResponse::render(
        dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'cateringServiceLanding.twig',
        CateringLandingProductService::viewData($page)
    );
});
$router->run();
