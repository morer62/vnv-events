<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use PDO;
use ReflectionClass;
use Throwable;

/** Read-only audit of the VNV public catalog contract. Never instantiate StoreProductsRepository. */
final class VnvCatalogCheck
{
    private const BASE_URL = 'https://vnvevents.com';
    private const RULES = [
        1 => 'Published store products appear in Full catalog, including To Go checkout',
        2 => 'Catalog cards correspond to published products',
        3 => 'Each product has one division and subpillar',
        4 => 'Product names are short and free of price/SEO copy',
        5 => 'Product photographs are authentic and traceable',
        6 => 'A base price, priced options, or Request a quote is shown',
        7 => 'Product titles use the product-page intent',
        8 => 'Landing and product link to each other',
        9 => 'Planning and production prices come from the shared source',
        10 => 'Landing prices match their products',
        11 => 'Every sitemap URL is 200 and missing URLs are 404',
        12 => 'Landings and products are in their respective sitemaps',
    ];

    /** @var array<int, list<string>> */
    private array $issues = [];
    /** @var array<int, list<string>> */
    private array $notes = [];
    private array $products = [];
    private array $variations = [];
    private bool $databaseReady = false;

    public function __construct(private readonly string $root, private readonly bool $offline = false, private readonly bool $all = false)
    {
        foreach (self::RULES as $number => $_label) {
            $this->issues[$number] = [];
            $this->notes[$number] = [];
        }
    }

    public function run(): int
    {
        try {
            $divisions = require $this->root . '/config/vnv-commercial.php';
            $expectedNames = [
                'gourmet-hospitality' => 'Gourmet & Hospitality',
                'visual-experiences' => 'Visual Experiences',
                'entertainment-media' => 'Entertainment & Media',
                'event-production' => 'Planning & Coordination',
            ];
            foreach ($expectedNames as $key => $name) {
                if (($divisions[$key]['name'] ?? null) !== $name) {
                    $this->issue(3, 'Division ' . $key . ' is labelled ' . ($divisions[$key]['name'] ?? 'missing') . '; expected ' . $name);
                }
            }
            $assignments = $this->assignments($divisions);
            $featured = $this->featuredSlugs();
            $landingProducts = $this->landingProducts();
            $sitemaps = $this->sitemaps();
            $this->readProducts();
            $this->checkCatalog($assignments, $featured);
            $this->checkProductCards();
            $this->checkPricing($landingProducts);
            $this->checkSitemaps($divisions, $landingProducts, $sitemaps);
            $this->printReport();
        } catch (Throwable $error) {
            // Do not echo connection strings or environment values in exception messages.
            fwrite(STDERR, 'Catalog check stopped at ' . basename($error->getFile()) . ':' . $error->getLine() . " (" . get_class($error) . ")\n");
            return 2;
        }
        return array_filter($this->issues) === [] ? 0 : 1;
    }

    private function issue(int $rule, string $detail): void
    {
        $this->issues[$rule][] = $detail;
    }

    private function note(int $rule, string $detail): void
    {
        $this->notes[$rule][] = $detail;
    }

    private function assignments(array $divisions): array
    {
        $map = [];
        foreach ($divisions as $divisionKey => $division) {
            foreach ($division['subdivisions'] ?? [] as $subpillarKey => $subpillar) {
                foreach ($subpillar['products'] ?? [] as $slug) {
                    $map[$slug][] = [$divisionKey, $subpillarKey];
                }
            }
        }
        return $map;
    }

    private function featuredSlugs(): array
    {
        $source = file_get_contents($this->root . '/src/views/public/pages/store-categories/index.php') ?: '';
        if (!preg_match('/\$featuredSlugs\s*=\s*\[(.*?)\];/s', $source, $block)) {
            $this->issue(1, 'Cannot identify the Full catalog card selection in store-categories/index.php');
            return [];
        }
        $featured = [];
        preg_match_all('/[\'\"]([a-z-]+)[\'\"]\s*=>\s*\[([^\]]*)\]/', $block[1], $rows, PREG_SET_ORDER);
        foreach ($rows as $row) {
            preg_match_all('/[\'\"]([a-z0-9-]+)[\'\"]/', $row[2], $slugs);
            $featured[$row[1]] = $slugs[1];
        }
        if ($featured === []) {
            $this->issue(1, 'Full catalog featured product lists could not be parsed');
        }
        return $featured;
    }

