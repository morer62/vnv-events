<?php

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/src/views/public/pages/blog/index.php');
$template = file_get_contents($root . '/src/views/public/pages/blog/index.twig');

assert(str_contains($controller, 'SELECT COUNT(*) AS total FROM cms_contents c WHERE'), 'Blog total must query all published posts');
assert(str_contains($controller, 'COUNT(DISTINCT c.id) AS posts_count'), 'Category badges must aggregate all published posts');
assert(str_contains($controller, "'total_posts' => \$totalPosts"), 'Blog total must reach the template');
assert(str_contains($template, 'total_posts|default(0)'), 'Blog headline must show the full count');
assert(!str_contains($template, 'featured_posts|length + recent_posts|length'), 'Blog headline must not count only visible cards');

$autoload = getenv('VNV_VENDOR_AUTOLOAD') ?: $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    $twig = new Twig\Environment(new Twig\Loader\ArrayLoader());
    foreach (['asset_for', 'path'] as $name) {
        $twig->addFunction(new Twig\TwigFunction($name, static fn ($value) => $value));
    }
    $twig->parse($twig->tokenize(new Twig\Source($template, 'blog/index.twig')));
}

echo "VNV blog count contract passed.\n";
