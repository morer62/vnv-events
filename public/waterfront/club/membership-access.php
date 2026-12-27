<?php declare(strict_types=1);

// Use the club session, CSRF checks and payment handlers on the Waterfront domain.
$membershipPortal = true;
$_GET['view'] = match ($_GET['section'] ?? '') {
    'cards'=>'payment-methods', 'history'=>'payment-history', default=>'billing',
};
require __DIR__.'/index.php';
