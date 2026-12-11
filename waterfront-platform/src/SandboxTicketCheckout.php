<?php
declare(strict_types=1);

interface SandboxTicketGateway
{
    public function create(array $params, array $options): object;
    public function retrieve(string $session, array $options): object;
    public function expire(string $session, array $options): object;
    public function refunds(string $charge, array $options): object;
    public function sessionsForPayment(string $intent, array $options): object;
    public function payment(string $intent, array $options): object;
}

/** Reuses the Stripe SDK and hosted Checkout approach of VNV membership. */
final class StripeSandboxTicketGateway implements SandboxTicketGateway
{
    private readonly Stripe\StripeClient $client;

    public function __construct(string $key)
    {
        if (!preg_match('/\Ask_test_[A-Za-z0-9]+\z/D', $key)) {
            throw new InvalidArgumentException('A Stripe sandbox key is required.');
        }
        $this->client = new Stripe\StripeClient($key);
    }

    public function create(array $params, array $options): object
    {
        return $this->client->checkout->sessions->create($params, $options);
    }

    public function retrieve(string $session, array $options): object
    {
        return $this->client->checkout->sessions->retrieve($session, ['expand'=>['payment_intent.latest_charge']], $options);
    }

    public function expire(string $session, array $options): object
    {
        return $this->client->checkout->sessions->expire($session, [], $options);
    }

    public function refunds(string $charge, array $options): object
    {
        return $this->client->refunds->all(['charge'=>$charge,'limit'=>100],$options);
    }

    public function sessionsForPayment(string $intent, array $options): object
    {
        return $this->client->checkout->sessions->all(['payment_intent'=>$intent,'limit'=>10],$options);
    }

    public function payment(string $intent, array $options): object
    {
        return $this->client->paymentIntents->retrieve($intent, [], $options);
    }
}

/** Server-side sandbox only. Not wired to any member route or live key. */
final class SandboxTicketCheckout
{
    public function __construct(private readonly TicketReservations $tickets, private readonly SandboxTicketGateway $gateway) {}

    public function start(array $member, string $holdId, string $account): ?string
    {
        // Values that form the Stripe request are immutable on subsequent retries.
        $hold = $this->tickets->beginCheckout($member,$holdId,$account);
        $options = self::accountOptions($hold);
        if ($hold['checkout_ref'] === null) {
            if (time() >= (int)$hold['checkout_deadline']) {
                throw new ClubError('Checkout could not be recovered automatically. Keep the seat for review.',409);
            }
            $meta = self::metadata($hold);
            $return = storefrontUrl().'/index.php?view=profile';
            $session = $this->gateway->create([
                'mode'=>'payment','payment_method_types'=>['card'],'adaptive_pricing'=>['enabled'=>false],
                'expires_at'=>(int)$hold['checkout_deadline'],
                'client_reference_id'=>$holdId,'metadata'=>$meta,'payment_intent_data'=>['metadata'=>$meta],
                'line_items'=>[['quantity'=>1,'price_data'=>[
                    'currency'=>'usd','unit_amount'=>(int)$hold['amount_cents'],
                    'product_data'=>['name'=>'Waterfront event admission — TEST ONLY'],
                ]]],
                'success_url'=>$return,'cancel_url'=>$return,
            ], $options + ['idempotency_key'=>'waterfront-ticket-'.$holdId.'-v1']);
            $ref = self::reference((string)($session->id ?? ''));
            // A concurrent retry can return a cached create response, so always
            // re-fetch current state before handing out a URL.
        } else {
            $ref = self::reference($hold['checkout_ref']);
        }
        $session = $this->gateway->retrieve($ref,$options);
        $this->observe($hold,$ref,$session);
        if (($session->status ?? '') !== 'open') return null;
        $url = (string)($session->url ?? '');
        if (!str_starts_with($url,'https://checkout.stripe.com/')) {
            throw new ClubError('The provider did not return a hosted sandbox checkout.',409);
        }
        return $url;
    }

