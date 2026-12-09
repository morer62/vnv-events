<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php tests/smtp-transport-smoke.php recipient@example.org\n");
    exit(2);
}
require dirname(__DIR__) . '/src/bootstrap.php';
try {
    sendClubTestEmail($argv[1]);
    echo "Waterfront SMTP transport accepted one test message. Inbox delivery requires separate verification.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Waterfront SMTP test failed before delivery. Check private SMTP credentials and provider authorization.\n");
    exit(1);
}
