<?php
declare(strict_types=1);
// The independent test portal is retired; its records remain untouched above
// the web root. Waterfront member actions now use VNV's authenticated routes.
http_response_code(410);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
echo '{"message":"This test endpoint is retired."}';
