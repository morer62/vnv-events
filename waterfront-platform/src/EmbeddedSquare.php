<?php declare(strict_types=1);

/**
 * Square Web Payments SDK card nonces only. All amounts, references and provider
 * settings come from the locked Waterfront offer, never from the browser.
 */
final class EmbeddedSquare
{
    private const API_VERSION = '2026-12-16';
    private const DECLINES = [
        'ADDRESS_VERIFICATION_FAILURE', 'CARD_EXPIRED', 'CARD_NOT_SUPPORTED', 'CARD_TOKEN_EXPIRED',
        'CVV_FAILURE', 'EXPIRATION_FAILURE', 'GENERIC_DECLINE', 'INSUFFICIENT_FUNDS',
        'INVALID_CARD', 'INVALID_CARD_DATA', 'INVALID_EXPIRATION', 'INVALID_POSTAL_CODE',
        'CARD_DECLINED_VERIFICATION_REQUIRED',
    ];
    private readonly bool $test;
    private readonly string $base;

    /** Optional transport is for offline contract tests, never supplied by a request. */
    public function __construct(private readonly array $provider, private readonly ?Closure $transport=null)
    {
        $this->test=($provider['environment'] ?? '')==='sandbox';
        $this->base=$this->test ? 'https://connect.squareupsandbox.com/v2' : 'https://connect.squareup.com/v2';
        $prefix=$this->test ? 'sandbox-sq0idb-' : 'sq0idp-';
        if (($provider['provider_type'] ?? '')!=='square' || !in_array($provider['environment'] ?? '', ['sandbox','production'],true)
            || ($provider['currency'] ?? '')!=='USD'
            || !preg_match('/\A'.preg_quote($prefix,'/').'[A-Za-z0-9_-]+\z/D',(string)($provider['public_key'] ?? ''))
            || !preg_match('/\A[A-Za-z0-9_-]{1,100}\z/D',(string)($provider['location_id'] ?? ''))
            || !preg_match('/\A[\x21-\x7e]{1,1024}\z/D',(string)($provider['secret_key'] ?? ''))) {
            throw new ClubError('Check the Square environment, application, location, currency and access token.',409);
        }
    }

    public static function verifyProvider(array $provider, ?Closure $transport=null): void
    {
        $client=new self($provider,$transport);
        $location=$client->request('/locations/'.rawurlencode($provider['location_id']))['location'] ?? null;
        if (!is_array($location) || ($location['id'] ?? '')!==$provider['location_id']
            || ($location['status'] ?? '')!=='ACTIVE' || ($location['currency'] ?? '')!=='USD'
            || !is_array($location['capabilities'] ?? null)
            || !in_array('CREDIT_CARD_PROCESSING',$location['capabilities'],true)) {
            throw new ClubError('Select an active US-dollar Square location enabled for card processing.',409);
        }
    }

    public function prepare(array $offer, bool $sandbox): array
    {
        if ($sandbox!==$this->test || (int)($this->provider['is_active'] ?? 0)!==1 || (int)($this->provider['is_verified'] ?? 0)!==1
            || !preg_match('/\A[a-f0-9]{32}\z/D',(string)($this->provider['id'] ?? ''))
            || !preg_match('/\A[a-f0-9]{32}\z/D',(string)($offer['id'] ?? ''))
            || !preg_match('/\A[a-f0-9]{32}\z/D',(string)($offer['user_id'] ?? ''))
            || !preg_match('/\A[1-9][0-9]{1,7}\z/D',(string)($offer['amount_cents'] ?? ''))
            || (int)$offer['amount_cents']<50) {
            throw new ClubError('The Square payment does not match this membership or environment.',409);
        }
        // Keep the same key across network retries. A new attempt is allowed
        // only after a definitive decline, never after a timeout or unknown state.
        $key=json_encode([$this->provider['id'],$this->provider['location_id'],$this->provider['environment'],
            $offer['id'],$offer['user_id'],(int)$offer['amount_cents']],JSON_THROW_ON_ERROR);
        // The ledger persists the complete reference, not the attempt seed.
        $attempt=substr(hash('sha256',(string)($offer['checkout_attempt'] ?? '1')),0,12);
        return ['reference'=>'sq_'.substr(hash('sha256',$key),0,24).$attempt,'client_secret'=>null,'status'=>'ready'];
    }

    private function checkReference(array $offer, bool $sandbox, string $reference): void
    {
        $expected=$this->prepare($offer,$sandbox)['reference'];
        if (!preg_match('/\Asq_[a-f0-9]{36}\z/D',$reference)
            || !hash_equals(substr($expected,0,27),substr($reference,0,27))
            || (isset($offer['checkout_attempt']) && !hash_equals($expected,$reference))) {
            throw new ClubError('The Square payment reference does not match this membership.',409);
        }
    }

