<?php

// Emulate public/.htaccess only for the local PHP development server.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = dirname(__DIR__) . '/public' . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}

$_GET['url'] = ltrim($path, '/');
require dirname(__DIR__) . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $relative = substr($class, 4);
    $source = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($source)) require $source;
}, true, true);
session_start();
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
(new App\Kernel())->run();
