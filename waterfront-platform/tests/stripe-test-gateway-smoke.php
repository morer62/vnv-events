<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/src/bootstrap.php';

$key = setting('WATERFRONT_STRIPE_KEY');
$account = setting('WATERFRONT_STRIPE_TEST_ACCOUNT');
if (!PaymentSettings::testKeyConfigured() || ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D', $account))) {
    throw new RuntimeException('A private Stripe TEST key and test destination are required.');
}
$gateway = new StripeMembershipGateway($key);
if ($account === 'platform') {
    $destination = (new Stripe\StripeClient($key))->accounts->retrieve(null);
    if (($destination->charges_enabled ?? false) !== true || ($destination->details_submitted ?? false) !== true) {
        throw new RuntimeException('The Stripe TEST platform is not ready to accept Checkout.');
    }
}
$offer = [
    'id' => bin2hex(random_bytes(16)),
    'user_id' => bin2hex(random_bytes(16)),
    'member_email' => 'waterfront-qa@example.test',
    'amount_cents' => 100,
    'concept' => 'Waterfront membership integration QA - TEST ONLY',
];
try {
    $session = $gateway->create($offer, $account);
} catch (Throwable $error) {
    fwrite(STDERR, "Stripe TEST account could not create Checkout. Confirm its business profile and charges capability in the test dashboard.\n");
    exit(1);
}
if (($session->status ?? null) !== 'open' || !str_starts_with((string)($session->url ?? ''), 'https://checkout.stripe.com/')) {
    throw new RuntimeException('Stripe did not create an open TEST Checkout session.');
}
$retrieved = $gateway->retrieve((string)$session->id, $account);
if (($retrieved->status ?? null) !== 'open' || ($retrieved->metadata->offer_id ?? null) !== $offer['id']
    || (int)($retrieved->amount_total ?? -1) !== 100) {
    throw new RuntimeException('Stripe TEST Checkout verification failed.');
}
echo "Stripe TEST Checkout create/retrieve passed. No card was entered and no charge occurred.\n";
