<?php
declare(strict_types=1);

/** Signed Stripe sandbox notification intake. No raw payload or customer fields are persisted. */
final class TicketWebhookInbox
{
    private const CHECKOUT = ['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.expired'];
    private const REFUND = ['refund.created','refund.updated','refund.failed'];
    private const MAX_ATTEMPTS = 8;
    private const LEASE_SECONDS = 600;

    public function __construct(private readonly PDO $db, private readonly string $account)
    {
        self::requireAccount($account);
    }

    private static function requireAccount(string $account): void
    {
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account)) {
            throw new InvalidArgumentException('A pinned Stripe sandbox account is required.');
        }
    }

    /** Verify and project only the coordinates needed for a later provider API lookup. */
    public static function notice(string $raw, string $signature, string $secret, string $account): ?array
    {
        self::requireAccount($account);
        if (!preg_match('/\Awhsec_[A-Za-z0-9]+\z/D',$secret)) throw new InvalidArgumentException('A dedicated signing secret is required.');
        try {
            $event=Stripe\Webhook::constructEvent($raw,$signature,$secret);
        } catch (Stripe\Exception\SignatureVerificationException | UnexpectedValueException) {
            throw new ClubError('Invalid webhook signature or body.',400);
        }
        if (($event->object ?? '')!=='event') throw new ClubError('Unexpected Stripe object.',400);
        if (($event->livemode ?? null)!==false || ($event->account ?? 'platform')!==$account) return null;
        $kind=$event->type ?? '';
        $object=$event->data->object ?? null;
        if (in_array($kind,self::CHECKOUT,true)) {
            if (($object->metadata->waterfront_program ?? '')!=='event_ticket') return null;
            $hold=(string)($object->metadata->hold_id ?? '');
            $ref=(string)($object->id ?? '');
            if (($object->object ?? '')!=='checkout.session' || !preg_match('/\A[a-f0-9]{32}\z/D',$hold)
                || !preg_match('/\Acs_test_[A-Za-z0-9_]{8,180}\z/D',$ref)) throw new ClubError('Malformed ticket event.',400);
        } elseif (in_array($kind,self::REFUND,true)) {
            $hold=null;
            $ref=$object->payment_intent ?? null;
            if ($ref === null) return null;
            if (($object->object ?? '')!=='refund' || !is_string($ref)
                || !preg_match('/\Api_[A-Za-z0-9_]{8,180}\z/D',$ref)) throw new ClubError('Malformed refund event.',400);
        } else {
            return null;
        }
        $id=(string)($event->id ?? '');
        if (!preg_match('/\Aevt_[A-Za-z0-9_]{8,180}\z/D',$id)) throw new ClubError('Malformed event ID.',400);
        return ['id'=>$id,'account'=>$account,'type'=>$kind,'hold'=>$hold,'ref'=>$ref];
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function enqueue(array $notice): void
    {
        if ($notice['account']!==$this->account) throw new ClubError('Wrong webhook account.',400);
        $now=time();
        $eventKey=hash('sha256',$notice['id']);
        $upsert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE event_key=VALUES(event_key)' : 'ON CONFLICT(event_key) DO NOTHING';
        $this->query("INSERT INTO club_event_ticket_notifications
            (event_key,event_id,account_key,provider_account,event_type,hold_id,reference_id,received_at,next_at) VALUES (?,?,?,?,?,?,?,?,?) ".$upsert,
            [$eventKey,$notice['id'],hash('sha256',$this->account),$this->account,$notice['type'],$notice['hold'],$notice['ref'],$now,$now]);
        $stored=$this->query('SELECT event_id,provider_account,event_type,hold_id,reference_id FROM club_event_ticket_notifications WHERE event_key=?',
            [$eventKey])->fetch(PDO::FETCH_NUM);
        if ($stored!==[$notice['id'],$this->account,$notice['type'],$notice['hold'],$notice['ref']]) throw new ClubError('Event reference conflict.',400);
    }

    /** Cron runs in bounded batches; lease-and-CAS permits a later retry after a process crash. */
    public function process(SandboxTicketCheckout $checkout, int $limit=10): array
    {
        $limit=min(25,max($limit,1));
        $now=time();
        $accountKey=hash('sha256',$this->account);
        $counts=['done'=>0,'ignored'=>0,'retry'=>0,'review'=>0];
        $candidates=$this->query("SELECT event_key FROM club_event_ticket_notifications WHERE account_key=?
            AND status='queued' AND next_at<=? AND (lease_until IS NULL OR lease_until<=?)
            ORDER BY next_at,received_at,event_key LIMIT ".$limit,[$accountKey,$now,$now])->fetchAll(PDO::FETCH_COLUMN);
        foreach($candidates as $id) {
            $lease=Club::issueId();
            $now=time();
            $claimed=$this->query("UPDATE club_event_ticket_notifications SET lease_token=?,lease_until=? WHERE event_key=?
                AND account_key=? AND status='queued' AND next_at<=? AND (lease_until IS NULL OR lease_until<=?)",
                [$lease,$now+self::LEASE_SECONDS,$id,$accountKey,$now,$now])->rowCount();
            if (!$claimed) continue;
            $row=$this->query('SELECT * FROM club_event_ticket_notifications WHERE event_key=? AND lease_token=?',[$id,$lease])->fetch();
            if (!$row) continue;
            $outcome='done';
            $next=$now;
            $attempts=(int)$row['attempts']+1;
            try {
                $result=$row['hold_id']===null
                    ? $checkout->reconcileRefund($row['reference_id'],$this->account)
                    : $checkout->reconcile($row['hold_id'],$row['reference_id'],$this->account);
                if ($result === null) {
                    $outcome='ignored';
                } elseif ((int)$result['refunded_cents']>0 && (int)$result['refunded_cents']<(int)$result['amount_cents']) {
                    $outcome='review';
                } elseif ($result['state']==='checkout_pending') {
                    // A notification raced with provider state visibility.
                    throw new ClubError('Checkout is not terminal yet.',409);
                }
            } catch (Throwable $failure) {
                // Never log provider response bodies or exception messages here.
                $outcome=$attempts>=self::MAX_ATTEMPTS?'review':'retry';
                $next=time()+min(900, 15 * (2 ** ($attempts-1)));
            }
            $updated=$this->query('UPDATE club_event_ticket_notifications SET status=?,attempts=?,next_at=?,
                lease_until=NULL,lease_token=NULL,finished_at=? WHERE event_key=? AND lease_token=?',
                [$outcome==='retry'?'queued':$outcome,$attempts,$next,$outcome==='retry'?null:time(),$id,$lease])->rowCount();
            if ($updated) $counts[$outcome]++;
        }
        return $counts;
    }

    public function reviewQueue(): array
    {
        return $this->query("SELECT event_id,event_type,attempts,finished_at FROM club_event_ticket_notifications
            WHERE account_key=? AND status='review' ORDER BY finished_at DESC LIMIT 25",[hash('sha256',$this->account)])->fetchAll();
    }

    public function retryReviewed(string $id): bool
    {
        if (!preg_match('/\Aevt_[A-Za-z0-9_]{8,180}\z/D',$id)) return false;
        return $this->query("UPDATE club_event_ticket_notifications SET status='queued',next_at=?,attempts=0,finished_at=NULL
            WHERE event_key=? AND account_key=? AND status='review'",[time(),hash('sha256',$id),hash('sha256',$this->account)])->rowCount()===1;
    }
}
