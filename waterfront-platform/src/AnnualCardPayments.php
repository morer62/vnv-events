<?php declare(strict_types=1);

/** The annual offer is the source of truth. Never accept an amount, provider or payment result from the browser. */
final class AnnualCardPayments
{
    public function __construct(private readonly PDO $db, private readonly Club $club, private readonly ?Closure $adapterFactory=null) {}

    private function q(string $sql, array $args): PDOStatement
    {
        $s=$this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }

    public function prepare(array $user, string $id, string $interval='', string $methodId='',
        bool $save=false, bool $renew=false, bool $byPhone=false): array
    {
        if (($renew || $byPhone) && !$save && $methodId==='') {
            throw new ClubError('Choose to save your card before authorizing future payments.');
        }
        return $this->process($id,$user,false,'','',interval:$interval,methodId:$methodId,
            preferences:['save'=>$save || $renew || $byPhone,'renew'=>$renew,'phone'=>$byPhone]);
    }

    public function confirm(array $user, string $id, string $reference, string $token): array
    {
        return $this->process($id,$user,true,$reference,$token);
    }

    /** Prepare the same checkout used by the member before confirming the saved card. */
    public function chargeByPhone(array $admin,string $id,string $memberId,string $methodId,string $interval,
        string $environment,string $amount,bool $consent): array
    {
        $this->club->staffOnly($admin,true);
        if (!$consent || $methodId==='' || $memberId==='' || !in_array($interval,['month','year'],true)) {
            throw new ClubError('Confirm the caller, the card and the amount before charging.');
        }
        $this->club->rate('phone-payment',$admin['id'],12,300);
        $phone=['admin'=>$admin['id'],'member'=>$memberId,'environment'=>$environment,'amount'=>$amount];
        $prepared=$this->process($id,null,false,'','',interval:$interval,methodId:$methodId,phone:$phone);
        if ($prepared['status']!=='ready') return ['status'=>$prepared['status']];
        // Recheck the authorization under lock before charging. The intent survives a lost reply.
        return $this->process($id,null,true,$prepared['reference'],'',interval:$interval,methodId:$methodId,phone:$phone);
    }

    public function verify(array $admin, string $id): array
    {
        $this->club->staffOnly($admin,true);
        return $this->process($id,null,true,'','',false);
    }

    public function webhook(array $provider, string $id, string $intent, bool $sandbox): void
    {
        $this->process($id,null,true,$intent,'',$sandbox,$provider);
    }

