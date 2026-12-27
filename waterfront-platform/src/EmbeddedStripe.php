<?php declare(strict_types=1);

use Stripe\StripeClient;

/** Waterfront card payments use its own Stripe account, never a VNV order or Connect account. */
final class EmbeddedStripe
{
    private readonly StripeClient $client;
    private readonly bool $sandbox;

    public function __construct(array $provider)
    {
        $this->sandbox = ($provider['environment'] ?? '') === 'sandbox';
        $mode = $this->sandbox ? 'test' : 'live';
        if (($provider['provider_type'] ?? '') !== 'stripe'
            || !in_array($provider['environment'] ?? '', ['sandbox','production'], true)
            || (int)($provider['is_verified'] ?? 0) !== 1 || (int)($provider['is_active'] ?? 0) !== 1
            || !preg_match('/\Ask_'.$mode.'_[a-zA-Z0-9]+\z/D', $provider['secret_key'] ?? '')
            || !preg_match('/\Apk_'.$mode.'_[a-zA-Z0-9]+\z/D', $provider['public_key'] ?? '')) {
            throw new ClubError('The active card provider is not ready.', 409);
        }
        $this->client = new StripeClient($provider['secret_key']);
    }

    private function validate(array $offer, bool $sandbox): void
    {
        if ($sandbox !== $this->sandbox
            || !preg_match('/\A[a-f0-9]{32}\z/D', $offer['id'] ?? '')
            || !preg_match('/\A[a-f0-9]{32}\z/D', $offer['user_id'] ?? '')
            || !is_scalar($offer['amount_cents'] ?? null)
            || !preg_match('/\A[1-9][0-9]{1,7}\z/D', (string)$offer['amount_cents'])
            || (int)$offer['amount_cents'] < 50) {
            throw new ClubError('This membership cannot be paid in this environment.', 409);
        }
    }

    private static function metadata(array $offer, bool $sandbox): array
    {
        if (isset($offer['experience_id'])) {
            return ['waterfront_program'=>'club_ticket','waterfront_flow'=>'ticket',
                'ticket_id'=>$offer['id'],'experience_id'=>$offer['experience_id'],'user_id'=>$offer['user_id']];
        }
        return [
            'waterfront_program' => $sandbox ? 'membership_sandbox' : 'membership',
            'offer_id' => $offer['id'],
            'user_id' => $offer['user_id'],
            'waterfront_flow' => 'embedded',
        ];
    }

    public function createCustomer(array $offer): string
    {
        $customer=$this->client->customers->create([
            'email'=>$offer['member_email'], 'metadata'=>['user_id'=>$offer['user_id'],'waterfront_program'=>'saved_card'],
        ],['idempotency_key'=>'wf-payment-customer-'.$offer['id']]);
        if ($customer->livemode!==(!$this->sandbox) || !str_starts_with($customer->id,'cus_')) throw self::review();
        return $customer->id;
    }

    public function prepare(array $offer, bool $sandbox): array
    {
        $this->validate($offer, $sandbox);
        $attempt = (string)($offer['checkout_attempt'] ?? '1');
        $key = 'waterfront-card-'.($sandbox ? 'test-' : 'live-').$offer['id'].'-'.hash('sha256',$attempt);
        $intent = $this->client->paymentIntents->create([
            'amount' => (int)$offer['amount_cents'],
            'currency' => 'usd',
            'payment_method_types' => ['card'],
            ...(!empty($offer['customer']) ? ['customer'=>$offer['customer']] : []),
            ...(!empty($offer['save_card']) ? ['setup_future_usage'=>'off_session'] : []),
            'capture_method' => 'automatic',
            'confirmation_method' => 'automatic',
            'metadata' => self::metadata($offer, $sandbox),
            'description' => (string)$offer['concept'],
            ...(!$sandbox && filter_var($offer['member_email'] ?? '', FILTER_VALIDATE_EMAIL)
                ? ['receipt_email'=>$offer['member_email']] : []),
        ], ['idempotency_key'=>$key]);
        // A repeated creation request may return a cached response from before the card was charged.
        return $this->retrieve($offer, $sandbox, (string)($intent->id ?? ''));
    }

