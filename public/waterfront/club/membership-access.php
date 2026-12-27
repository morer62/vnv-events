<?php declare(strict_types=1);

// Use the club session, CSRF checks and payment handlers on the Waterfront domain.
$membershipPortal = true;
$_GET['view'] = ($_GET['section'] ?? '') === 'cards' ? 'payment-methods' : 'billing';
require __DIR__.'/index.php';