    public function charge(array $offer, bool $sandbox, string $reference, string $token): array
    {
        $this->checkReference($offer,$sandbox,$reference);
        // Never accept CASH, EXTERNAL, card-on-file IDs or raw card numbers.
        if (!preg_match('/\Acnon:[A-Za-z0-9._=-]{8,1019}\z/D',$token)) {
            throw new ClubError('Enter your card again using the secure Square form.',422);
        }
        $result=$this->request('/payments',[
            'source_id'=>$token,
            'idempotency_key'=>$reference,
            'reference_id'=>$reference,
            'amount_money'=>['amount'=>(int)$offer['amount_cents'],'currency'=>'USD'],
            'location_id'=>$this->provider['location_id'],
            'autocomplete'=>true,
        ]);
        return $this->verified($offer,$reference,$result['payment'] ?? null);
    }

    /**
     * Reconcile an interrupted attempt without resubmitting a single-use nonce.
     * A missing result is not proof of failure (Square listing can lag). Never
     * issue another charge or rotate the reference on a pending result.
     */
    public function retrieve(array $offer, bool $sandbox, string $reference): array
    {
        $this->checkReference($offer,$sandbox,$reference);
        $now=time();
        $start=(int)($offer['attempted_at'] ?? $offer['created_at'] ?? ($now-86400));
        $params=['location_id'=>$this->provider['location_id'],'total'=>(int)$offer['amount_cents'],
            'begin_time'=>gmdate('Y-m-d\TH:i:s\Z',max(0,min($now,$start)-300)),
            'end_time'=>gmdate('Y-m-d\TH:i:s\Z',$now),'limit'=>100];
        for ($page=0;$page<5;$page++) {
            $rows=$this->request('/payments?'.http_build_query($params,'','&',PHP_QUERY_RFC3986));
            foreach ($rows['payments'] ?? [] as $payment) {
                if (($payment['reference_id'] ?? '')!==$reference) continue;
                $id=$payment['id'] ?? '';
                if (!is_string($id) || !preg_match('/\A[A-Za-z0-9_-]{1,150}\z/D',$id)) throw self::pendingError();
                $fresh=$this->request('/payments/'.rawurlencode($id))['payment'] ?? null;
                if (($fresh['id'] ?? '')!==$id) throw self::pendingError();
                return $this->verified($offer,$reference,$fresh);
            }
            if (empty($rows['cursor']) || !is_string($rows['cursor'])) break;
            $params['cursor']=$rows['cursor'];
        }
        return ['reference'=>$reference,'status'=>'pending'];
    }

    private function verified(array $offer,string $reference,mixed $payment): array
    {
        $amount=(int)$offer['amount_cents'];
        if (!is_array($payment) || !is_string($payment['id'] ?? null)
            || !preg_match('/\A[A-Za-z0-9_-]{1,150}\z/D',$payment['id'])
            || ($payment['location_id'] ?? '')!==$this->provider['location_id']
            || ($payment['reference_id'] ?? '')!==$reference || ($payment['source_type'] ?? '')!=='CARD'
            || ($payment['amount_money']['amount'] ?? null)!==$amount || ($payment['amount_money']['currency'] ?? '')!=='USD'
            || ($payment['total_money']['amount'] ?? null)!==$amount || ($payment['total_money']['currency'] ?? '')!=='USD'
            || ($payment['refunded_money']['amount'] ?? 0)!==0 || !empty($payment['refund_ids'])
            || (isset($payment['application_details']['application_id'])
                && $payment['application_details']['application_id']!==$this->provider['public_key'])) {
            throw new ClubError('Square payment details require review. Do not try another payment.',409);
        }
        $status=$payment['status'] ?? '';
        if (in_array($status,['FAILED','CANCELED'],true)) {
            throw new ClubError('Square did not complete the payment. Please use another card.',422);
        }
        if ($status==='COMPLETED' && ($payment['card_details']['status'] ?? '')==='CAPTURED') {
            return ['reference'=>$reference,'payment'=>$payment['id'],'status'=>'confirmed'];
        }
        return ['reference'=>$reference,'status'=>'pending'];
    }

    private static function pendingError(): ClubError
    {
        return new ClubError('Square could not confirm the result. Check your payment status before trying again.',503);
    }

    private function request(string $path, ?array $body=null): array
    {
        $url=$this->base.$path;
        if ($this->transport) {
            [$status,$data]=($this->transport)($url,$body);
        } else {
            $curl=curl_init($url);
            if ($curl===false) throw self::pendingError();
            try {
                curl_setopt_array($curl,[
                    CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,
                    CURLOPT_TIMEOUT=>12,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                    CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->provider['secret_key'],
                        'Square-Version: '.self::API_VERSION,'Accept: application/json','Content-Type: application/json'],
                ]);
                if ($body!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR));
                $raw=curl_exec($curl);
                $status=curl_getinfo($curl,CURLINFO_HTTP_CODE);
            } finally { curl_close($curl); }
            $data=is_string($raw) ? json_decode($raw,true) : null;
        }
        if (!is_array($data)) throw self::pendingError();
        if ($body!==null && $status===400 && is_array($data['errors'] ?? null) && count($data['errors'])===1
            && in_array($data['errors'][0]['code'] ?? '',self::DECLINES,true)) {
            throw new ClubError('Square declined this card. Check the details or use another card.',422);
        }
        // Never surface provider error details, token values, or credentials.
        if ($status<200 || $status>=300 || !empty($data['errors'])) throw self::pendingError();
        return $data;
    }
}