    public function retrieve(array $offer, bool $sandbox, string $reference): array
    {
        $this->validate($offer, $sandbox);
        if (!preg_match('/\Api_[a-zA-Z0-9_]{8,185}\z/D', $reference)) {
            throw new ClubError('Invalid payment reference.', 409);
        }
        $intent = $this->client->paymentIntents->retrieve($reference, ['expand'=>['latest_charge','payment_method']]);
        $amount = (int)$offer['amount_cents'];
        $metadata = $intent->metadata ?? null;
        if (($intent->id ?? null) !== $reference || ($intent->livemode ?? null) !== !$sandbox
            || ($intent->currency ?? '') !== 'usd' || ($intent->amount ?? null) !== $amount
            || ($intent->payment_method_types ?? null) !== ['card']
            || ($intent->confirmation_method ?? null) !== 'automatic'
            || !in_array($intent->capture_method ?? null, ['automatic','automatic_async'], true)) {
            throw self::review();
        }
        foreach (self::metadata($offer, $sandbox) as $key=>$expected) {
            if (($metadata->$key ?? null) !== $expected) throw self::review();
        }
        $changes=[];
        if (!empty($offer['customer']) && $intent->customer!==$offer['customer'] && $intent->status!=='succeeded') {
            if ($intent->customer) {
                throw new ClubError('Use the card entered for this checkout.',409);
            }
            $changes['customer']=$offer['customer'];
        }
        if (isset($offer['save_card']) && $intent->status==='requires_payment_method'
            && $intent->setup_future_usage!==($offer['save_card']?'off_session':null)) {
            $changes['setup_future_usage']=$offer['save_card']?'off_session':'';
        }
        if ($changes) {
            if ($intent->status!=='requires_payment_method' || $intent->amount_received!==0) throw self::review();
            $intent=$this->client->paymentIntents->update($reference,$changes,['expand'=>['latest_charge','payment_method']]);
            if ($intent->id!==$reference || (isset($offer['customer']) && $intent->customer!==$offer['customer'])
                || (isset($offer['save_card']) && $intent->setup_future_usage!==($offer['save_card']?'off_session':null))) throw self::review();
        }
        $charge = $intent->latest_charge ?? null;
        $status = $intent->status ?? '';
        if ($status === 'succeeded') {
            if (($intent->amount_received ?? null) !== $amount || !is_object($charge)
                || ($charge->payment_intent ?? null) !== $reference || ($charge->livemode ?? null) !== !$sandbox
                || ($charge->currency ?? '') !== 'usd' || ($charge->amount ?? null) !== $amount
                || ($charge->amount_captured ?? null) !== $amount || ($charge->amount_refunded ?? null) !== 0
                || ($charge->status ?? null) !== 'succeeded' || ($charge->paid ?? null) !== true
                || ($charge->captured ?? null) !== true || ($charge->refunded ?? null) !== false
                || ($charge->disputed ?? null) !== false || ($charge->payment_method_details->type ?? null) !== 'card') {
                throw self::review();
            }
            $result=['status'=>'confirmed','reference'=>$reference,'payment'=>$reference];
            if (($intent->setup_future_usage ?? null)==='off_session' && is_object($intent->payment_method)
                && $intent->payment_method->id===$charge->payment_method && $intent->payment_method->customer===$intent->customer) {
                $result['card']=$intent->payment_method;
            }
            return $result;
        }
        if ($status === 'canceled' && isset($offer['experience_id']) && $intent->amount_received===0) {
            return ['status'=>'cancelled','reference'=>$reference];
        }
        if ($status === 'processing') return ['status'=>'pending','reference'=>$reference];
        if (!in_array($status, ['requires_payment_method','requires_confirmation','requires_action'], true)
            || ($intent->amount_received ?? null) !== 0
            || ($charge !== null && (!is_object($charge) || ($charge->amount_captured ?? null) !== 0
                || ($charge->amount_refunded ?? null) !== 0 || ($charge->paid ?? null) !== false
                || ($charge->disputed ?? null) !== false))
            || !str_starts_with((string)($intent->client_secret ?? ''), $reference.'_secret_')) {
            throw self::review();
        }
        return ['status'=>'ready','reference'=>$reference,'client_secret'=>$intent->client_secret,
            'action_required'=>$status==='requires_action'];
    }