    private function process(string $id, ?array $user, bool $confirm, string $reference, string $token,
        ?bool $reconcile=null, ?array $signedProvider=null, string $interval='', string $methodId='', ?array $phone=null,
        ?array $preferences=null): array
    {
        if (PlayReview::enabled() || !preg_match('/\A[a-f0-9]{32}\z/D',$id)) throw new ClubError('Payment is unavailable.',403);
        if ($user!==null) {
            if ($user['role']!=='member' || empty($user['verified_at'])) throw new ClubError('Sign in to pay.',403);
            $this->club->rate($confirm?'annual-card-confirm':'annual-checkout',$user['id'],8,300);
        }
        $this->db->beginTransaction();
        try {
            $owner=$phone['member'] ?? $user['id'] ?? $this->q('SELECT user_id FROM club_membership_offers WHERE id=?',[$id])->fetchColumn();
            if ($owner) $this->q('UPDATE club_users SET status=status WHERE id=?',[$owner]);
            $this->q('UPDATE club_membership_offers SET state=state WHERE id=?',[$id]);
            $offer=$this->q("SELECT o.*,u.email AS member_email,u.status AS member_status,u.verified_at,r.state AS request_state,
                r.kind,p.program,p.interval_unit,p.monthly_cents,COALESCE(g.county,'') AS county FROM club_membership_offers o
                JOIN club_users u ON u.id=o.user_id AND u.role='member'
                JOIN club_membership_requests r ON r.id=o.request_id AND r.user_id=u.id
                JOIN club_membership_offer_programs p ON p.offer_id=o.id
                LEFT JOIN club_member_regions g ON g.user_id=u.id WHERE o.id=?",[$id])->fetch();
            if (!$offer || $offer['state']!=='direct' || !$offer['verified_at'] || ($user && $offer['user_id']!==$user['id'])
                || ($phone && $offer['user_id']!==$phone['member'])) {
                throw new ClubError('This membership payment is unavailable.',403);
            }
            $sandbox=$reconcile;
            if ($sandbox===null) {
                $gate=$this->club->billing()->gate($offer['member_email']);
                if (!$gate['provider_ready']) throw new ClubError('Please contact Waterfront for help with your payment.',409);
                $sandbox=$gate['sandbox'];
            }
            if (!$sandbox && ($offer['concept']===MembershipBilling::SANDBOX_SPONSOR_CONCEPT
                || $offer['agreement_text']===MembershipBilling::TEST_RENEWAL)) throw new ClubError('Please review the current membership in Membership & Payments.',409);
            $provider=$signedProvider ?? $this->club->paymentProviders()->activeCredentials();
            if (!$provider || $provider['environment']!==($sandbox?'sandbox':'production')) throw new ClubError('Payment provider is not ready.',409);
            $stripe=$provider['provider_type']==='stripe';
            if (!$stripe && $provider['provider_type']!=='square') throw new ClubError('Unsupported provider.',409);
            if ($preferences && $preferences['save'] && !$stripe) {
                throw new ClubError('Choose a one-time payment with this provider.',409);
            }
            if ($phone && (!$stripe || $provider['environment']!==$phone['environment'])) {
                throw new ClubError('The payment provider changed. Review the membership again.',409);
            }
            if ($methodId!=='') {
                if (!$stripe || (!$user && !$phone)) throw new ClubError('The saved card is unavailable.',409);
                $method=$this->club->paymentMethods()->forPayment($offer['user_id'],$provider['id'],$methodId);
                if ($phone && (!$method['phone_authorized_at'] || sprintf('%04d%02d',$method['exp_year'],$method['exp_month'])<gmdate('Ym'))) {
                    throw new ClubError('This card is not authorized for phone payments.',403);
                }
                $offer['customer']=$method['provider_customer_id'];
            }
            $account='embedded:'.$provider['id'];
            $checkouts=$sandbox?'club_membership_sandbox_checkouts':'club_membership_checkouts';
            $payments=$sandbox?'club_membership_sandbox_payments':'club_membership_verified_payments';
            $prior=$this->q("SELECT * FROM $checkouts WHERE offer_id=?",[$id])->fetch();
            $paid=$this->q("SELECT * FROM $payments WHERE offer_id=?",[$id])->fetch();
            $selected=$sandbox ? ($prior['interval_unit'] ?? 'year') : $offer['interval_unit'];
            if ($paid && ($user || $phone)) {
                $this->db->commit();
                return ['status'=>'confirmed'];
            }
            if ($reconcile===null) {
                $testRenewal=$sandbox && $offer['kind']==='renewal' && $offer['agreement_text']===MembershipBilling::TEST_RENEWAL;
                if ($offer['request_state']!=='offer_pending' || (!$testRenewal && $offer['member_status']!==($offer['kind']==='initial'?'pending':'active'))
                    || ($testRenewal && !in_array($offer['member_status'],['pending','active'],true))
                    || ($offer['kind']==='renewal' && $this->club->subscriptions()->running($offer['user_id']))
                    || $this->q('SELECT 1 FROM club_membership_terms WHERE offer_id=?',[$id])->fetchColumn()
                    || $this->q('SELECT 1 FROM club_membership_verified_payments WHERE offer_id=?',[$id])->fetchColumn()
                    || ($sandbox && $this->q('SELECT 1 FROM club_membership_sandbox_payments WHERE offer_id=?',[$id])->fetchColumn())) {
                    throw new ClubError('This membership is no longer payable.',409);
                }
                if ($offer['program']==='sponsor' && $this->q('SELECT state FROM club_sponsor_profiles WHERE user_id=?',[$offer['user_id']])->fetchColumn()!=='approved') {
                    throw new ClubError('The sponsor profile needs approval.',409);
                }
                $this->club->guardAnnualCapacity($offer['county'],$offer['user_id']);
                if (!$confirm && $interval!=='' && $interval!==$selected) {
                    if ($interval!=='month' || !$offer['monthly_cents'] || $prior
                        || $this->q('SELECT 1 FROM club_membership_checkouts WHERE offer_id=?',[$id])->fetchColumn()) {
                        throw new ClubError('The payment plan is already set. Refresh your membership page.',409);
                    }
                    $selected='month';
                }
            }
            if ($selected==='month') {
                $offer['amount_cents']=(int)$offer['monthly_cents'];
                $offer['concept']=$offer['program']==='sponsor'?'Waterfront monthly sponsor membership':'Waterfront monthly membership';
                if (!$sandbox && $offer['interval_unit']!=='month') {
                    $this->q('UPDATE club_membership_offers SET amount_cents=?,concept=? WHERE id=?',[$offer['amount_cents'],$offer['concept'],$id]);
                    $this->q("UPDATE club_membership_offer_programs SET interval_unit='month' WHERE offer_id=?",[$id]);
                }
            }
            if ($phone && ($interval!==$selected || $phone['amount']!==(string)$offer['amount_cents'])) {
                throw new ClubError('The approved amount changed. Review it with the caller.',409);
            }
            $adapter=$this->adapterFactory ? ($this->adapterFactory)($provider) : ($stripe?new EmbeddedStripe($provider):new EmbeddedSquare($provider));
            if ($preferences && $stripe) {
                $offer['save_card']=$preferences['save'];
                if ($offer['save_card'] && !isset($offer['customer'])) {
                    $offer['customer']=$this->club->paymentMethods()->customer($offer['user_id'],$provider['id'])
                        ?? $adapter->createCustomer($offer);
                }
            }
            if ($prior && $prior['provider_account']==='platform' && !$confirm && $stripe) {
                $adapter->expirePrior($prior['provider_session'],$offer,$sandbox);
                $offer['checkout_attempt']=hash('sha256',$prior['provider_session']);
                $prior=false;
            }
            if ($prior && $prior['provider_account']!==$account) throw new ClubError('An earlier payment needs review.',409);
            if ($confirm && (!$prior || ($reference!=='' && !hash_equals($prior['provider_session'],$reference)))) {
                throw new ClubError('The payment reference is out of date. Refresh your profile.',409);
            }
            if (!$prior) {
                $result=$adapter->prepare($offer,$sandbox);
                if (isset($offer['checkout_attempt'])) {
                    $this->q("UPDATE $checkouts SET provider_account=?,provider_session=?,checkout_url='',created_at=? WHERE offer_id=?",
                        [$account,$result['reference'],time(),$id]);
                } else {
                    $this->q("INSERT INTO $checkouts (offer_id,provider_account,provider_session,checkout_url,created_at)
                        VALUES (?,?,?,?,?)",[$id,$account,$result['reference'],'',time()]);
                    if ($sandbox && $selected==='month') {
                        $this->q("UPDATE club_membership_sandbox_checkouts SET interval_unit='month' WHERE offer_id=?",[$id]);
                    }
                }
                $this->club->audit($user['id'] ?? $phone['admin'],'annual_card_prepared',$id);
            } elseif ($stripe || $prior['checkout_url']==='pending') {
                $offer['attempted_at']=(int)$prior['created_at'];
                $result=$adapter->retrieve($offer,$sandbox,$prior['provider_session']);
            } elseif (!$confirm) {
                $result=['status'=>'ready','reference'=>$prior['provider_session'],'client_secret'=>null];
            } else {
                if (!$user || $reference==='' || $token==='' || strlen($token)>512) throw new ClubError('A new card token is required.',422);
                // Persist the in-flight state before calling Square. A lost reply can only be reconciled, never charged again.
                $this->q("UPDATE $checkouts SET checkout_url='pending' WHERE offer_id=?",[$id]);
                $this->db->commit();
                $offer['attempted_at']=(int)$prior['created_at'];
                try {
                    $result=$adapter->charge($offer,$sandbox,$reference,$token);
                } catch (ClubError $e) {
                    if ($e->status===422) {
                        $offer['checkout_attempt']=Club::issueId();
                        $next=$adapter->prepare($offer,$sandbox);
                        $this->q("UPDATE $checkouts SET provider_session=?,checkout_url='',created_at=?
                            WHERE offer_id=? AND provider_session=? AND checkout_url='pending'",[$next['reference'],time(),$id,$reference]);
                    }
                    throw $e;
                }
                $this->db->beginTransaction();
                $this->q('UPDATE club_membership_offers SET state=state WHERE id=?',[$id]);
                $paid=$this->q("SELECT * FROM $payments WHERE offer_id=?",[$id])->fetch();
            }
            if ($phone && !$confirm && $result['status']==='ready') {
                $this->club->audit($phone['admin'],'membership_phone_charge_requested',$id);
                $this->club->audit($phone['admin'],'membership_phone_card_selected',$methodId);
            }
            if ($phone && $confirm && $result['status']==='ready') {
                $result=$adapter->chargeSaved($offer,$sandbox,$reference,$method['provider_payment_method_id']);
            }
            if ($prior && $result['reference']!==$prior['provider_session']) throw new ClubError('Payment reference conflict.',409);
            if ($preferences && $stripe && $result['status']==='ready' && empty($result['action_required'])) {
                $this->club->paymentMethods()->recordPaymentConsent($offer,$provider,$result['reference'],$preferences);
            }
            if ($result['status']==='confirmed') {
                if ($paid && ($paid['provider_payment']!==$result['payment'] || $paid['provider_session']!==$result['reference']
                    || (int)$paid['amount_cents']!==(int)$offer['amount_cents'])) throw new ClubError('Payment reference conflict.',409);
                if (!$paid) {
                    $this->q("INSERT INTO $payments (offer_id,provider_session,provider_payment,amount_cents,currency,verified_at)
                        VALUES (?,?,?,?,?,?)",[$id,$result['reference'],$result['payment'],$offer['amount_cents'],'USD',time()]);
                    $this->club->audit(null,$sandbox?'membership_sandbox_payment_verified':'membership_payment_verified',$id);
                    if ($phone) $this->club->audit($phone['admin'],'membership_phone_payment_verified',$id);
                    if (!$sandbox && ($offer['kind']==='initial' || $offer['agreement_text']===MembershipBilling::MANUAL_RENEWAL)) {
                        $this->club->manualMemberships()->activatePaidOffer($id);
                    }
                    if ($stripe && isset($result['card'])) {
                        $this->club->paymentMethods()->saveFromPayment($offer,$provider,$result['reference'],$result['card'],$selected);
                    }
                }
            } elseif ($reconcile!==null) {
                throw new ClubError('The payment has not been confirmed.',409);
            }
            $this->db->commit();
            if ($confirm || $result['status']==='confirmed') return ['status'=>$result['status']==='confirmed'?'confirmed':'pending'];
            if ($user && isset($method) && $result['status']==='ready') $result['payment_method']=$method['provider_payment_method_id'];
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof ClubError) throw $error;
            error_log('Waterfront annual card payment: '.get_class($error));
            throw new ClubError('Unable to verify the payment. Check your status before trying again.',503);
        }
    }
}
