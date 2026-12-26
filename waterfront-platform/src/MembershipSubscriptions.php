<?php declare(strict_types=1);

use Stripe\StripeClient;

/** Stripe owns recurring billing and card storage. Only a verified invoice can extend a term. */
final class MembershipSubscriptions
{
    public function __construct(private readonly PDO $db, private readonly Club $club,
        private readonly ?Closure $clientFactory=null) {}

    private function q(string $sql,array $args=[]): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private function client(array $provider): object
    {
        if ($this->clientFactory) return ($this->clientFactory)($provider);
        // Use the same invoice shape for every event, independently of the webhook's version.
        return new StripeClient(['api_key'=>$provider['secret_key'],'stripe_version'=>'2024-06-20']);
    }

    private function transaction(Closure $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result=$work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof ClubError) throw $e;
            error_log('Waterfront subscription error: '.get_class($e));
            throw new ClubError('Unable to confirm this billing request. Please try again or contact the club.',503);
        }
    }

    public function latest(string $id): ?array
    {
        return $this->q('SELECT * FROM club_membership_subscriptions WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 1',[$id])->fetch() ?: null;
    }

    public function running(string $id): ?array
    {
        return $this->q("SELECT * FROM club_membership_subscriptions WHERE user_id=? AND state NOT IN ('canceled','expired') LIMIT 1",[$id])->fetch() ?: null;
    }

    private function account(array $user): array
    {
        if (PlayReview::enabled() || $user['role']!=='member' || !in_array($user['status'],['active','expired'],true)) {
            throw new ClubError('An approved club membership is required.',403);
        }
        $account=$this->q("SELECT u.id,u.email,g.county,p.program,s.state AS organization
            FROM club_users u JOIN club_member_regions g ON g.user_id=u.id
            LEFT JOIN club_membership_paths p ON p.user_id=u.id
            LEFT JOIN club_sponsor_profiles s ON s.user_id=u.id
            WHERE u.id=? AND u.role='member' AND u.status='active' AND u.verified_at IS NOT NULL",[$user['id']])->fetch();
        if (!$account || !isset($this->club->serviceArea()->configured()[$account['county']])) {
            throw new ClubError('Check your membership and service area with the club.',409);
        }
        $account['program'] ??= $account['organization']==='approved'?'sponsor':'member';
        if ($account['program']==='member' && $account['organization']==='approved') {
            throw new ClubError('The organization and membership type need review.',409);
        }
        if ($account['program']==='sponsor' && $account['organization']!=='approved') {
            throw new ClubError('The organization needs approval before renewal.',409);
        }
        return $account;
    }

    public function dueDate(string $id): int
    {
        return (int)$this->q('SELECT MAX(ends_at) FROM (
            SELECT ends_at FROM club_membership_terms WHERE user_id=?
            UNION ALL SELECT ends_at FROM club_complimentary_terms WHERE user_id=?
            UNION ALL SELECT ends_at FROM club_sponsor_terms WHERE user_id=?
        ) periods',[$id,$id,$id])->fetchColumn();
    }

    public function canStart(): bool
    {
        if (!$this->club->billing()->gate()['open'] || PlayReview::enabled()) return false;
        $provider=$this->club->paymentProviders()->activeCredentials();
        return $provider && $provider['provider_type']==='stripe' && $provider['environment']==='production';
    }

    private static function metadata(array $plan): array
    {
        return ['waterfront_program'=>'subscription','enrollment'=>$plan['id'],
            'user_id'=>$plan['user_id'],'program'=>$plan['program']];
    }

    private static function validateMetadata(object $source,array $plan): void
    {
        foreach (self::metadata($plan) as $key=>$value) {
            if (($source->metadata->$key ?? null)!==$value) throw new ClubError('Subscription reference mismatch.',409);
        }
        if (($source->livemode ?? false)!==true) throw new ClubError('Only live subscriptions can extend access.',409);
    }

    private static function stripeUrl(string $url,string $domain): string
    {
        if (!str_starts_with($url,'https://'.$domain.'/') || preg_match('/[\r\n]/',$url)) {
            throw new ClubError('The provider did not return a secure payment link.',409);
        }
        return $url;
    }

    private function checkout(object $client,array $account,array $plan): string
    {
        $meta=self::metadata($plan);
        $subscription=['metadata'=>$meta];
        $now=time();
        $due=(int)$plan['due_at'];
        // Stripe Checkout requires a 48-hour lead for trial_end. For shorter remaining
        // terms, start the first full period at the existing expiry without proration.
        if ($due>$now+49*3600) {
            $subscription['trial_end']=$due;
        } elseif ($due>$now) {
            $subscription['billing_cycle_anchor']=$due;
            $subscription['proration_behavior']='none';
        }
        $url=storefrontUrl().'/index.php?view=billing';
        $params=[
            'mode'=>'subscription','payment_method_types'=>['card'],'payment_method_collection'=>'always',
            'client_reference_id'=>$plan['id'],'customer_email'=>$account['email'],
            'success_url'=>$url.'&confirmed=1','cancel_url'=>$url,
            'metadata'=>$meta,'subscription_data'=>$subscription,
            'line_items'=>[['quantity'=>1,'price_data'=>[
                'currency'=>'usd','unit_amount'=>(int)$plan['amount_cents'],
                'recurring'=>['interval'=>$plan['interval_unit']],
                'product_data'=>['name'=>'Waterfront '.MembershipBilling::PROGRAMS[$plan['program']].' membership'],
            ]]],
        ];
        if ($due>$now+1900) $params['expires_at']=min($due-60,$now+86400);
        $session=$client->checkout->sessions->create($params,['idempotency_key'=>'wf-subscription-'.$plan['id']]);
        self::validateMetadata($session,$plan);
        if ($session->mode!=='subscription' || $session->status!=='open' || !str_starts_with($session->id,'cs_live_')) {
            throw new ClubError('The checkout could not be started.',409);
        }
        $link=self::stripeUrl((string)$session->url,'checkout.stripe.com');
        $this->q("INSERT INTO club_membership_subscriptions
            (id,user_id,provider_id,program,interval_unit,amount_cents,checkout_id,state,due_at,created_at)
            VALUES (?,?,?,?,?,?,?,'checkout',?,?)",[$plan['id'],$account['id'],$plan['provider_id'],$plan['program'],
            $plan['interval_unit'],$plan['amount_cents'],$session->id,$due,$now]);
        $this->club->audit($account['id'],'subscription_authorized',$plan['id']);
        return $link;
    }

    public function start(array $user,string $interval,string $price,string $date,bool $consent): string
    {
        if (!$consent || !in_array($interval,['month','year'],true)) {
            throw new ClubError('Choose a plan and authorize automatic renewal.');
        }
        $this->club->rate('subscription-start',$user['id'],8,300);
        return $this->transaction(function() use ($user,$interval,$price,$date) {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $account=$this->account($user);
            if (!$this->canStart()) throw new ClubError('Live membership checkout is unavailable.',409);
            $provider=$this->club->paymentProviders()->activeCredentials();
            $amount=MembershipBilling::rate($this->club->billing()->configuration(),$account['program'],$interval);
            $due=$this->dueDate($account['id']);
            if (!$amount || $price!==(string)$amount || $date!==(string)$due) {
                throw new ClubError('The rate or renewal date changed. Review your plan again.',409);
            }
            if ($this->q("SELECT 1 FROM club_membership_requests WHERE user_id=? AND kind='renewal'
                AND state IN ('requested','offer_pending')",[$account['id']])->fetchColumn()) {
                throw new ClubError('Resolve the existing renewal request before starting automatic payments.',409);
            }
            $this->club->guardAnnualCapacity($account['county'],$account['id']);
            $client=$this->client($provider);
            $prior=$this->running($account['id']);
            if ($prior) {
                if ($prior['state']!=='checkout' || $prior['provider_id']!==$provider['id']) {
                    throw new ClubError('This membership already has a renewal plan.',409);
                }
                $session=$client->checkout->sessions->retrieve($prior['checkout_id']);
                self::validateMetadata($session,$prior);
                if ($session->status==='open' && $prior['interval_unit']===$interval
                    && (int)$prior['amount_cents']===$amount && (int)$prior['due_at']===$due) {
                    return self::stripeUrl($session->url,'checkout.stripe.com');
                }
                if ($session->status==='open') $session=$client->checkout->sessions->expire($prior['checkout_id']);
                if ($session->status!=='expired') throw new ClubError('Your last checkout is being confirmed. Refresh this page.',409);
                $this->q("UPDATE club_membership_subscriptions SET state='expired' WHERE id=?",[$prior['id']]);
            }
            $plan=['id'=>Club::issueId(),'provider_id'=>$provider['id'],'user_id'=>$account['id'],'program'=>$account['program'],
                'amount_cents'=>$amount,'interval_unit'=>$interval,'due_at'=>$due];
            return $this->checkout($client,$account,$plan);
        });
    }

    private function validateSubscription(object $subscription,array $plan): void
    {
        self::validateMetadata($subscription,$plan);
        $items=$subscription->items->data ?? [];
        $price=$items[0]->price ?? null;
        if (count($items)!==1 || $items[0]->quantity!==1 || $price->unit_amount!==(int)$plan['amount_cents']
            || $price->currency!=='usd' || $price->recurring->interval!==$plan['interval_unit']
            || ($price->recurring->interval_count ?? 1)!==1 || $subscription->collection_method!=='charge_automatically'
            || !str_starts_with((string)$subscription->id,'sub_') || !str_starts_with((string)$subscription->customer,'cus_')
            || ($plan['subscription_id'] && $plan['subscription_id']!==$subscription->id)
            || ($plan['customer_id'] && $plan['customer_id']!==$subscription->customer)) {
            throw new ClubError('Subscription terms need review.',409);
        }
    }

    /** Re-fetch provider objects so a return URL, a duplicate or a stale event cannot grant access. */
    public function sync(string $id,array $provider,?string $invoiceId=null): void
    {
        if (PlayReview::enabled() || ($provider['environment']??'')!=='production') return;
        $this->transaction(function() use ($id,$provider,$invoiceId) {
            $owner=$this->q('SELECT user_id FROM club_membership_subscriptions WHERE id=? AND provider_id=?',[$id,$provider['id']])->fetchColumn();
            if (!$owner) throw new ClubError('Unknown subscription.',409);
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$owner]);
            $plan=$this->q('SELECT * FROM club_membership_subscriptions WHERE id=?',[$id])->fetch();
            $client=$this->client($provider);
            $subscriptionId=$plan['subscription_id'];
            if (!$subscriptionId) {
                $session=$client->checkout->sessions->retrieve($plan['checkout_id']);
                self::validateMetadata($session,$plan);
                if ($session->id!==$plan['checkout_id'] || $session->mode!=='subscription') throw new ClubError('Unexpected checkout.',409);
                if ($session->status==='expired') {
                    $this->q("UPDATE club_membership_subscriptions SET state='expired' WHERE id=?",[$id]);
                    return;
                }
                if ($session->status!=='complete' || !$session->subscription) {
                    if ($invoiceId) throw new ClubError('Waiting for subscription confirmation.',409);
                    return;
                }
                $subscriptionId=$session->subscription;
            }
            $sub=$client->subscriptions->retrieve($subscriptionId);
            $this->validateSubscription($sub,$plan);
            if ($sub->id!==$subscriptionId || (isset($session) && $session->customer!==$sub->customer)) {
                throw new ClubError('Invalid subscription owner.',409);
            }
            $state=match ($sub->status) {
                'trialing'=>'scheduled', 'active'=>'active',
                'past_due','unpaid','incomplete','paused'=>'past_due',
                'canceled','incomplete_expired'=>'canceled',
                default=>throw new ClubError('Unknown subscription status.',409),
            };
            if ($sub->cancel_at_period_end && $state==='active') $state='canceling';
            $due=(int)$sub->current_period_end;
            $invoiceId ??= $sub->latest_invoice;
            if ($invoiceId && ($state!=='canceled' || $plan['state']!=='canceled')) {
                $invoice=$client->invoices->retrieve($invoiceId);
                if ($invoice->id!==$invoiceId || $invoice->subscription!==$sub->id || $invoice->customer!==$sub->customer
                    || !$invoice->livemode) throw new ClubError('Invoice ownership mismatch.',409);
                if ($invoice->status==='paid' && $invoice->amount_paid>0) {
                    $this->recordInvoice($client,$plan,$invoice);
                } elseif ($state!=='canceled' && $invoice->status==='open' && $invoice->amount_due>0 && $invoiceId===$sub->latest_invoice) {
                    $state='past_due';
                    $due=(int)$invoice->lines->data[0]->period->start;
                }
            }
            $this->q('UPDATE club_membership_subscriptions SET subscription_id=?,customer_id=?,state=?,due_at=? WHERE id=?',
                [$sub->id,$sub->customer,$state,$due,$id]);
        });
    }

    private function recordInvoice(object $client,array $plan,object $invoice): void
    {
        if ($this->q('SELECT 1 FROM club_membership_verified_payments WHERE provider_session=?',[$invoice->id])->fetchColumn()) return;
        $line=$invoice->lines->data[0] ?? null;
        $cents=(int)$plan['amount_cents'];
        if (!$invoice->paid || $invoice->paid_out_of_band || $invoice->currency!=='usd' || $invoice->amount_paid!==$cents
            || $invoice->total!==$cents || !$invoice->payment_intent || count($invoice->lines->data)!==1
            || $line->type!=='subscription' || $line->amount!==$cents || $line->price->recurring->interval!==$plan['interval_unit']
            || $line->period->end<=$line->period->start) throw new ClubError('Invoice amount or period needs review.',409);
        $intent=$client->paymentIntents->retrieve($invoice->payment_intent,['expand'=>['latest_charge']]);
        $charge=$intent->latest_charge;
        if ($intent->id!==$invoice->payment_intent || $intent->customer!==$invoice->customer || !$intent->livemode
            || $intent->currency!=='usd' || $intent->status!=='succeeded' || $intent->amount_received!==$cents
            || !$charge || !$charge->paid || $charge->amount_refunded!==0 || $charge->disputed) {
            throw new ClubError('The provider has not confirmed this payment.',409);
        }
        $id=$plan['user_id'];
        $account=$this->account(['id'=>$id,'role'=>'member','status'=>'active']);
        if ($account['program']!==$plan['program']) throw new ClubError('The membership program changed.',409);
        $start=(int)$line->period->start;
        $end=(int)$line->period->end;
        if ($start<$this->dueDate($id)) throw new ClubError('This period overlaps an existing membership.',409);
        $this->club->guardAnnualCapacity($account['county'],$id);
        $now=time();
        $paidAt=(int)$invoice->status_transitions->paid_at;
        $request=Club::issueId();
        $offer=Club::issueId();
        $concept='Waterfront '.($plan['interval_unit']==='month'?'monthly':'annual').' '.$plan['program'].' renewal';
        $this->q("INSERT INTO club_membership_requests (id,user_id,kind,state,created_at,decided_at)
            VALUES (?,?,'renewal','fulfilled',?,?)",[$request,$id,$now,$now]);
        $this->q("INSERT INTO club_membership_offers (id,request_id,user_id,concept,amount_cents,agreement_text,state,created_by,created_at,offered_at)
            VALUES (?,?,?,?,?,?,'direct',?,?,?)",[$offer,$request,$id,$concept,$cents,'Automatic renewal authorized by the member.',$id,$now,$now]);
        $this->q('INSERT INTO club_membership_offer_programs (offer_id,program) VALUES (?,?)',[$offer,$plan['program']]);
        $this->q("INSERT INTO club_membership_checkouts (offer_id,provider_account,provider_session,checkout_url,created_at)
            VALUES (?,?,?,'',?)",[$offer,'subscription:'.$plan['provider_id'],$invoice->id,$now]);
        $this->q("INSERT INTO club_membership_verified_payments (offer_id,provider_session,provider_payment,amount_cents,currency,verified_at)
            VALUES (?,?,?,?,'USD',?)",[$offer,$invoice->id,$intent->id,$cents,$now]);
        $this->q("INSERT INTO club_membership_terms (id,offer_id,user_id,provider_session,provider_payment,amount_cents,currency,paid_at,starts_at,ends_at)
            VALUES (?,?,?,?,?,?,'USD',?,?,?)",[Club::issueId(),$offer,$id,$invoice->id,$intent->id,$cents,$paidAt,$start,$end]);
        if ($plan['program']==='sponsor') {
            $this->q('INSERT INTO club_sponsor_terms (offer_id,user_id,starts_at,ends_at) VALUES (?,?,?,?)',[$offer,$id,$start,$end]);
        }
        $this->club->audit(null,'subscription_payment_verified',$offer);
    }

    public function manage(array $user): string
    {
        try {
            return $this->paymentLink($user);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            throw new ClubError('Stripe could not open the billing page. Please try again.',503);
        }
    }

    private function paymentLink(array $user): string
    {
        $this->account($user);
        $plan=$this->running($user['id']);
        if (!$plan || !$plan['customer_id']) throw new ClubError('No saved payment method is available.',409);
        $provider=$this->club->paymentProviders()->subscriptionProvider($plan['provider_id']);
        $client=$this->client($provider);
        $sub=$client->subscriptions->retrieve($plan['subscription_id']);
        $this->validateSubscription($sub,$plan);
        if ($plan['state']==='past_due' && $sub->latest_invoice) {
            $invoice=$client->invoices->retrieve($sub->latest_invoice);
            if ($invoice->status==='open' && $invoice->customer===$plan['customer_id'] && $invoice->subscription===$sub->id
                && $invoice->livemode && $invoice->currency==='usd' && $invoice->amount_due===(int)$plan['amount_cents']) {
                return self::stripeUrl($invoice->hosted_invoice_url,'invoice.stripe.com');
            }
        }
        $session=$client->billingPortal->sessions->create(['customer'=>$plan['customer_id'],
            'return_url'=>storefrontUrl().'/index.php?view=billing','flow_data'=>['type'=>'payment_method_update']]);
        return self::stripeUrl($session->url,'billing.stripe.com');
    }

    public function cancel(array $user): void
    {
        $this->account($user);
        $this->transaction(function() use ($user) {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $this->cancelForRemoval($user['id']);
        });
    }

    public function cancelForRemoval(string $userId): void
    {
        $plan=$this->running($userId);
        if (!$plan) return;
        $client=$this->client($this->club->paymentProviders()->subscriptionProvider($plan['provider_id']));
        $id=$plan['subscription_id'];
        if (!$id) {
            $session=$client->checkout->sessions->retrieve($plan['checkout_id']);
            self::validateMetadata($session,$plan);
            if ($session->status==='open') $session=$client->checkout->sessions->expire($session->id);
            if ($session->status==='complete') $id=$session->subscription;
            elseif ($session->status!=='expired') throw new ClubError('The checkout could not be closed.',409);
        }
        if ($id) {
            $sub=$client->subscriptions->retrieve($id);
            $this->validateSubscription($sub,$plan);
            if ($sub->status!=='canceled') $sub=$client->subscriptions->cancel($id,['invoice_now'=>false,'prorate'=>false]);
            if ($sub->status!=='canceled') throw new ClubError('The cancellation could not be confirmed.',409);
        }
        $this->q("UPDATE club_membership_subscriptions SET state='canceled' WHERE id=?",[$plan['id']]);
        $this->club->audit($userId,'subscription_canceled',$plan['id']);
    }
}
