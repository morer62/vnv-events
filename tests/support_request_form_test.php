<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/Services/SupportRequestForm.php';
require dirname(__DIR__) . '/src/Services/VnvProductionsFormGuard.php';
require dirname(__DIR__) . '/src/Services/GourmetLeadRateLimiter.php';

use App\Services\SupportRequestForm;
use App\Services\VnvProductionsFormGuard;
use App\Services\GourmetLeadRateLimiter;

function assertSupport(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function rejectsSupport(array $post, array $session): bool
{
    try {
        SupportRequestForm::validate($post, $session);
        return false;
    } catch (DomainException) {
        return true;
    }
}

$session = [];
$token = SupportRequestForm::csrfToken($session);
assertSupport(strlen($token) === 48, 'CSRF token length is wrong.');
assertSupport(SupportRequestForm::csrfToken($session) === $token, 'CSRF token changed during the same form session.');

$post = [
    '_token' => $token,
    'website_confirm' => '',
    'name' => "  Jane\r\nDoe  ",
    'email' => 'jane@example.org',
    'message' => "  I need help with my event.\nPlease call me.  ",
];
$valid = SupportRequestForm::validate($post, $session);
assertSupport($valid['name'] === 'Jane  Doe', 'Name control characters were not removed.');
assertSupport($valid['message'] === "I need help with my event.\nPlease call me.", 'Message formatting was not preserved.');
assertSupport($valid['discard'] === false, 'A genuine request was discarded.');

assertSupport(rejectsSupport($post, []), 'Missing session token was accepted.');
assertSupport(rejectsSupport($post + [], ['support_request_csrf' => str_repeat('b', 48)]), 'Invalid session token was accepted.');
assertSupport(rejectsSupport(array_replace($post, ['_token' => ['bad']]), $session), 'Array CSRF token was accepted.');
assertSupport(rejectsSupport(array_replace($post, ['email' => 'not-an-email']), $session), 'Invalid email was accepted.');
assertSupport(rejectsSupport(array_replace($post, ['message' => str_repeat('x', 5001)]), $session), 'Oversized message was accepted.');
assertSupport(rejectsSupport(array_replace($post, ['name' => ['bad']]), $session), 'Array name was accepted.');

$bot = SupportRequestForm::validate(array_replace($post, ['website_confirm' => 'https://example.org']), $session);
assertSupport($bot['discard'] === true, 'Honeypot submission was not discarded.');
assertSupport(SupportRequestForm::renewCsrfToken($session) !== $token, 'CSRF token did not rotate.');

$assessment = [
    'success' => true,
    'action' => VnvProductionsFormGuard::SUPPORT,
    'hostname' => 'vnvevents.com',
    'score' => 0.9,
];
assertSupport(VnvProductionsFormGuard::verifiedScore($assessment, VnvProductionsFormGuard::SUPPORT, 0.5) === 0.9, 'Valid Support CAPTCHA was rejected.');
assertSupport(VnvProductionsFormGuard::verifiedScore(array_replace($assessment, ['hostname' => 'attacker.example']), VnvProductionsFormGuard::SUPPORT, 0.5) === null, 'Foreign CAPTCHA hostname was accepted.');
assertSupport(VnvProductionsFormGuard::verifiedScore(array_replace($assessment, ['action' => VnvProductionsFormGuard::QUICK]), VnvProductionsFormGuard::SUPPORT, 0.5) === null, 'Wrong CAPTCHA action was accepted.');
assertSupport(VnvProductionsFormGuard::verifiedScore(array_replace($assessment, ['score' => 0.2]), VnvProductionsFormGuard::SUPPORT, 0.5) === null, 'Low-score CAPTCHA was accepted.');
foreach ([VnvProductionsFormGuard::PARTNERSHIP, VnvProductionsFormGuard::QUICK, VnvProductionsFormGuard::SPONSOR, VnvProductionsFormGuard::PODCAST_GUEST] as $action) {
    $productionAssessment = array_replace($assessment, ['action' => $action]);
    assertSupport(VnvProductionsFormGuard::verifiedScore($productionAssessment, $action, 0.5) === 0.9, 'Valid Productions CAPTCHA was rejected.');
    assertSupport(VnvProductionsFormGuard::verifiedScore($productionAssessment, VnvProductionsFormGuard::SUPPORT, 0.5) === null, 'Productions CAPTCHA was accepted for Support.');
}
assertSupport(GourmetLeadRateLimiter::decision(0, 0)['allowed'] === true, 'A first request was rate-limited.');
assertSupport(GourmetLeadRateLimiter::decision(5, 5)['allowed'] === false, 'The ten-minute limit was not enforced.');
assertSupport(GourmetLeadRateLimiter::decision(0, 20)['allowed'] === false, 'The daily limit was not enforced.');

echo 'Support request form security checks passed.' . PHP_EOL;
