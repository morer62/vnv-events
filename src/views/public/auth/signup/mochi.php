<?php
declare(strict_types=1);

// The Mochi registration route never enters the commercial signup handler.
$mochiSignup = true;
require dirname(__DIR__) . '/login/mochi.php';
