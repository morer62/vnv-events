<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
if (App\Utils\SiteContext::siteKey() !== 'vnvevents') { exit("VNV Events only.\n"); }
$db = new App\Repositories\Connection();
$owner = App\Utils\SiteContext::businessOwnerId();
// Read-only inventory: public marketing content, scoped to the VNV owner/site.
// Never search applicant, customer, order, email or payment data.
$queries = [
    'store_products' => "SELECT id,name AS title,slug FROM store_products WHERE id_owner=:owner AND site_key IN ('vnvevents','shared','global','all_sites') AND LOWER(CONCAT_WS(' ',name,short_description,description)) REGEXP 'mommy|daddy|break club'",
    'cms_contents' => "SELECT id,title FROM cms_contents WHERE id_owner=:owner AND site_key IN ('vnvevents','shared','global','all_sites') AND LOWER(CONCAT_WS(' ',title,meta_title,meta_description,body_html,content_json)) REGEXP 'mommy|daddy|break club'",
    'cms_pages' => "SELECT p.id,p.title,p.slug FROM cms_pages p JOIN cms_categories c ON c.id=p.id_category WHERE c.id_owner=:owner AND c.site_key IN ('vnvevents','shared','global','all_sites') AND LOWER(CONCAT_WS(' ',p.title,p.short_description,p.meta_title,p.meta_description,p.template_source)) REGEXP 'mommy|daddy|break club'",
];
foreach ($queries as $table => $sql) {
    try {
        $db->query($sql); $db->bind(':owner', $owner);
        echo $table . ': ' . json_encode($db->fetchAll(), JSON_UNESCAPED_SLASHES) . PHP_EOL;
    } catch (Throwable $error) {
        if ($error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1146) { echo $table . ': legacy table not installed' . PHP_EOL; } else { echo $table . ': unavailable (' . get_class($error) . ')' . PHP_EOL; }
    }
}
