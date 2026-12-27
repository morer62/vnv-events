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

    public static function createSetup(object $client,array $provider,string $customer,array $metadata): object
    {
        $intent=$client->setupIntents->create([
            'customer'=>$customer,'usage'=>'off_session','payment_method_types'=>['card'],'metadata'=>$metadata,
        ]);
        if (!str_starts_with($intent->id,'seti_') || $intent->livemode!==($provider['environment']==='production')
            || $intent->customer!==$customer || $intent->usage!=='off_session') {
            throw new ClubError('Please review the card details and try again.',409);
        }
        return $intent;
    }

    public static function setupResponse(object $intent,string $id): array
    {
        if ($intent->status==='succeeded') return ['status'=>'confirmed'];
        if ($intent->status==='processing') return ['status'=>'pending'];
        if (!in_array($intent->status,['requires_payment_method','requires_confirmation','requires_action'],true)
            || !str_starts_with((string)$intent->client_secret,$intent->id.'_secret_')) {
            throw new ClubError('Please start a new card setup.',409);
        }
        return ['status'=>'ready','setup'=>$id,'client_secret'=>$intent->client_secret,
            'action_required'=>$intent->status==='requires_action'];
    }

    public function add(array $user,bool $authorize,bool $byPhone=false): array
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
            $pending=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE user_id=? AND provider_id=?
                AND state='pending' AND setup_checkout_id LIKE 'seti_%' ORDER BY created_at DESC LIMIT 1",
                [$user['id'],$provider['id']])->fetch();
            if ($pending) {
                $intent=$client->setupIntents->retrieve($pending['setup_checkout_id']);
                self::validate($intent,$pending,$provider);
                if ($intent->status!=='canceled' && (bool)$pending['authorized_at']===$authorize
                    && (bool)$pending['phone_authorized_at']===$byPhone) {
                    return self::setupResponse($intent,$pending['id'])+['setup'=>$pending['id']];
                }
                if (in_array($intent->status,['succeeded','processing'],true)) {
                    throw new ClubError('Refresh Payment Methods to review your previous card.',409);
                }
                if ($intent->status!=='canceled') $client->setupIntents->cancel($intent->id);
                $this->q("UPDATE club_client_saved_payment_methods SET state='expired' WHERE id=?",[$pending['id']]);
            }
            $row=['id'=>Club::issueId(),'user_id'=>$user['id'],'provider_customer_id'=>$customer];
            $intent=self::createSetup($client,$provider,$customer,self::metadata($row));
            self::validate($intent,$row,$provider);
            $this->q("INSERT INTO club_client_saved_payment_methods
                (id,user_id,provider_id,provider_customer_id,setup_checkout_id,authorized_at,phone_authorized_at,state,created_at)
                VALUES (?,?,?,?,?,?,?,'pending',?)",[$row['id'],$user['id'],$provider['id'],$customer,$intent->id,
                $authorize?time():null,$byPhone?time():null,time()]);
            return self::setupResponse($intent,$row['id']);
        });
    }

    public function confirm(array $user,string $id): array
    {
        $provider=$this->provider($user);
        $this->sync($id,$provider,owner:$user['id']);
        $state=$this->q('SELECT state FROM club_client_saved_payment_methods WHERE id=? AND user_id=? AND provider_id=?',
            [$id,$user['id'],$provider['id']])->fetchColumn();
        if (in_array($state,['active','duplicate'],true)) return ['status'=>'confirmed'];
        if ($state==='pending') return ['status'=>'pending'];
        throw new ClubError('Please start a new card setup.',409);
    }

    public function resumePending(array $user,array $provider): void
    {
        $pending=$this->q("SELECT id FROM club_client_saved_payment_methods WHERE user_id=? AND provider_id=?
            AND state='pending' AND setup_checkout_id LIKE 'seti_%' ORDER BY created_at DESC LIMIT 1",
            [$user['id'],$provider['id']])->fetchColumn();
        if ($pending) $this->sync($pending,$provider,owner:$user['id']);
    }

    /** Keep previous hosted references readable while new cards use embedded setup intents. */
    public function sync(string $id,array $provider,?string $sessionId=null,?string $owner=null): void
    {
        $row=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE id=? AND provider_id=? AND state='pending'",
            [$id,$provider['id']])->fetch();
        if (!$row || ($owner!==null && $row['user_id']!==$owner) || ($sessionId!==null && $row['setup_checkout_id']!==$sessionId)) return;
        $this->transaction($row['user_id'],function() use ($row,$provider) {
            $current=$this->q("SELECT * FROM club_client_saved_payment_methods WHERE id=? AND state='pending'",[$row['id']])->fetch();
            if (!$current) return;
            $client=$this->client($provider);
            $reference=$row['setup_checkout_id'];
            if (str_starts_with($reference,'cs_')) {
                $session=$client->checkout->sessions->retrieve($reference);
                self::validate($session,$row,$provider);
                if ($session->id!==$reference || $session->mode!=='setup') throw new ClubError('Invalid card setup.',409);
                if ($session->status==='expired') {
                    $this->q("UPDATE club_client_saved_payment_methods SET state='expired' WHERE id=?",[$row['id']]);
                    return;
                }
                if ($session->status!=='complete') return;
                $reference=$session->setup_intent;
            }
            $intent=$client->setupIntents->retrieve($reference,['expand'=>['payment_method']]);
            self::validate($intent,$row,$provider);
            if ($intent->id!==$reference || $intent->usage!=='off_session') throw new ClubError('The saved card could not be confirmed.',409);
            if ($intent->status==='canceled') {
                $this->q("UPDATE club_client_saved_payment_methods SET state='expired' WHERE id=?",[$row['id']]);
                return;
            }
            if ($intent->status!=='succeeded') return;
            if (!is_object($intent->payment_method)) throw new ClubError('The card could not be verified.',409);
            $this->save($row['user_id'],$provider,$row['provider_customer_id'],$intent->payment_method,
                $row['authorized_at']!==null,false,$row['id'],$row['phone_authorized_at']!==null);
            $plan=$this->club->subscriptions()->running($row['user_id']);
            if ($plan && $plan['state']==='past_due' && $row['authorized_at']) $this->club->subscriptions()->refreshCard($plan,$provider);
        });
    }

    /** Store consent under the payment reference before the browser can confirm the charge. */
    public function recordPaymentConsent(array $offer,array $provider,string $reference,array $preferences): void
    {
        $row=$this->q('SELECT * FROM club_client_saved_payment_methods WHERE setup_checkout_id=?',[$reference])->fetch();
        if (!$preferences['save'] && !$row) return;
        if ($row && ($row['user_id']!==$offer['user_id'] || $row['provider_id']!==$provider['id']
            || ($preferences['save'] && $row['provider_customer_id']!==$offer['customer'])
            || !in_array($row['state'],['pending','expired'],true))) {
            throw new ClubError('Review your payment method before continuing.',409);
        }
        $now=time();
        $renewal=$preferences['renew']?$now:null;
        $phone=$preferences['phone']?$now:null;
        if (!$row) {
            $this->q("INSERT INTO club_client_saved_payment_methods
                (id,user_id,provider_id,provider_customer_id,setup_checkout_id,authorized_at,phone_authorized_at,state,created_at)
                VALUES (?,?,?,?,?,?,?,'pending',?)",
                [Club::issueId(),$offer['user_id'],$provider['id'],$offer['customer'],$reference,$renewal,$phone,$now]);
        } else {
            $this->q('UPDATE club_client_saved_payment_methods SET state=?,authorized_at=?,phone_authorized_at=? WHERE id=?',
                [$preferences['save']?'pending':'expired',$renewal,$phone,$row['id']]);
        }
    }

    /** Called once under the payment lock, including when Stripe confirms by webhook. */
    public function saveFromPayment(array $offer,array $provider,string $reference,object $method,string $interval): void
    {
        $row=$this->q("SELECT * FROM club_client_saved_payment_methods
            WHERE setup_checkout_id=? AND user_id=? AND provider_id=? AND state='pending'",
            [$reference,$offer['user_id'],$provider['id']])->fetch();
        if (!$row) return;
        $renew=$row['authorized_at']!==null;
        $this->save($offer['user_id'],$provider,$row['provider_customer_id'],$method,$renew,$renew,
            $row['id'],$row['phone_authorized_at']!==null);
        if ($renew) {
            $this->club->subscriptions()->schedulePaidPlan($offer,$provider,$interval,$row['provider_customer_id'],$method->id);
        }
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
