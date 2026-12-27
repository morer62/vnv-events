<?php declare(strict_types=1);

use Stripe\StripeClient;

/** Waterfront owns the schedule. Stripe stores the card and processes individual PaymentIntents. */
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
            error_log('Waterfront renewal error: '.get_class($e));
            throw new ClubError('Unable to confirm this billing request. Please try again or contact the club.',503);
        }
    }

    public function latest(string $id): ?array
    {
        return $this->q('SELECT * FROM club_membership_subscriptions WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 1',[$id])->fetch() ?: null;
    }

    public function running(string $id): ?array
    {
        return $this->q("SELECT * FROM club_membership_subscriptions WHERE user_id=? AND state NOT IN ('canceled','expired','test_complete') LIMIT 1",[$id])->fetch() ?: null;
    }

    public function renewalAccount(array $user): array
    {
        if (PlayReview::enabled() || $user['role']!=='member' || !in_array($user['status'],['active','expired','pending'],true)) {
            throw new ClubError('An approved club membership is required.',403);
        }
        $account=$this->q("SELECT u.id,u.email,u.status,g.county,p.program,s.state AS organization
            FROM club_users u JOIN club_member_regions g ON g.user_id=u.id
            LEFT JOIN club_membership_paths p ON p.user_id=u.id
            LEFT JOIN club_sponsor_profiles s ON s.user_id=u.id
            WHERE u.id=? AND u.role='member' AND u.status IN ('active','pending') AND u.verified_at IS NOT NULL",[$user['id']])->fetch();
        if (!$account || !isset($this->club->serviceArea()->configured()[$account['county']])) {
            throw new ClubError('Check your membership and service area with the club.',409);
        }
        if ($account['status']==='pending' && (!$this->club->billing()->gate($account['email'])['sandbox']
            || !$this->club->billing()->testPeriodEnd($account['id']))) {
            throw new ClubError('Complete your first membership payment before renewing.',403);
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

    public function renewalDate(string $id,bool $sandbox): int
    {
        $due=$this->dueDate($id);
        return $sandbox ? max($due,$this->club->billing()->testPeriodEnd($id)) : $due;
    }

    public static function install(PDO $db): void
    {
        $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
        $columns=$db->query($mysql?'SHOW COLUMNS FROM club_membership_subscriptions':'PRAGMA table_info(club_membership_subscriptions)')
            ->fetchAll(PDO::FETCH_COLUMN,$mysql?0:1);
        if (!in_array('cycle_anchor',$columns,true) && $db->query("SELECT 1 FROM club_membership_subscriptions
            WHERE state NOT IN ('canceled','expired') LIMIT 1")->fetchColumn()) {
            throw new RuntimeException('Reconcile existing Stripe subscriptions before enabling Waterfront renewals.');
        }
        foreach ([
            'payment_method_id'=>'VARCHAR(190)', 'cycle_anchor'=>'BIGINT', 'intent_id'=>'VARCHAR(190)',
            'attempt_id'=>'CHAR(32)', 'setup_checkout_id'=>'VARCHAR(190)',
            'environment'=>"VARCHAR(12) NOT NULL DEFAULT 'production'",
        ] as $column=>$type) {
            if (!in_array($column,$columns,true)) $db->exec("ALTER TABLE club_membership_subscriptions ADD COLUMN $column $type");
        }
    }

    /** Preserve the original day of the month across short months and local clock changes. */
    public static function nextPeriod(int $start,string $interval,int $anchor): int
    {
        $zone=new DateTimeZone('America/New_York');
        $date=(new DateTimeImmutable('@'.$start))->setTimezone($zone);
        $day=(int)(new DateTimeImmutable('@'.$anchor))->setTimezone($zone)->format('j');
        $next=$date->modify('first day of next month');
        if ($interval==='year') $next=$next->modify('+11 months');
        return $next->setDate((int)$next->format('Y'),(int)$next->format('n'),min($day,(int)$next->format('t')))->getTimestamp();
    }

    public function canStart(?string $email=null): bool
    {
        return $this->club->billing()->gate($email)['provider_ready']
            && $this->club->paymentProviders()->activeCredentials()['provider_type']==='stripe';
    }

    private function provider(array $plan): array
    {
        $providers=$this->club->paymentProviders();
        $provider=$providers->activeCredentials();
        if (!$provider || $provider['id']!==$plan['provider_id'] || $provider['provider_type']!=='stripe'
            || $providers->membershipMode()!==$plan['environment'] || !$plan['cycle_anchor'] || $plan['subscription_id']) {
            throw new ClubError('The original payment provider needs review.',409);
        }
        return $provider;
    }

    private static function metadata(array $plan): array
    {
        return ['waterfront_program'=>'renewal','enrollment'=>$plan['id'],'user_id'=>$plan['user_id'],
            'program'=>$plan['program'],'interval'=>$plan['interval_unit'],'amount_cents'=>(string)$plan['amount_cents']];
    }

    private static function validate(object $source,array $plan): void
    {
        foreach (self::metadata($plan) as $key=>$value) {
            if (($source->metadata->$key ?? null)!==$value) throw new ClubError('Renewal reference mismatch.',409);
        }
        if (($source->livemode ?? null)!==($plan['environment']==='production') || ($source->customer ?? null)!==$plan['customer_id']) {
            throw new ClubError('Renewal account or payment mode mismatch.',409);
        }
    }

    private static function billingUrl(): string
    {
        return storefrontUrl().'/'.MembershipBilling::paymentUrl().'#renewals';
    }

    private function setup(object $client,array $plan,array $provider): object
    {
        return ClientPaymentMethods::createSetup($client,$provider,$plan['customer_id'],self::metadata($plan));
    }

    private function setupReference(object $client,array $plan,string $id,bool $cancel=false): object
    {
        if (str_starts_with($id,'seti_')) {
            $intent=$client->setupIntents->retrieve($id,['expand'=>['payment_method']]);
            self::validate($intent,$plan);
            if ($intent->id!==$id || $intent->usage!=='off_session') throw new ClubError('Invalid renewal card setup.',409);
            if ($cancel && in_array($intent->status,['requires_payment_method','requires_action','requires_confirmation'],true)) {
                return $client->setupIntents->cancel($id);
            }
            return $intent;
        }
        $session=$client->checkout->sessions->retrieve($id);
        self::validate($session,$plan);
        if ($session->id!==$id || $session->mode!=='setup') throw new ClubError('Unexpected card setup reference.',409);
        if ($cancel && $session->status==='open') return $client->checkout->sessions->expire($id);
        return $session;
    }

    public function cardSetup(array $user,string $id,bool $confirm): array
    {
        $plan=$this->running($user['id']);
        if (!$plan || $plan['id']!==$id || $user['role']!=='member' || empty($user['verified_at'])
            || $user['status']==='suspended') throw new ClubError('Review your renewal options.',403);
        $provider=$this->provider($plan);
        $setup=$plan['state']==='checkout' ? $plan['checkout_id'] : $plan['setup_checkout_id'];
        if (!$setup && in_array($plan['state'],['scheduled','active'],true)) return ['status'=>'confirmed'];
        if (!str_starts_with((string)$setup,'seti_')) throw new ClubError('Review your renewal options.',409);
        if (!$confirm) {
            $intent=$this->setupReference($this->client($provider),$plan,$setup);
            if ($intent->status!=='succeeded') return ClientPaymentMethods::setupResponse($intent,$id);
        }
        $this->sync($id,$provider,$setup);
        $current=$this->running($user['id']);
        return ['status'=>$current && $current['id']===$id && in_array($current['state'],['scheduled','active'],true) && !$current['setup_checkout_id']
            ? 'confirmed':'pending'];
    }

    public function start(array $user,string $interval,string $price,string $date,bool $consent): string
    {
        if (!$consent || !in_array($interval,['month','year'],true)) {
            throw new ClubError('Choose a plan and authorize automatic renewal.');
        }
        $this->club->rate('subscription-start',$user['id'],8,300);
        return $this->transaction(function() use ($user,$interval,$price,$date) {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $account=$this->renewalAccount($user);
            if (!$this->canStart($account['email'])) throw new ClubError('Automatic renewal is unavailable.',409);
            $provider=$this->club->paymentProviders()->activeCredentials();
            $amount=MembershipBilling::rate($this->club->billing()->configuration(),$account['program'],$interval);
            $sandbox=$provider['environment']==='sandbox';
            $due=$this->renewalDate($account['id'],$sandbox);
            if (!$amount || $price!==(string)$amount || $date!==(string)$due) {
                throw new ClubError('The rate or renewal date changed. Review your plan again.',409);
            }
            if ($this->club->billing()->pendingRenewal($account['id'],$sandbox)) {
                throw new ClubError('Resolve the existing renewal request before starting automatic payments.',409);
            }
            $this->club->guardAnnualCapacity($account['county'],$account['id']);
            $client=$this->client($provider);
            $prior=$this->running($account['id']);
            if ($prior) {
                if ($prior['state']!=='checkout' || $prior['provider_id']!==$provider['id']) {
                    throw new ClubError('This membership already has a renewal plan.',409);
                }
                if (str_starts_with($prior['checkout_id'],'seti_') && $prior['interval_unit']===$interval
                    && (int)$prior['amount_cents']===$amount && (int)$prior['due_at']===$due) {
                    return self::billingUrl();
                }
                $previous=$this->setupReference($client,$prior,$prior['checkout_id'],true);
                if (!in_array($previous->status,['expired','canceled'],true)) throw new ClubError('Your last card setup is being confirmed. Refresh this page.',409);
                $this->q("UPDATE club_membership_subscriptions SET state='expired' WHERE id=?",[$prior['id']]);
            }
            $now=time();
            $plan=['id'=>Club::issueId(),'provider_id'=>$provider['id'],'user_id'=>$account['id'],'program'=>$account['program'],
                'amount_cents'=>$amount,'interval_unit'=>$interval,'due_at'=>max($due,$now),'environment'=>$provider['environment']];
            $methods=$this->club->paymentMethods();
            $saved=$methods->forRenewal($account['id'],$provider['id'])[0] ?? null;
            $plan['customer_id']=$methods->customer($account['id'],$provider['id']);
            if (!$plan['customer_id']) {
                $customer=$client->customers->create(['email'=>$account['email'],'metadata'=>self::metadata($plan)]);
                if (!str_starts_with($customer->id,'cus_') || $customer->livemode!==($plan['environment']==='production')) {
                    throw new ClubError('Invalid payment customer.',409);
                }
                $plan['customer_id']=$customer->id;
            }
            $session=$saved ? null : $this->setup($client,$plan,$provider);
            $this->storePlan($plan,$session->id ?? null,$saved['provider_payment_method_id'] ?? null);
            return self::billingUrl();
        });
    }

    private function storePlan(array $plan,?string $setup,?string $method): void
    {
        $created=max(time(),(int)($this->latest($plan['user_id'])['created_at'] ?? 0)+1);
        $this->q("INSERT INTO club_membership_subscriptions
            (id,user_id,provider_id,program,interval_unit,amount_cents,checkout_id,customer_id,environment,state,due_at,cycle_anchor,created_at,payment_method_id)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$plan['id'],$plan['user_id'],$plan['provider_id'],$plan['program'],
            $plan['interval_unit'],$plan['amount_cents'],$setup ?? 'saved_'.$plan['id'],$plan['customer_id'],$plan['environment'],
            $setup?'checkout':'scheduled',$plan['due_at'],$plan['due_at'],$created,$method]);
        $this->club->audit($plan['user_id'],'renewal_authorized',$plan['id']);
    }

    /** A verified checkout supplies the exact price, interval and card the member authorized. */
    public function schedulePaidPlan(array $offer,array $provider,string $interval,string $customer,string $method): void
    {
        $id=$offer['user_id'];
        if ($this->running($id)) return;
        $sandbox=$provider['environment']==='sandbox';
        $due=$this->renewalDate($id,$sandbox);
        if (!$sandbox && $offer['kind']==='initial') {
            // The first paid term starts on activation. Its actual end replaces this estimate.
            $now=time();
            $due=self::nextPeriod($now,$interval,$now);
        }
        $this->storePlan(['id'=>Club::issueId(),'user_id'=>$id,'provider_id'=>$provider['id'],'program'=>$offer['program'],
            'interval_unit'=>$interval,'amount_cents'=>(int)$offer['amount_cents'],'customer_id'=>$customer,
            'environment'=>$provider['environment'],'due_at'=>$due],null,$method);
    }

    public function alignInitialTerm(string $userId): void
    {
        $due=$this->dueDate($userId);
        $this->q("UPDATE club_membership_subscriptions SET due_at=?,cycle_anchor=?
            WHERE user_id=? AND environment='production' AND state IN ('scheduled','past_due') AND intent_id IS NULL",
            [$due,$due,$userId]);
    }

    private function lock(string $id): ?array
    {
        $owner=$this->q('SELECT user_id FROM club_membership_subscriptions WHERE id=?',[$id])->fetchColumn();
        if (!$owner) return null;
        $this->q('UPDATE club_users SET status=status WHERE id=?',[$owner]);
        return $this->q('SELECT * FROM club_membership_subscriptions WHERE id=?',[$id])->fetch() ?: null;
    }

    /** A return URL or webhook can only reconcile an existing setup or charge. */
    public function sync(string $id,array $provider,?string $reference=null): void
    {
        if (PlayReview::enabled()) return;
        $this->transaction(function() use ($id,$provider,$reference) {
            $plan=$this->lock($id);
            if (!$plan || $plan['provider_id']!==$provider['id'] || $plan['environment']!==$provider['environment']
                || in_array($plan['state'],['expired','canceled','test_complete'],true)) return;
            $client=$this->client($provider);
            $setup=$plan['state']==='checkout' ? $plan['checkout_id'] : $plan['setup_checkout_id'];
            if ($setup && (!$reference || $reference===$setup)) {
                $session=$this->setupReference($client,$plan,$setup);
                if (in_array($session->status,['expired','canceled'],true)) {
                    $this->q("UPDATE club_membership_subscriptions SET state=?,setup_checkout_id=NULL WHERE id=?",
                        [$plan['state']==='checkout'?'expired':$plan['state'],$id]);
                    return;
                }
                if (str_starts_with($setup,'cs_')) {
                    if ($session->status!=='complete') return;
                    $intent=$client->setupIntents->retrieve($session->setup_intent,['expand'=>['payment_method']]);
                    if ($intent->id!==$session->setup_intent) throw new ClubError('Invalid renewal card setup.',409);
                } else {
                    $intent=$session;
                    if ($intent->status!=='succeeded') return;
                }
                self::validate($intent,$plan);
                $method=$intent->payment_method;
                if ($intent->status!=='succeeded' || $intent->usage!=='off_session'
                    || !is_object($method) || $method->type!=='card' || $method->customer!==$plan['customer_id']
                    || !str_starts_with($method->id,'pm_') || $method->livemode!==$intent->livemode) {
                    throw new ClubError('The saved card could not be confirmed.',409);
                }
                $this->club->paymentMethods()->save($plan['user_id'],$provider,$plan['customer_id'],$method,true,true);
                $this->q("UPDATE club_membership_subscriptions SET payment_method_id=?,state='scheduled',
                    setup_checkout_id=NULL,intent_id=NULL,attempt_id=NULL WHERE id=?",[$method->id,$id]);
                $this->club->audit($plan['user_id'],'renewal_card_saved',$id);
            } elseif ($plan['intent_id'] && (!$reference || $reference===$plan['intent_id'])) {
                $this->reconcile($client,$plan);
            }
        });
    }

    public function manage(array $user): string
    {
        $this->club->rate('subscription-manage',$user['id'],8,300);
        return $this->transaction(function() use ($user) {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $this->renewalAccount($user);
            $plan=$this->running($user['id']);
            if (!$plan || !$plan['payment_method_id'] || $plan['state']==='processing') {
                throw new ClubError('Review the current payment status before changing the card.',409);
            }
            $provider=$this->provider($plan);
            $client=$this->client($provider);
            if ($plan['setup_checkout_id']) {
                if (str_starts_with($plan['setup_checkout_id'],'seti_')) return self::billingUrl();
                $session=$this->setupReference($client,$plan,$plan['setup_checkout_id'],true);
                if ($session->status!=='expired') throw new ClubError('Refresh your membership page to confirm this card.',409);
            }
            if ($plan['intent_id']) {
                $intent=$this->intent($client,$plan);
                if (in_array($intent->status,['requires_payment_method','requires_action','requires_confirmation'],true)) {
                    $intent=$client->paymentIntents->cancel($intent->id);
                }
                if ($intent->status!=='canceled') throw new ClubError('The previous payment needs review.',409);
            }
            $session=$this->setup($client,$plan,$provider);
            $this->q('UPDATE club_membership_subscriptions SET setup_checkout_id=? WHERE id=?',[$session->id,$plan['id']]);
            return self::billingUrl();
        });
    }

    private function nextCard(array $plan): ?array
    {
        $tried=$this->q("SELECT method_id FROM club_membership_renewal_attempts WHERE plan_id=? AND due_at=?",
            [$plan['id'],$plan['due_at']])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($this->club->paymentMethods()->forRenewal($plan['user_id'],$plan['provider_id']) as $card) {
            if ($card['provider_customer_id']===$plan['customer_id'] && !in_array($card['id'],$tried,true)) return $card;
        }
        return null;
    }

    /** Called under the member lock, including when a card is revoked or removed. */
    public function refreshCard(array $plan,array $provider): void
    {
        if ($plan['provider_id']!==$provider['id'] || $plan['state']==='processing' || $plan['setup_checkout_id']) return;
        $card=$this->nextCard($plan);
        if ($plan['state']==='past_due' && !$card) return;
        $this->q("UPDATE club_membership_subscriptions SET state=?,payment_method_id=?,intent_id=NULL,attempt_id=NULL WHERE id=?",
            [$card?'scheduled':'past_due',$card['provider_payment_method_id'] ?? null,$plan['id']]);
    }

    private function intent(object $client,array $plan): object
    {
        $intent=$client->paymentIntents->retrieve($plan['intent_id'],['expand'=>['latest_charge']]);
        self::validate($intent,$plan);
        if ($intent->id!==$plan['intent_id'] || $intent->currency!=='usd' || $intent->amount!==(int)$plan['amount_cents']
            || ($intent->metadata->due_at ?? '')!==(string)$plan['due_at']
            || ($intent->metadata->attempt ?? '')!==$plan['attempt_id']
            || ($intent->payment_method && $intent->payment_method!==$plan['payment_method_id'])) {
            throw new ClubError('Renewal payment details need review.',409);
        }
        return $intent;
    }

    /** Persist an unconfirmed intent before attempting a charge. A retry always uses the same intent. */
    private function prepare(string $id,int $now): void
    {
        $this->transaction(function() use ($id,$now) {
            $plan=$this->lock($id);
            if (!$plan || !in_array($plan['state'],['scheduled','active'],true) || $plan['setup_checkout_id']
                || $plan['intent_id'] || (int)$plan['due_at']>$now) return;
            if ($plan['environment']==='production' && !$this->dueDate($plan['user_id'])) return;
            $account=$this->renewalAccount(['id'=>$plan['user_id'],'role'=>'member','status'=>'active']);
            if ($plan['program']!==$account['program'] || $this->dueDate($account['id'])>(int)$plan['due_at']) {
                throw new ClubError('The renewal is no longer eligible.',409);
            }
            $card=$this->nextCard($plan);
            if (!$card) {
                $this->q("UPDATE club_membership_subscriptions SET state='past_due',payment_method_id=NULL WHERE id=?",[$id]);
                return;
            }
            $plan['payment_method_id']=$card['provider_payment_method_id'];
            $this->club->guardAnnualCapacity($account['county'],$account['id']);
            $client=$this->client($this->provider($plan));
            $attempt=Club::issueId();
            $intent=$client->paymentIntents->create([
                'amount'=>(int)$plan['amount_cents'],'currency'=>'usd','customer'=>$plan['customer_id'],
                'payment_method'=>$plan['payment_method_id'],'payment_method_types'=>['card'],
                'description'=>'Waterfront '.$plan['program'].' membership renewal',
                'metadata'=>self::metadata($plan)+['due_at'=>(string)$plan['due_at'],'attempt'=>$attempt],
            ],['idempotency_key'=>'wf-renewal-create-'.$attempt]);
            self::validate($intent,$plan);
            if (!str_starts_with($intent->id,'pi_') || $intent->status!=='requires_confirmation') {
                throw new ClubError('Unable to prepare the renewal payment.',409);
            }
            $this->q("INSERT INTO club_membership_renewal_attempts (id,plan_id,due_at,method_id,intent_id,state,created_at)
                VALUES (?,?,?,?,?,'processing',?)",[$attempt,$id,$plan['due_at'],$card['id'],$intent->id,$now]);
            $this->q("UPDATE club_membership_subscriptions SET intent_id=?,attempt_id=?,payment_method_id=?,state='processing' WHERE id=?",
                [$intent->id,$attempt,$plan['payment_method_id'],$id]);
        });
    }

    private function charge(string $id,int $now): void
    {
        $this->transaction(function() use ($id,$now) {
            $plan=$this->lock($id);
            if (!$plan || $plan['state']!=='processing' || (int)$plan['due_at']>$now) return;
            $client=$this->client($this->provider($plan));
            $intent=$this->intent($client,$plan);
            if ($intent->status==='requires_confirmation') {
                $account=$this->renewalAccount(['id'=>$plan['user_id'],'role'=>'member','status'=>'active']);
                if ($account['program']!==$plan['program'] || $this->dueDate($account['id'])>(int)$plan['due_at']) {
                    throw new ClubError('The renewal period changed.',409);
                }
                $this->club->guardAnnualCapacity($account['county'],$account['id']);
                try {
                    $client->paymentIntents->confirm($intent->id,['off_session'=>true],
                        ['idempotency_key'=>'wf-renewal-confirm-'.$plan['attempt_id']]);
                } catch (\Stripe\Exception\CardException $e) {
                    // A decline or authentication requirement is handled using the provider's current state.
                }
            }
            $this->reconcile($client,$plan);
        });
    }

    private function reconcile(object $client,array $plan): void
    {
        $intent=$this->intent($client,$plan);
        if (in_array($intent->status,['requires_payment_method','requires_action','canceled'],true)) {
            $this->q("UPDATE club_membership_renewal_attempts SET state='failed' WHERE id=?",[$plan['attempt_id']]);
            $error=$intent->last_payment_error ?? null;
            $canRetry=$intent->status==='requires_payment_method' && $intent->amount_received===0
                && in_array($error->code ?? '',['card_declined','expired_card','payment_method_unactivated'],true)
                && in_array($error->decline_code ?? '',['','insufficient_funds','expired_card','card_not_supported','card_velocity_exceeded','invalid_account'],true);
            $backup=$canRetry ? $this->nextCard($plan) : null;
            if ($backup) {
                $this->q("UPDATE club_membership_subscriptions SET state='scheduled',payment_method_id=?,intent_id=NULL,attempt_id=NULL WHERE id=?",
                    [$backup['provider_payment_method_id'],$plan['id']]);
                $this->club->audit(null,'renewal_backup_selected',$backup['id']);
            } else {
                $this->q("UPDATE club_membership_subscriptions SET state='past_due' WHERE id=?",[$plan['id']]);
                $this->club->audit(null,'renewal_payment_needs_attention',$plan['id']);
            }
            return;
        }
        if ($intent->status==='processing' || $intent->status==='requires_confirmation') return;
        $charge=$intent->latest_charge;
        $amount=(int)$plan['amount_cents'];
        if ($intent->status!=='succeeded' || $intent->amount_received!==$amount || $intent->payment_method!==$plan['payment_method_id']
            || !$charge || !$charge->paid || !$charge->captured || $charge->amount_captured!==$amount
            || $charge->amount_refunded!==0 || $charge->disputed) {
            throw new ClubError('The renewal payment needs review.',409);
        }
        $this->q("UPDATE club_membership_renewal_attempts SET state='paid' WHERE id=?",[$plan['attempt_id']]);
        if ($plan['environment']==='sandbox') {
            $this->q("UPDATE club_membership_subscriptions SET state='test_complete' WHERE id=?",[$plan['id']]);
            $this->club->audit(null,'renewal_test_confirmed',$plan['id']);
            return;
        }
        $start=(int)$plan['due_at'];
        $end=self::nextPeriod($start,$plan['interval_unit'],(int)$plan['cycle_anchor']);
        $paidAt=(int)$charge->created;
        if ($paidAt>=$end) {
            $start=$paidAt;
            $end=self::nextPeriod($start,$plan['interval_unit'],$start);
        }
        $this->recordPayment($plan,$intent->id,$paidAt,$start,$end);
        $this->q("UPDATE club_membership_subscriptions SET state='active',due_at=?,intent_id=NULL,attempt_id=NULL WHERE id=?",
            [$end,$plan['id']]);
    }

    public function runDue(): array
    {
        if (PlayReview::enabled()) throw new ClubError('Renewals are unavailable in review mode.',403);
        $now=time();
        $result=['setups'=>0,'due'=>0,'errors'=>0];
        $plans=$this->q("SELECT * FROM club_membership_subscriptions WHERE state='checkout' OR setup_checkout_id IS NOT NULL
            OR (state IN ('scheduled','active','processing') AND due_at<=?) ORDER BY due_at,id",[$now])->fetchAll();
        foreach ($plans as $plan) {
            try {
                if ($plan['state']==='checkout' || $plan['setup_checkout_id']) {
                    $this->sync($plan['id'],$this->provider($plan));
                    $result['setups']++;
                }
                if ((int)$plan['due_at']>$now) continue;
                $this->prepare($plan['id'],$now);
                $this->charge($plan['id'],$now);
                $result['due']++;
            } catch (Throwable $error) {
                $result['errors']++;
                error_log('Waterfront renewal '.$plan['id'].' needs review ('.get_class($error).').');
            }
        }
        return $result;
    }

    private function recordPayment(array $plan,string $payment,int $paidAt,int $start,int $end): void
    {
        $id=$plan['user_id'];
        $cents=(int)$plan['amount_cents'];
        if ($start<$this->dueDate($id)) throw new ClubError('This period overlaps an existing membership.',409);
        $now=time();
        $request=Club::issueId();
        $offer=Club::issueId();
        $concept='Waterfront '.($plan['interval_unit']==='month'?'monthly':'annual').' '.$plan['program'].' renewal';
        $this->q("INSERT INTO club_membership_requests (id,user_id,kind,state,created_at,decided_at)
            VALUES (?,?,'renewal','fulfilled',?,?)",[$request,$id,$now,$now]);
        $this->q("INSERT INTO club_membership_offers (id,request_id,user_id,concept,amount_cents,agreement_text,state,created_by,created_at,offered_at)
            VALUES (?,?,?,?,?,?,'direct',?,?,?)",[$offer,$request,$id,$concept,$cents,'Automatic renewal authorized by the member.',$id,$now,$now]);
        $this->q('INSERT INTO club_membership_offer_programs (offer_id,program,interval_unit) VALUES (?,?,?)',[$offer,$plan['program'],$plan['interval_unit']]);
        $reference='renewal_'.$plan['attempt_id'];
        $this->q("INSERT INTO club_membership_checkouts (offer_id,provider_account,provider_session,checkout_url,created_at)
            VALUES (?,?,?,'',?)",[$offer,'renewal:'.$plan['provider_id'],$reference,$now]);
        $this->q("INSERT INTO club_membership_verified_payments (offer_id,provider_session,provider_payment,amount_cents,currency,verified_at)
            VALUES (?,?,?,?,'USD',?)",[$offer,$reference,$payment,$cents,$now]);
        $this->q("INSERT INTO club_membership_terms (id,offer_id,user_id,provider_session,provider_payment,amount_cents,currency,paid_at,starts_at,ends_at)
            VALUES (?,?,?,?,?,?,'USD',?,?,?)",[Club::issueId(),$offer,$id,$reference,$payment,$cents,$paidAt,$start,$end]);
        if ($plan['program']==='sponsor') {
            $this->q('INSERT INTO club_sponsor_terms (offer_id,user_id,starts_at,ends_at) VALUES (?,?,?,?)',[$offer,$id,$start,$end]);
        }
        $this->club->audit(null,'renewal_payment_verified',$offer);
    }

    public function cancel(array $user): void
    {
        if (PlayReview::enabled() || $user['role']!=='member' || empty($user['verified_at'])) {
            throw new ClubError('Sign in to manage your renewal.',403);
        }
        $this->transaction(function() use ($user) {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $this->cancelForRemoval($user['id']);
        });
    }

    public function cancelForRemoval(string $userId): void
    {
        $plan=$this->running($userId);
        if (!$plan) return;
        if ($plan['state']==='processing') {
            throw new ClubError('A renewal is being processed. Review its status before cancelling.',409);
        }
        $this->q("UPDATE club_membership_subscriptions SET state='canceled',setup_checkout_id=NULL,payment_method_id=NULL WHERE id=?",[$plan['id']]);
        $this->club->audit($userId,'renewal_canceled',$plan['id']);
    }
}
