<?php
// Point the club subdomain to this directory. Accounts and staff tools stay in
// the VNV application, while this front door has its own brand and host session.
require dirname(__DIR__, 2) . "/vendor/autoload.php";
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->load();
if (
    strtolower($_SERVER["HTTP_HOST"] ?? "") === "waterfront.vnvevents.com" &&
    (empty($_SERVER["HTTPS"]) || $_SERVER["HTTPS"] === "off")
) {
    $uri = $_SERVER["REQUEST_URI"] ?? "/";
    if (!str_starts_with($uri, "/") || str_starts_with($uri, "//")) {
        $uri = "/";
    }
    header("Location: https://waterfront.vnvevents.com" . $uri, true, 308);
    exit();
}
header("X-Content-Type-Options: nosniff");
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax",
]);
session_start();
$waterfront_front_door = true;
if (($_GET["action"] ?? "") === "apply") {
    require dirname(__DIR__, 2) . "/src/views/api/public/waterfront/index.php";
} elseif ($waterfront_partners_page ?? false) {
    require dirname(__DIR__, 2) . "/src/views/public/pages/vnv-events-productions/the-waterfront-mom-club/partners.php";
} else {
    require dirname(__DIR__, 2) .
        "/src/views/public/pages/vnv-events-productions/the-waterfront-mom-club/index.php";
}