    public function reconcile(string $holdId, string $sessionRef, ?string $eventAccount = null): array
    {
        $hold=$this->tickets->checkoutClaim($holdId);
        if ($eventAccount !== null && $hold['checkout_account'] !== $eventAccount) {
            throw new ClubError('Event and reservation use different Stripe accounts.',409);
        }
        $ref=self::reference($sessionRef);
        if ($hold['checkout_ref'] !== null && $hold['checkout_ref'] !== $ref) {
            throw new ClubError('This reservation belongs to a different checkout.',409);
        }
        return $this->observe($hold,$ref,$this->gateway->retrieve($ref,self::accountOptions($hold)));
    }

    /** Canonical provider lookup also handles a refund arriving before Checkout completion. */
    public function reconcileRefund(string $intent, string $account): ?array
    {
        if (!preg_match('/\Api_[A-Za-z0-9_]{8,180}\z/D',$intent)
            || ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account))) {
            throw new ClubError('Invalid provider payment reference.',422);
        }
        $options=$account==='platform'?[]:['stripe_account'=>$account];
        $list=$this->gateway->sessionsForPayment($intent,$options);
        if (($list->has_more ?? null) !== false || !is_array($list->data ?? null)) throw new ClubError('Checkout lookup needs review.',409);
        $matches=array_values(array_filter($list->data,static fn($session)=>
            ($session->metadata->waterfront_program ?? '')==='event_ticket'));
        if (!$matches) {
            $payment=$this->gateway->payment($intent,$options);
            if (($payment->id ?? '')!==$intent || ($payment->livemode ?? null)!==false
                || ($payment->metadata->waterfront_program ?? '')==='event_ticket') {
                throw new ClubError('Ticket checkout not yet available for refund reconciliation.',409);
            }
            return null; // The account can also be used for non-ticket activity.
        }
        if (count($matches)!==1) throw new ClubError('Multiple checkouts match a payment. Keep inventory for review.',409);
        $holdId=(string)($matches[0]->metadata->hold_id ?? '');
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$holdId)) throw new ClubError('Refund has no valid reservation reference.',409);
        $hold=$this->tickets->checkoutClaim($holdId);
        $ref=self::reference((string)($matches[0]->id ?? ''));
        if ($hold['checkout_account']!==$account || ($hold['checkout_ref']!==null && $hold['checkout_ref']!==$ref)) {
            throw new ClubError('Refund does not belong to the expected checkout account and session.',409);
        }
        $session=$this->gateway->retrieve($ref,$options);
        if (($session->payment_intent->id ?? '')!==$intent) throw new ClubError('Refund does not match the checkout payment.',409);
        return $this->observe($hold,$ref,$session);
    }

    public function closeUnpaid(string $holdId): array
    {
        $hold=$this->tickets->checkoutClaim($holdId);
        $ref=self::reference($hold['checkout_ref'] ?? '');
        $opts=self::accountOptions($hold);
        $session=$this->gateway->retrieve($ref,$opts);
        $this->validateIdentity($hold,$ref,$session);
        if (($session->status ?? '') === 'open') {
            try { $this->gateway->expire($ref,$opts); } catch (Exception) {
                // It might have completed while we requested expiry. The
                // canonical session determines whether to hold, release or fulfill.
            }
        }
        return $this->observe($hold,$ref,$this->gateway->retrieve($ref,$opts));
    }

    private function observe(array $hold, string $ref, object $session): array
    {
        $this->validateIdentity($hold,$ref,$session);
        $status=$session->status ?? '';
        $amount=(int)$hold['amount_cents'];
        $intent=$session->payment_intent ?? null;
        if (in_array($status,['open','expired'],true) && ($session->payment_status ?? '') === 'unpaid'
            && ($status !== 'expired' || $intent === null || (is_object($intent) && ($intent->status ?? '') === 'canceled'))) {
            return $this->tickets->recordVerifiedCheckout($hold['id'],$ref,$status,$amount,'usd');
        }
        $charge=is_object($intent) ? ($intent->latest_charge ?? null) : null;
        $chargeId=is_object($charge) ? (string)($charge->id ?? '') : '';
        $paymentRef=is_object($intent) ? (string)($intent->id ?? '') : '';
        $refunded=is_object($charge) ? ($charge->amount_refunded ?? null) : null;
        if ($status !== 'complete' || ($session->payment_status ?? '') !== 'paid'
            || !preg_match('/\Api_[A-Za-z0-9_]{8,180}\z/D',$paymentRef)
            || ($intent->status ?? '') !== 'succeeded' || ($intent->currency ?? '') !== 'usd'
            || ($intent->amount_received ?? null) !== $amount || ($intent->livemode ?? null) !== false
            || !preg_match('/\Ach_[A-Za-z0-9_]{8,180}\z/D',$chargeId)
            || ($charge->paid ?? null) !== true || ($charge->captured ?? null) !== true
            || ($charge->disputed ?? null) !== false || ($charge->livemode ?? null) !== false
            || ($charge->status ?? '') !== 'succeeded' || ($charge->currency ?? '') !== 'usd'
            || ($charge->payment_intent ?? '') !== $paymentRef || ($charge->amount_captured ?? null) !== $amount
            || !is_int($refunded) || $refunded < 0 || $refunded > $amount
            || ($charge->refunded ?? null) !== ($refunded === $amount)) {
            throw new ClubError('Provider payment needs manual review. No inventory was released.',409);
        }
        // The charge summary alone is not enough: a refund may be pending
        // or require action. Only succeeded refund records are final evidence.
        $refunds=$this->gateway->refunds($chargeId,self::accountOptions($hold));
        $sum=0;
        $seen=[];
        if (($refunds->has_more ?? null) !== false || !is_array($refunds->data ?? null)) throw new ClubError('Refund details require manual review.',409);
        foreach($refunds->data as $refund) {
            $refundId=(string)($refund->id ?? '');
            if (!preg_match('/\Are_[A-Za-z0-9_]{8,180}\z/D',$refundId) || isset($seen[$refundId])
                || ($refund->charge ?? '') !== $chargeId || ($refund->payment_intent ?? '') !== $paymentRef
                || ($refund->currency ?? '') !== 'usd' || !is_int($refund->amount ?? null)
                || $refund->amount <= 0 || $refund->amount > $amount
                || !in_array($refund->status ?? '',['succeeded','failed','canceled'],true)) {
                throw new ClubError('Refund details require manual review.',409);
            }
            $seen[$refundId]=true;
            if ($refund->status === 'succeeded') $sum += $refund->amount;
        }
        if ($sum !== $refunded) throw new ClubError('Refund totals do not agree. No inventory was released.',409);
        return $this->tickets->recordVerifiedCheckout($hold['id'],$ref,'paid',$amount,'usd',$paymentRef,$refunded);
    }

    private function validateIdentity(array $hold, string $ref, object $session): void
    {
        if (($session->id ?? '') !== $ref || ($session->object ?? '') !== 'checkout.session' || ($session->livemode ?? null) !== false
            || ($session->client_reference_id ?? '') !== $hold['id'] || ($session->mode ?? '') !== 'payment'
            || ($session->currency ?? '') !== 'usd' || ($session->amount_total ?? null) !== (int)$hold['amount_cents']
            || ($session->expires_at ?? null) !== (int)$hold['checkout_deadline']) {
            throw new ClubError('Provider session does not match the sandbox ticket reservation.',409);
        }
        foreach(self::metadata($hold) as $key=>$value) {
            if (($session->metadata->$key ?? null) !== $value) {
                throw new ClubError('Provider metadata does not match the ticket reservation.',409);
            }
        }
    }

    private static function metadata(array $hold): array
    {
        return ['waterfront_program'=>'event_ticket','hold_id'=>$hold['id'],'experience_id'=>$hold['experience_id']];
    }

    private static function reference(string $ref): string
    {
        if (!preg_match('/\Acs_test_[A-Za-z0-9_]{8,180}\z/D',$ref)) throw new ClubError('Invalid sandbox checkout reference.',422);
        return $ref;
    }

    private static function accountOptions(array $hold): array
    {
        return $hold['checkout_account']==='platform' ? [] : ['stripe_account'=>$hold['checkout_account']];
    }
}
