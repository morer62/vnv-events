<?php
declare(strict_types=1);

use Stripe\StripeClient;

/** Same Stripe Checkout + Connect pattern as VNV's Break Club, scoped to Waterfront offers. */
final class StripeMembershipGateway implements MembershipPaymentGateway
{
    private readonly StripeClient $client;

    public function __construct(string $secretKey)
    {
        if (!preg_match('/\Ask_test_[A-Za-z0-9]+\z/D', $secretKey)) {
            throw new RuntimeException('Only a private Stripe TEST key is accepted in this stage.');
        }
        $this->client = new StripeClient($secretKey);
    }

    public function create(array $offer, string $account): object
    {
        $reference = [
            'waterfront_program' => 'membership',
            'offer_id' => $offer['id'],
            'user_id' => $offer['user_id'],
        ];
        $base = storefrontUrl();
        return $this->client->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false],
            'client_reference_id' => $offer['id'],
            'customer_email' => $offer['member_email'],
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
        ], [
            'stripe_account' => $account,
            'idempotency_key' => 'waterfront-membership-' . $offer['id'] . '-1',
        ]);
    }

    public function retrieve(string $sessionId, string $account): object
    {
        return $this->client->checkout->sessions->retrieve($sessionId, [
            'expand' => ['payment_intent.latest_charge'],
        ], ['stripe_account' => $account]);
    }
}