    private function landingProducts(): array
    {
        require_once $this->root . '/src/Services/CateringLandingProductService.php';
        $services = (new ReflectionClass(CateringLandingProductService::class))
            ->getReflectionConstant('SERVICES')->getValue();
        $result = [];
        foreach ($services as $service) {
            $result[$service['landing_slug']] = $service;
        }
        return $result;
    }

    private function readProducts(): void
    {
        $dsn = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: '';
        if ($dsn === '') {
            $this->databaseUnavailable('DATABASE_URL is not configured');
            return;
        }
        try {
            $db = new PDO($dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $rows = $db->query("SELECT * FROM store_products WHERE status = 'ACTIVE' AND is_public = 1 AND id_owner = 2")
                ->fetchAll();
            $visibleIds = [];
            try {
                $visibleIds = $db->query("SELECT entity_id FROM site_visibility WHERE site_key = 'vnvevents' AND entity_type = 'store_product' AND is_visible = 1 AND visibility_status = 'VISIBLE'")
                    ->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable) {
                // Older schemas may not have this optional table.
            }
            $visibleIds = array_fill_keys(array_map('intval', $visibleIds), true);
            foreach ($rows as $row) {
                $siteKey = (string)($row['site_key'] ?? 'vnvevents');
                if (!in_array($siteKey, ['vnvevents', 'shared', 'global', 'all_sites'], true)
                    && !isset($visibleIds[(int)$row['id']])) {
                    continue;
                }
                $slug = trim((string)($row['slug'] ?? ''));
                if ($slug === '') {
                    $this->issue(3, 'Published product #' . $row['id'] . ' has no slug');
                    continue;
                }
                $this->products[$slug] = $row;
            }
            foreach ($db->query("SELECT v.* FROM store_product_variations v JOIN store_products p ON p.id = v.id_product WHERE v.status = 'ACTIVE' AND p.id_owner = 2 AND p.status = 'ACTIVE' AND p.is_public = 1") as $row) {
                $this->variations[(int)$row['id_product']][] = $row;
            }
            $this->databaseReady = true;
            $this->note(1, count($this->products) . ' published VNV-visible products examined');
        } catch (Throwable) {
            $this->databaseUnavailable('Published products could not be read from the configured database');
        }
    }

    private function databaseUnavailable(string $detail): void
    {
        foreach ([1, 2, 3, 4, 5, 6, 10, 12] as $rule) {
            $this->issue($rule, $detail . '; run where the VNV production database is reachable');
        }
    }

    private function checkCatalog(array $assignments, array $featured): void
    {
        $visible = array_fill_keys(array_merge(...array_values($featured ?: [[]])), true);
        $catalogComponent = file_get_contents($this->root . '/src/views/templates/components/vnv-catalog-product.twig') ?: '';
        $catalogPage = file_get_contents($this->root . '/src/views/public/pages/store-categories/index.twig') ?: '';
        $productPage = file_get_contents($this->root . '/src/views/public/pages/product/index.twig') ?: '';

        if (!str_contains($catalogPage, 'subdivision') && !str_contains($catalogPage, 'subpillar')) {
            $this->issue(3, '/store-categories/ groups cards by division but not by subpillar');
        }
        if (!str_contains($catalogComponent, 'Order online')) {
            $this->issue(1, 'Gourmet To Go cards lack the required "Order online" label');
        }
        if (!str_contains($catalogComponent, 'checkout')) {
            $this->issue(1, 'Gourmet To Go cards do not link directly to checkout');
        }
        foreach ($visible as $slug => $_) {
            if ($this->databaseReady && !isset($this->products[$slug])) {
                $this->issue(2, '/product/' . $slug . ' is a catalog card without a published VNV product');
            }
        }
        if (!$this->databaseReady) {
            return;
        }
        foreach ($this->products as $slug => $product) {
            if (!isset($visible[$slug])) {
                $this->issue(1, '/product/' . $slug . ' is published but absent from Full catalog cards');
            }
            $places = $assignments[$slug] ?? [];
            if (count($places) !== 1) {
                $this->issue(3, '/product/' . $slug . ' has ' . count($places) . ' division/subpillar assignments (expected 1)');
            } elseif (!in_array($slug, $featured[$places[0][0]] ?? [], true)) {
                $this->issue(3, '/product/' . $slug . ' is not shown under its assigned division ' . $places[0][0]);
            }
            $name = trim((string)($product['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 55 || preg_match('/\$\s*\d|\b(?:south florida|rental|per guest|minimum \d+)\b/i', $name)) {
                $this->issue(4, '/product/' . $slug . ' name needs editorial review: ' . $name);
            }
            $image = trim((string)($product['main_image'] ?? ''));
            if ($image === '' || preg_match('/(?:logo|placeholder|concept|render|generated|\/ai[\/_-])/i', $image)) {
                $this->issue(5, '/product/' . $slug . ' uses a missing or suspected non-photographic image');
            }
            if (empty($product['photo_source']) && empty($product['image_provenance'])) {
                $this->issue(5, '/product/' . $slug . ' has no verifiable photograph provenance');
            }
            $price = $this->basePrice($product);
            if ($price === null && !str_contains(strtolower($productPage), 'request a quote')) {
                $this->issue(6, '/product/' . $slug . ' has no priced base/options and the product page lacks "Request a quote"');
            }
        }
    }

    private function checkProductCards(): void
    {
        $service = file_get_contents($this->root . '/src/Services/VnvCommercialCatalog.php') ?: '';
        if (str_contains($service, 'foreach (VnvProductionCatalog::services()')) {
            $this->issue(2, 'VnvCommercialCatalog::productCards() adds synthetic production cards without confirming a published product');
        }
        $productTemplate = file_get_contents($this->root . '/src/views/public/pages/product/index.twig') ?: '';
        $proposalTemplate = file_get_contents($this->root . '/src/views/public/pages/product/proposal.twig') ?: '';
        foreach (['index.twig' => $productTemplate, 'proposal.twig' => $proposalTemplate] as $file => $source) {
            if (!str_contains($source, 'Menu, Options & Pricing | VNV Events')) {
                $this->issue(7, 'product/' . $file . ' does not use "[Name] — Menu, Options & Pricing | VNV Events"');
            }
            if (!str_contains($source, 'See the full experience')) {
                $this->issue(8, 'product/' . $file . ' lacks "See the full experience" landing link');
            }
        }
        $landingTemplate = file_get_contents($this->root . '/src/views/templates/pages/cateringServiceLanding.twig') ?: '';
        if (!str_contains($landingTemplate, 'View options & pricing')) {
            $this->issue(8, 'cateringServiceLanding.twig lacks "View options & pricing" product link');
        }
    }

    private function basePrice(array $product): ?float
    {
        if (isset($product['base_price_per_guest']) && (float)$product['base_price_per_guest'] > 0) {
            return (float)$product['base_price_per_guest'];
        }
        if (($product['product_type'] ?? 'FIXED') === 'VARIABLE') {
            $prices = [];
            foreach ($this->variations[(int)$product['id']] ?? [] as $variation) {
                $price = (float)(($variation['promo_price'] ?? null) ?: ($variation['price'] ?? 0));
                if ($price > 0) {
                    $prices[] = $price;
                }
            }
            return $prices ? min($prices) : null;
        }
        $price = (float)(($product['promo_price'] ?? null) ?: ($product['price'] ?? 0));
        return $price > 0 ? $price : null;
    }

    private function checkPricing(array $landingProducts): void
    {
        $production = file_get_contents($this->root . '/src/Services/VnvProductionCatalog.php') ?: '';
        if (str_contains($production, 'PACKAGE_RATES = [') || str_contains($production, 'PRODUCTION_RATES = [')) {
            $this->issue(9, 'VnvProductionCatalog.php contains planning/production rates instead of reading Store products');
        }
        $proposal = file_get_contents($this->root . '/src/views/public/pages/product/proposal.twig') ?: '';
        if (preg_match('/\$\s*\d/', $proposal)) {
            $this->issue(9, 'product/proposal.twig contains a literal dollar amount');
        }
        require_once $this->root . '/src/Services/VnvCommercialCatalog.php';
        $primary = (new ReflectionClass(VnvCommercialCatalog::class))->getReflectionConstant('PRIMARY')->getValue();
        foreach ($primary as $slug => $labels) {
            if (!preg_match('/\$([0-9,]+(?:\.[0-9]+)?)/', $labels[1] ?? '', $match)) {
                continue;
            }
            if (!$this->databaseReady || !isset($this->products[$slug])) {
                continue;
            }
            $base = $this->basePrice($this->products[$slug]);
            $listed = (float)str_replace(',', '', $match[1]);
            if ($base !== null && abs($listed - $base) > 0.009) {
                $this->issue(10, '/product/' . $slug . ' catalog price $' . $listed . ' differs from raw Store base $' . $base . ' (verify add-on/base classification)');
            }
        }
        foreach ($landingProducts as $landing => $service) {
            if (isset($service['fallback_price'])) {
                $this->issue(10, '/' . $landing . '/ retains a hardcoded fallback price; Store is not the only source');
            }
            $slug = $service['product_slug'];
            if ($this->databaseReady && !isset($this->products[$slug])) {
                $this->issue(10, '/' . $landing . '/ targets unpublished/missing product ' . $slug);
            }
        }
    }

    private function sitemaps(): array
    {
        $result = ['all' => [], 'pages' => [], 'store' => []];
        $indexXml = $this->sitemapXml('sitemap.xml');
        if ($indexXml === null) {
            return $result;
        }
        foreach ($this->xmlLocations($indexXml, 'sitemap.xml') as $location) {
            $filename = basename((string)parse_url($location, PHP_URL_PATH));
            if (!preg_match('/^sitemap-[a-z-]+\.xml$/', $filename)) {
                continue;
            }
            $xml = $this->sitemapXml($filename);
            if ($xml === null) {
                continue;
            }
            $urls = $this->xmlLocations($xml, $filename);
            $result['all'] = array_merge($result['all'], $urls);
            if ($filename === 'sitemap-pages.xml') $result['pages'] = $urls;
            if ($filename === 'sitemap-store.xml') $result['store'] = $urls;
        }
        $result['all'] = array_values(array_unique($result['all']));
        $this->note(11, count($result['all']) . ' listed URLs examined');
        $this->note(11, $this->offline ? 'Local sitemap snapshot' : 'Current public sitemap files');
        return $result;
    }

    private function sitemapXml(string $filename): ?string
    {
        if ($this->offline) {
            $path = $this->root . '/public/' . $filename;
            if (!is_file($path)) {
                $this->issue(11, $filename . ' is missing locally');
                return null;
            }
            return file_get_contents($path) ?: null;
        }
        if (!function_exists('curl_init')) {
            $this->issue(11, 'PHP cURL is unavailable; cannot read the current public sitemap');
            return null;
        }
        $curl = curl_init(self::BASE_URL . '/' . $filename);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'VNV-Catalog-Check/1.0 (+read-only audit)',
        ]);
        $xml = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($status !== 200 || !is_string($xml)) {
            $this->issue(11, $filename . ' returned HTTP ' . ($status ?: 'unavailable'));
            return null;
        }
        return $xml;
    }

    private function xmlLocations(string $content, string $label): array
    {
        $xml = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $xml->loadXML($content, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            $this->issue(11, $label . ' is not valid XML');
            return [];
        }
        $urls = [];
        foreach ($xml->getElementsByTagName('loc') as $element) {
            $urls[] = trim($element->textContent);
        }
        return $urls;
    }

    private function checkSitemaps(array $divisions, array $landingProducts, array $sitemaps): void
    {
        $pages = array_fill_keys(array_map([$this, 'normalizedPath'], $sitemaps['pages']), true);
        $store = array_fill_keys(array_map([$this, 'normalizedPath'], $sitemaps['store']), true);
        foreach ($divisions as $division) {
            $urls = [$division['landing']['url'] ?? ''];
            foreach ($division['subdivisions'] ?? [] as $subpillar) {
                if (($subpillar['public'] ?? true) === false) continue;
                $urls[] = $subpillar['url'] ?? '';
            }
            foreach ($urls as $url) {
                // Store category URLs are generated into sitemap-store.xml, not pages.
                $target = str_starts_with($url, 'product-category/') ? $store : $pages;
                if ($url !== '' && !isset($target[$this->normalizedPath($url)])) {
                    $this->issue(12, '/' . trim($url, '/') . '/ is absent from ' . (str_starts_with($url, 'product-category/') ? 'sitemap-store.xml' : 'sitemap-pages.xml'));
                }
            }
        }
        foreach ($landingProducts as $landing => $_service) {
            if (!isset($pages['/' . $landing])) {
                $this->issue(12, '/' . $landing . '/ is absent from sitemap-pages.xml');
            }
        }
        if ($this->databaseReady) {
            foreach ($this->products as $slug => $_product) {
                if (!isset($store['/product/' . $slug])) {
                    $this->issue(12, '/product/' . $slug . ' is absent from sitemap-store.xml');
                }
            }
        }
        if ($this->offline) {
            $this->issue(11, 'HTTP status checks skipped by --offline');
            return;
        }
        if (!function_exists('curl_init')) {
            $this->issue(11, 'PHP cURL is unavailable; cannot verify HTTP status');
            return;
        }
        $missing = self::BASE_URL . '/_vnv_catalog_check_nonexistent_7f3c91a2';
        $missingStatus = $this->httpStatus($missing);
        if ($missingStatus !== 404) {
            $this->issue(11, $missing . ' returned HTTP ' . ($missingStatus ?: 'unavailable') . ' instead of 404');
        }
        $checked = 0;
        foreach ($sitemaps['all'] as $url) {
            if (parse_url($url, PHP_URL_HOST) !== 'vnvevents.com') {
                $this->issue(11, $url . ' is outside the VNV Events host');
                continue;
            }
            $status = $this->httpStatus($url);
            if ($status !== 200) {
                $this->issue(11, $url . ' returned HTTP ' . ($status ?: 'unavailable'));
            }
            $checked++;
            if ($checked % 100 === 0) {
                fwrite(STDERR, 'HTTP sitemap check: ' . $checked . '/' . count($sitemaps['all']) . "\n");
            }
            // One request at a time, with a small pause, to avoid a production traffic spike.
            usleep(250000);
        }
    }

    private function normalizedPath(string $url): string
    {
        $path = (string)(parse_url($url, PHP_URL_PATH) ?: $url);
        return '/' . trim($path, '/');
    }

    private function httpStatus(string $url): int
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => 'VNV-Catalog-Check/1.0 (+read-only audit)',
        ]);
        curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($status === 405) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'VNV-Catalog-Check/1.0 (+read-only audit)',
            ]);
            curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);
        }
        return $status;
    }

    private function printReport(): void
    {
        echo "VNV catalog check — read-only — " . ($this->offline ? 'offline' : 'HTTP verified') . "\n";
        foreach (self::RULES as $number => $label) {
            $issues = array_values(array_unique($this->issues[$number]));
            $count = count($issues);
            echo ($count ? '❌' : '✅') . ' ' . $number . '. ' . $label . ($count ? " ({$count})" : '') . "\n";
            foreach ($this->all ? $issues : array_slice($issues, 0, 8) as $issue) {
                echo '   - ' . preg_replace('/[\x00-\x1f\x7f]/', ' ', $issue) . "\n";
            }
            if (!$this->all && $count > 8) echo '   - … and ' . ($count - 8) . " more\n";
            foreach ($this->notes[$number] as $note) echo '   · ' . $note . "\n";
        }
        echo "No data was changed.\n";
    }
}
