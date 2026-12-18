<?php
declare(strict_types=1);

use Stripe\StripeClient;

/** Stripe Checkout using the selected, isolated Waterfront provider credentials. */
final class StripeMembershipGateway implements MembershipPaymentGateway
{
    private readonly StripeClient $client;

    public function __construct(string $secretKey, private readonly string $environment = 'sandbox')
    {
        $prefix = $environment === 'production' ? 'live' : 'test';
        if (!in_array($environment, ['sandbox','production'], true)
            || !preg_match('/\Ask_' . $prefix . '_[A-Za-z0-9]+\z/D', $secretKey)) {
            throw new RuntimeException('The private Stripe key does not match the selected environment.');
        }
        $this->client = new StripeClient($secretKey);
    }

    public function create(array $offer, string $account): object
    {
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D', $account)) {
            throw new RuntimeException('Invalid Stripe TEST destination.');
        }
        $sandbox = !empty($offer['isolated_sandbox']);
        if ($sandbox && $this->environment!=='sandbox') throw new RuntimeException('Sandbox checkout cannot use a live provider.');
        $reference = [
            'waterfront_program' => $sandbox?'membership_sandbox':'membership',
            'offer_id' => $offer['id'],
            'user_id' => $offer['user_id'],
        ];
        $base = storefrontUrl();
        $idempotency = ($sandbox?'waterfront-membership-sandbox-':'waterfront-membership-') . $offer['id'] . '-' . ($offer['checkout_attempt'] ?? '1');
        return $this->client->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false],
            'client_reference_id' => $offer['id'],
            ...($sandbox?[]:['customer_email'=>$offer['member_email']]),
            'metadata' => $reference,
            'payment_intent_data' => ['metadata' => $reference],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => (int)$offer['amount_cents'],
                    'product_data' => ['name' => $offer['concept']],
                ],
            ]],
            // Returning to the portal does not grant access; reconciliation does.
            'success_url' => $base . '/index.php?view=profile&checkout_return=1',
            'cancel_url' => $base . '/index.php?view=profile&checkout_return=cancelled',
        ], $account === 'platform'
            ? ['idempotency_key' => $idempotency]
            : ['stripe_account' => $account, 'idempotency_key' => $idempotency]);
    }

    public function retrieve(string $sessionId, string $account): object
    {
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D', $account)) {
            throw new RuntimeException('Invalid Stripe TEST destination.');
        }
        return $this->client->checkout->sessions->retrieve($sessionId, [
            'expand' => ['payment_intent.latest_charge'],
        ], $account === 'platform' ? [] : ['stripe_account' => $account]);
    }
}
