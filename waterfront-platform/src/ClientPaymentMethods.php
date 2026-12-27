<?php declare(strict_types=1);

use Stripe\StripeClient;

/** A Waterfront member's saved cards are scoped to the club's own payment account. */
final class ClientPaymentMethods
{
    public function __construct(private readonly PDO $db, private readonly Club $club,
        private readonly ?Closure $clientFactory=null) {}

    private function q(string $sql,array $args=[]): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private function transaction(string $userId,Closure $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$userId]);
            $result=$work();
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof ClubError) throw $error;
            error_log('Waterfront saved card error: '.get_class($error));
            throw new ClubError('The card could not be updated. Please try again.',503);
        }
    }

    private function provider(array $user): array
    {
        if (PlayReview::enabled() || $user['role']!=='member' || empty($user['verified_at'])
            || !$this->q("SELECT 1 FROM club_users u WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL
                AND (u.status='active' OR (u.status='pending' AND EXISTS (
                    SELECT 1 FROM club_membership_requests r JOIN club_membership_offers o ON o.request_id=r.id
                    WHERE r.user_id=u.id AND r.state='offer_pending' AND o.state='direct')))",[$user['id']])->fetchColumn()) {
            throw new ClubError('An approved membership is required.',403);
        }
        $provider=$this->club->paymentProviders()->activeCredentials();
        if (!$provider || $provider['provider_type']!=='stripe'
            || $this->club->paymentProviders()->membershipMode()!==$provider['environment']) {
            throw new ClubError('Saved cards are unavailable for the current provider.',409);
        }
        return $provider;
    }

    public function list(string $userId,string $providerId): array
    {
        return $this->q("SELECT * FROM club_client_saved_payment_methods
            WHERE user_id=? AND provider_id=? AND state='active'
            ORDER BY is_default DESC,created_at ASC,id ASC",[$userId,$providerId])->fetchAll();
    }

    public function forPayment(string $userId,string $providerId,string $id): array
    {
        $row=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE id=? AND user_id=? AND provider_id=? AND state='active'",
            [$id,$userId,$providerId])->fetch();
        if (!$row) throw new ClubError('This payment method is unavailable.',403);
        return $row;
    }

    public function customer(string $userId,string $providerId): ?string
    {
        $customer=$this->q("SELECT provider_customer_id FROM club_client_saved_payment_methods
            WHERE user_id=? AND provider_id=? ORDER BY created_at DESC LIMIT 1",[$userId,$providerId])->fetchColumn();
        return $customer ?: null;
    }

    private static function metadata(array $row): array
    {
        return ['waterfront_program'=>'saved_card','card_setup'=>$row['id'],'user_id'=>$row['user_id']];
    }

    private static function validate(object $object,array $row,array $provider): void
    {
        if ($object->livemode!==($provider['environment']==='production') || $object->customer!==$row['provider_customer_id']) {
            throw new ClubError('Payment account mismatch.',409);
        }
        foreach (self::metadata($row) as $key=>$value) {
            if (($object->metadata->$key ?? null)!==$value) throw new ClubError('Card setup reference mismatch.',409);
        }
    }

    private function client(array $provider): object
    {
        return $this->clientFactory ? ($this->clientFactory)($provider) : new StripeClient($provider['secret_key']);
    }

    public function add(array $user,bool $authorize,bool $byPhone=false): string
    {
        $this->club->rate('saved-card',$user['id'],8,300);
        return $this->transaction($user['id'],function() use ($user,$authorize,$byPhone) {
            $provider=$this->provider($user);
            $client=$this->client($provider);
            $plan=$this->club->subscriptions()->running($user['id']);
            if ($plan && ($plan['state']==='checkout' || $plan['setup_checkout_id'] || $plan['state']==='processing')) {
                throw new ClubError('Finish your current card setup first.',409);
            }
            $customer=$this->customer($user['id'],$provider['id']) ?? $plan['customer_id'] ?? null;
            if (!$customer) {
                $created=$client->customers->create(['email'=>$user['email'],'metadata'=>['user_id'=>$user['id'],'waterfront_program'=>'saved_card']]);
                if ($created->livemode!==($provider['environment']==='production') || !str_starts_with($created->id,'cus_')) {
                    throw new ClubError('Invalid payment customer.',409);
                }
                $customer=$created->id;
            }
            $row=['id'=>Club::issueId(),'user_id'=>$user['id'],'provider_customer_id'=>$customer];
            $url=storefrontUrl().'/'.MembershipBilling::paymentUrl().'?section=cards';
            $session=$client->checkout->sessions->create([
                'mode'=>'setup','customer'=>$customer,'currency'=>'usd','payment_method_types'=>['card'],
                'metadata'=>self::metadata($row),'setup_intent_data'=>['metadata'=>self::metadata($row)],
                'success_url'=>$url.'&saved='.$row['id'],'cancel_url'=>$url,
            ]);
            self::validate($session,$row,$provider);
            if ($session->mode!=='setup' || $session->status!=='open'
                || !str_starts_with((string)$session->url,'https://checkout.stripe.com/') || preg_match('/[\r\n]/',$session->url)) {
                throw new ClubError('The card setup page is unavailable.',409);
            }
            $this->q("INSERT INTO club_client_saved_payment_methods
                (id,user_id,provider_id,provider_customer_id,setup_checkout_id,authorized_at,phone_authorized_at,state,created_at)
                VALUES (?,?,?,?,?,?,?,'pending',?)",[$row['id'],$user['id'],$provider['id'],$customer,$session->id,
                $authorize?time():null,$byPhone?time():null,time()]);
            return $session->url;
        });
    }

    /** The browser return and signed webhook both re-fetch the same setup. */
    public function sync(string $id,array $provider,?string $sessionId=null,?string $owner=null): void
    {
        $row=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE id=? AND provider_id=? AND state='pending'",
            [$id,$provider['id']])->fetch();
        if (!$row || ($owner!==null && $row['user_id']!==$owner) || ($sessionId!==null && $row['setup_checkout_id']!==$sessionId)) return;
        $this->transaction($row['user_id'],function() use ($row,$provider) {
            $current=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE id=? AND state='pending'",[$row['id']])->fetch();
            if (!$current) return;
            $client=$this->client($provider);
            $session=$client->checkout->sessions->retrieve($row['setup_checkout_id']);
            self::validate($session,$row,$provider);
            if ($session->id!==$row['setup_checkout_id'] || $session->mode!=='setup') throw new ClubError('Invalid card setup.',409);
            if ($session->status==='expired') {
                $this->q("UPDATE club_client_saved_payment_methods SET state='expired' WHERE id=?",[$row['id']]);
                return;
            }
            if ($session->status!=='complete') return;
            $intent=$client->setupIntents->retrieve($session->setup_intent,['expand'=>['payment_method']]);
            self::validate($intent,$row,$provider);
            if ($intent->status!=='succeeded' || $intent->usage!=='off_session' || $intent->id!==$session->setup_intent) {
                throw new ClubError('The saved card could not be confirmed.',409);
            }
            $this->save($row['user_id'],$provider,$row['provider_customer_id'],$intent->payment_method,
                $row['authorized_at']!==null,false,$row['id'],$row['phone_authorized_at']!==null);
            $plan=$this->club->subscriptions()->running($row['user_id']);
            if ($plan && $plan['state']==='past_due' && $row['authorized_at']) $this->club->subscriptions()->refreshCard($plan,$provider);
        });
    }

    public function save(string $userId,array $provider,string $customer,object $method,bool $authorized,bool $makeDefault,?string $setupId=null,bool $byPhone=false): void
    {
        if ($method->customer!==$customer || $method->livemode!==($provider['environment']==='production')
            || $method->type!=='card' || !str_starts_with($method->id,'pm_')
            || !preg_match('/^\d{4}$/D',$method->card->last4 ?? '')) throw new ClubError('Invalid payment method.',409);
        $existing=$this->q('SELECT * FROM club_client_saved_payment_methods WHERE provider_id=? AND provider_payment_method_id=?',
            [$provider['id'],$method->id])->fetch();
        if ($existing && ($existing['user_id']!==$userId || $existing['provider_customer_id']!==$customer)) {
            throw new ClubError('The card belongs to another payment account.',409);
        }
        $id=$existing['id'] ?? $setupId ?? Club::issueId();
        $cards=$this->list($userId,$provider['id']);
        $default=$makeDefault || !$cards || !empty($existing['is_default']);
        if ($default) $this->q('UPDATE club_client_saved_payment_methods SET is_default=0 WHERE user_id=? AND provider_id=?',[$userId,$provider['id']]);
        if (!$existing && !$setupId) {
            $this->q("INSERT INTO club_client_saved_payment_methods
                (id,user_id,provider_id,provider_customer_id,state,created_at) VALUES (?,?,?,?,'pending',?)",
                [$id,$userId,$provider['id'],$customer,time()]);
        }
        if ($existing && $setupId) $this->q("UPDATE club_client_saved_payment_methods SET state='duplicate' WHERE id=?",[$setupId]);
        $this->q("UPDATE club_client_saved_payment_methods SET state='active',provider_payment_method_id=?,brand=?,last4=?,
            exp_month=?,exp_year=?,is_default=?,authorized_at=?,phone_authorized_at=?,revoked_at=NULL WHERE id=?",[$method->id,$method->card->brand,
            $method->card->last4,$method->card->exp_month,$method->card->exp_year,$default?1:0,
            $authorized?time():((!empty($existing['revoked_at']))?null:($existing['authorized_at'] ?? null)),
            $byPhone?time():($existing['phone_authorized_at'] ?? null),$id]);
        $this->club->audit($userId,$authorized?'card_renewal_authorized':'card_saved',$id);
        if ($byPhone) $this->club->audit($userId,'card_phone_authorized',$id);
    }

    public function change(array $user,string $id,string $action): void
    {
        $this->transaction($user['id'],function() use ($user,$id,$action) {
            $provider=$this->provider($user);
            $card=$this->forPayment($user['id'],$provider['id'],$id);
            $plan=$this->club->subscriptions()->running($user['id']);
            if ($plan && ($plan['state']==='processing' || $plan['setup_checkout_id'])) {
                throw new ClubError('Wait for the current payment or card setup to finish.',409);
            }
            if ($action==='default') {
                $this->q('UPDATE club_client_saved_payment_methods SET is_default=CASE WHEN id=? THEN 1 ELSE 0 END
                    WHERE user_id=? AND provider_id=?',[$id,$user['id'],$provider['id']]);
            } elseif ($action==='authorize') {
                $this->q('UPDATE club_client_saved_payment_methods SET authorized_at=?,revoked_at=NULL WHERE id=?',[time(),$id]);
            } elseif (in_array($action,['authorize-phone','revoke-phone'],true)) {
                $this->q('UPDATE club_client_saved_payment_methods SET phone_authorized_at=? WHERE id=?',
                    [$action==='authorize-phone'?time():null,$id]);
            } elseif (in_array($action,['revoke','remove'],true)) {
                $this->q("UPDATE club_client_saved_payment_methods SET revoked_at=?,state=?,is_default=? WHERE id=?",
                    [time(),$action==='remove'?'removed':'active',$action==='remove'?0:$card['is_default'],$id]);
                if ($action==='remove' && $card['is_default'] && ($next=$this->list($user['id'],$provider['id'])[0] ?? null)) {
                    $this->q('UPDATE club_client_saved_payment_methods SET is_default=1 WHERE id=?',[$next['id']]);
                }
                if ($action==='remove') $this->q('UPDATE club_client_saved_payment_methods SET phone_authorized_at=NULL WHERE id=?',[$id]);
            } else {
                throw new ClubError('Unknown card action.');
            }
            $this->club->audit($user['id'],'card_'.$action,$id);
            if ($plan && $plan['state']!=='checkout' && !str_ends_with($action,'-phone')
                && ($plan['state']!=='past_due' || in_array($action,['default','authorize'],true))) {
                $this->club->subscriptions()->refreshCard($plan,$provider);
            }
        });
    }

    public function forRenewal(string $userId,string $providerId): array
    {
        return array_values(array_filter($this->list($userId,$providerId),static fn(array $card):bool=>
            $card['authorized_at'] && !$card['revoked_at'] && sprintf('%04d%02d',$card['exp_year'],$card['exp_month'])>=gmdate('Ym')));
    }

    public function forPhone(string $userId,string $providerId): array
    {
        return array_values(array_filter($this->list($userId,$providerId),static fn(array $card):bool=>
            $card['phone_authorized_at'] && sprintf('%04d%02d',$card['exp_year'],$card['exp_month'])>=gmdate('Ym')));
    }
}