    public function expireTicket(array $sale): array
    {
        $state=$this->retrieve($sale,$this->sandbox,$sale['reference']);
        if ($state['status']!=='ready') return $state;
        try {
            $this->client->paymentIntents->cancel($sale['reference']);
        } catch (\Stripe\Exception\InvalidRequestException) {
            // A concurrent confirmation may have won the race.
        }
        return $this->retrieve($sale,$this->sandbox,$sale['reference']);
    }

    public function chargeSaved(array $offer,bool $sandbox,string $reference,string $method): array
    {
        $ready=$this->retrieve($offer,$sandbox,$reference);
        if ($ready['status']!=='ready') return $ready;
        if ($ready['action_required']) throw new ClubError('The cardholder must complete verification in Membership & Payments.',409);
        try {
            $this->client->paymentIntents->confirm($reference,['payment_method'=>$method,'off_session'=>true],
                ['idempotency_key'=>'wf-phone-'.hash('sha256',$reference.'|'.$method)]);
        } catch (\Stripe\Exception\CardException $error) {
            $result=$this->retrieve($offer,$sandbox,$reference);
            if ($result['status']!=='ready') return $result;
            if ($error->getStripeCode()==='authentication_required' || $result['action_required']) {
                throw new ClubError('The cardholder must finish verification in Membership & Payments.',409);
            }
            throw new ClubError('The card was declined. Ask the customer to choose another payment method.',422);
        }
        $result=$this->retrieve($offer,$sandbox,$reference);
        if ($result['status']==='ready') throw new ClubError('The cardholder must finish verification in Membership & Payments.',409);
        return $result;
    }

    /** Never start a second payment while a previously issued hosted link could still be paid. */
    public function expirePrior(string $checkoutId, array $offer, bool $sandbox): void
    {
        $this->validate($offer, $sandbox);
        $prefix = $sandbox ? 'cs_test_' : 'cs_live_';
        if (!preg_match('/\A'.$prefix.'[a-zA-Z0-9_]{8,185}\z/D', $checkoutId)) throw self::review();
        $sessions = $this->client->checkout->sessions;
        $session = $sessions->retrieve($checkoutId);
        $this->checkUnpaidSession($session, $checkoutId, $offer, $sandbox);
        if ($session->status === 'expired') return;
        if ($session->status !== 'open') throw self::review();
        $expired = $sessions->expire($checkoutId);
        $this->checkUnpaidSession($expired, $checkoutId, $offer, $sandbox);
        if ($expired->status !== 'expired') throw self::review();
    }

    private function checkUnpaidSession(object $session, string $id, array $offer, bool $sandbox): void
    {
        $metadata = $session->metadata ?? null;
        if (($session->id ?? null) !== $id || ($session->livemode ?? null) !== !$sandbox
            || ($session->mode ?? null) !== 'payment' || ($session->payment_status ?? null) !== 'unpaid'
            || ($session->amount_total ?? null) !== (int)$offer['amount_cents'] || ($session->currency ?? '') !== 'usd'
            || ($session->client_reference_id ?? null) !== $offer['id']
            || ($metadata->waterfront_program ?? null) !== ($sandbox ? 'membership_sandbox' : 'membership')
            || ($metadata->offer_id ?? null) !== $offer['id'] || ($metadata->user_id ?? null) !== $offer['user_id']
            || !in_array($session->status ?? '', ['open','expired'], true)) {
            throw self::review();
        }
    }

    private static function review(): ClubError
    {
        return new ClubError('This payment needs review. Please do not pay again. Contact the club team.', 409);
    }
}
