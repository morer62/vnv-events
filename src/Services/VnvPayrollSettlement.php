<?php
declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use App\Repositories\Connection;
use App\Repositories\PayrollPaymentsRepository;
use DomainException;
use Throwable;

final class VnvPayrollSettlement
{
    private const OWNER = 2;
    private const STAFF = ' FROM users u JOIN user_institutions ui ON ui.user_id=u.id AND ui.is_active=1
        JOIN institution_profile ip ON ip.id=COALESCE(ui.secondary_institution_id,ui.institution_id)
        WHERE u.is_active=1 AND u.level=4 AND ip.id_owner=2 ';
    private const PAYROLL = " AND EXISTS (SELECT 1 FROM user_feature_permissions f
        WHERE f.id_user=u.id AND f.feature_slug='payroll') ";

    private Connection $db;
    public function __construct(?Connection $db = null)
    {
        $this->db = $db ?? new Connection();
    }

    private function query(string $sql, array $args = []): Connection
    {
        $this->db->query($sql);
        foreach ($args as $key => $value) {
            $this->db->bind(is_int($key) ? $key+1 : ':'.$key, $value);
        }
        return $this->db;
    }

    public function approvers(): array
    {
        return $this->query('SELECT DISTINCT u.id,u.name,u.email,
            EXISTS (SELECT 1 FROM vnv_payroll_approvers a WHERE a.owner_id=2 AND a.user_id=u.id AND a.enabled=1) granted'
            .self::STAFF.self::PAYROLL.' ORDER BY u.name,u.id')->fetchAll();
    }

    private function admin(User $user): bool
    {
        return $user->getLevel() === 1 && (int)$user->getId() === self::OWNER && $user->getOwner() === self::OWNER &&
            (new PayrollTipService($this->db))->ownerFor((int)$user->getId(), 1) === self::OWNER;
    }

    public function grant(User $user, int $target, bool $enable): void
    {
        if (!$this->admin($user) || $target <= 0 || $target === (int)$user->getId() ||
            ($enable && !$this->query('SELECT u.id'.self::STAFF.self::PAYROLL.' AND u.id=:id', ['id'=>$target])->fetchOne())) {
            throw new DomainException('Only a VNV payroll manager can be delegated payment authority.');
        }
        $this->query('INSERT INTO vnv_payroll_approvers (owner_id,user_id,granted_by,enabled)
            VALUES (2,:user,:actor,:enabled) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),
            updated_at=CURRENT_TIMESTAMP,granted_by=VALUES(granted_by)',
            ['user'=>$target,'actor'=>$user->getId(),'enabled'=>(int)$enable])->execute();
    }

    public function canApprove(User $user, int $target): bool
    {
        if ($target <= 0 || $target === (int)$user->getId()) return false;
        return $this->hasApprovalAuthority($user);
    }

    private function hasApprovalAuthority(User $user): bool
    {
        if ($this->admin($user)) return true;
        $institution = (int)($_SESSION['current_institution_id'] ?? 0);
        return $institution > 0 && $user->getLevel() === 4
            && (bool)$this->query('SELECT u.id'.self::STAFF.self::PAYROLL.' AND ip.id=:institution AND u.id=:actor
                AND EXISTS (SELECT 1 FROM vnv_payroll_approvers a WHERE a.owner_id=2 AND a.user_id=u.id AND a.enabled=1)',
                ['actor'=>$user->getId(),'institution'=>$institution])->fetchOne();
    }

    /** Pending hours do not depend on the contracts or roles screens. */
    public function pendingRoster(int $institution): array
    {
        return $this->query('SELECT u.id,u.email,CASE WHEN COUNT(*)=1 THEN MAX(ui.hourly_rate) END AS institution_hourly_rate'
            .self::STAFF.' AND ip.id=:institution GROUP BY u.id,u.email ORDER BY u.email',
            ['institution'=>$institution])->fetchAll();
    }

    public function pendingRate(int $employee, int $institution): ?float
    {
        $rows = $this->query('SELECT ui.hourly_rate'.self::STAFF.' AND ip.id=:institution AND u.id=:id',
            ['institution'=>$institution,'id'=>$employee])->fetchAll();
        return count($rows) === 1 && is_numeric($rows[0]->hourly_rate) && $rows[0]->hourly_rate > 0
            ? (float)$rows[0]->hourly_rate : null;
    }

    /** A failure to read authorization state must never grant an action or hide the hours. */
    public function pendingControls(User $user): array
    {
        try {
            $canManage = $this->hasApprovalAuthority($user);
            $approvers = $user->getLevel() === 1 && $canManage ? $this->approvers() : [];
            return ['approvers'=>$approvers, 'canManage'=>$canManage, 'approvalUnavailable'=>false];
        } catch (\PDOException $e) {
            error_log('VNV pending payroll approval lookup failed: '.$e->getCode());
            return ['approvers'=>[], 'canManage'=>false, 'approvalUnavailable'=>true];
        }
    }

    public function assertEmployee(int $userId): void
    {
        if (!$this->query('SELECT u.id'.self::STAFF.' AND u.id=:id',['id'=>$userId])->fetchOne()) {
            throw new DomainException('This employee is not active in VNV Events.');
        }
    }

    public function pendingReview(User $actor, int $target): array
    {
        if (!$this->admin($actor)) return [];
        return $this->query("SELECT id,amount_cents,created_at FROM vnv_payroll_settlements
            WHERE owner_id=2 AND user_id=:user AND status='sending'", ['user'=>$target])->fetchAll();
    }

    private function quote(User $actor, int $target, array $ids, bool $lock): array
    {
        if (!$this->canApprove($actor,$target)) throw new DomainException('Payment approval is not authorized.');
        if (!$ids || count($ids)>250) throw new DomainException('Select 1–250 completed sessions.');
        $ids = array_map(static fn($id)=>(int)filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]),$ids);
        if (in_array(0,$ids,true) || count($ids)!==count(array_unique($ids))) {
            throw new DomainException('Invalid selection.');
        }
        sort($ids);
        $suffix = $lock ? ' FOR UPDATE' : '';
        $staff = $this->query('SELECT u.id,u.name,u.email,ui.hourly_rate'.self::STAFF.' AND u.id=:id'.$suffix,
            ['id'=>$target])->fetchAll();
        if (count($staff)!==1 || !is_numeric($staff[0]->hourly_rate) || $staff[0]->hourly_rate<=0) {
            throw new DomainException('Confirm the employee’s VNV hourly rate before paying.');
        }
        $rate = (int)round((float)$staff[0]->hourly_rate*100);
        $selected = $this->query('SELECT h.id,h.start_time,h.end_time,h.notes FROM payroll_hours h
            WHERE h.id_owner=2 AND h.id_user=? AND h.is_paid=0 AND h.end_time>h.start_time
            AND h.id IN ('.implode(',',array_fill(0,count($ids),'?')).')
            AND NOT EXISTS (SELECT 1 FROM vnv_payroll_locks l WHERE l.hour_id=h.id)
            ORDER BY h.id'.$suffix,[$target,...$ids])->fetchAll();
        if (count($selected)!==count($ids)) throw new DomainException('A session is no longer available. Check pending transfers.');
        $seconds = 0;
        foreach ($selected as $h) {
            $seconds += strtotime($h->end_time)-strtotime($h->start_time);
        }
        $cents = (int)round($seconds*$rate/3600);
        if ($cents<=0 || $cents>99999999) throw new DomainException('Check the amount before paying.');
        return ['actor'=>$actor->getId(),'user'=>$target,'name'=>$staff[0]->name,'email'=>$staff[0]->email,
            'ids'=>$ids,'rate'=>$rate/100,'seconds'=>$seconds,'cents'=>$cents,'hours'=>$selected];
    }

    public function review(User $actor, int $target, array $ids, string $notes): array
    {
        $quote = $this->quote($actor,$target,$ids,false);
        $quote['notes'] = mb_substr(trim($notes),0,500);
        $quote['recipient'] = null;
        $quote['balance'] = null;
        try {
            $recipient = VnvPayrollConnect::recipient($target,true);
            if ($recipient) {
                $platform = VnvPayrollConnect::platform();
                $quote['balance'] = self::available($platform['client']);
                $quote['recipient'] = $recipient;
            }
        } catch (Throwable) {
            // A disconnected account must not prevent recording an external payment.
        }
        $quote['expires'] = time()+600;
        $quote['nonce'] = bin2hex(random_bytes(24));
        $_SESSION['vnv_payroll_review'] = $quote;
        return $quote;
    }

    private static function available(object $client): int
    {
        $balance = $client->balance->retrieve();
        if ($balance->livemode !== true) throw new DomainException('A live payroll account is required.');
        foreach ($balance->available as $amount) {
            if ($amount->currency === 'usd') return (int)$amount->amount;
        }
        return 0;
    }

    public function pay(User $actor, int $target, string $method, string $reference, array $file, string $nonce): array
    {
        $expected = $_SESSION['vnv_payroll_review'] ?? null;
        unset($_SESSION['vnv_payroll_review']);
        if (!$expected || !hash_equals($expected['nonce'],$nonce) || $expected['expires']<time() || $expected['user']!==$target ||
            $expected['actor']!==$actor->getId() || !in_array($method,['manual','stripe'],true)) {
            throw new DomainException('Please review your selection again.');
        }
        $id = bin2hex(random_bytes(16));
        $platform = $recipient = $proof = null;
        if ($method==='stripe') {
            $reference = null;
            $recipient = VnvPayrollConnect::recipient($target,true);
            if (!$recipient || $recipient!==$expected['recipient']) {
                throw new DomainException('The employee’s Stripe account is not ready. Review the payment again.');
            }
            $platform = VnvPayrollConnect::platform();
            if (self::available($platform['client'])<$expected['cents']) {
                throw new DomainException('Not enough available USD in Stripe. No payment was sent.');
            }
        } else {
            $reference = strtoupper(trim($reference));
            if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{3,79}$/D',$reference)) {
                throw new DomainException('Enter the external payment reference and attach its receipt.');
            }
            $proof = VnvPayrollProof::store($file);
        }
        $this->db->beginTransaction();
        try {
            $current = $this->quote($actor,$target,$expected['ids'],true);
            foreach ($current as $key=>$value) {
                if ($value != $expected[$key]) throw new DomainException('The hours or rate changed. Review the payment again.');
            }
            $this->query("INSERT INTO vnv_payroll_settlements
                (id,owner_id,user_id,actor_id,amount_cents,hourly_rate,hours_ids,notes,method,platform_id,recipient_id,reference_id,status)
                VALUES (:id,2,:user,:actor,:cents,:rate,:ids,:notes,:method,:platform,:recipient,:reference,'sending')",
                ['id'=>$id,'user'=>$target,'actor'=>$actor->getId(),'cents'=>$current['cents'],'rate'=>$current['rate'],
                    'ids'=>json_encode($current['ids'],JSON_THROW_ON_ERROR),'notes'=>$expected['notes'],'method'=>$method,
                    'platform'=>$platform['id'] ?? null,'recipient'=>$recipient,'reference'=>$reference])->execute();
            foreach ($current['ids'] as $hour) {
                $this->query('INSERT INTO vnv_payroll_locks (hour_id,settlement_id) VALUES (:hour,:id)',
                    ['hour'=>$hour,'id'=>$id])->execute();
            }
            if ($method==='manual') {
                $result = $this->finalize($id,$target,$proof,$reference);
            }
        } catch (Throwable $e) {
            $this->db->rollback();
            if ($proof) VnvPayrollProof::discard($proof);
            if ($e instanceof \PDOException && $e->getCode()==='23000') {
                throw new DomainException('That payment reference or one of the sessions has already been used.');
            }
            throw $e;
        }
        $this->db->commit();
        if ($method==='manual') return $result;
        // Never send a transfer until the reservation is durable. An unknown outcome
        // stays locked, even after the provider's idempotency retention period.
        try {
            $transfer = $platform['client']->transfers->create([
                'amount'=>$current['cents'],'currency'=>'usd','destination'=>$recipient,
                'transfer_group'=>'vnv_payroll_'.$id,'metadata'=>['payroll_id'=>$id],
                'description'=>'VNV Events payroll'
            ], ['idempotency_key'=>'vnv-payroll-'.$id]);
            return $this->finishTransfer($id,$target,$transfer);
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            if ($e->getStripeCode()==='balance_insufficient') {
                $this->db->beginTransaction();
                try {
                    $this->query("UPDATE vnv_payroll_settlements SET status='declined' WHERE id=:id AND status='sending'",['id'=>$id])->execute();
                    if ($this->db->rowCount()!==1) throw new DomainException('Check the transfer before retrying.');
                    $this->release($id);
                    $this->db->commit();
                } catch (Throwable $failure) {
                    $this->db->rollback();
                    throw $failure;
                }
                throw new DomainException('Stripe declined the transfer: insufficient funds. No payment was sent.');
            }
        } catch (Throwable $e) {
            error_log('Payroll transfer requires reconciliation: '.$id.' '.$e->getCode());
        }
        throw new DomainException('Transfer awaiting verification. Do not pay again. Ask Level 1 to check the transfer.');
    }

    private function release(string $id): void
    {
        $this->query('DELETE FROM vnv_payroll_locks WHERE settlement_id=:id',['id'=>$id])->execute();
    }

    private function pending(string $id, int $target, bool $lock): object
    {
        $row = $this->query("SELECT * FROM vnv_payroll_settlements WHERE owner_id=2 AND user_id=:user
            AND id=:id AND status='sending'".($lock?' FOR UPDATE':''),['user'=>$target,'id'=>$id])->fetchOne();
        if (!$row) throw new DomainException('No pending transfer found.');
        return $row;
    }

    public function reconcile(User $actor,int $target,string $id): array
    {
        if (!$this->admin($actor) || !$this->canApprove($actor,$target) || !preg_match('/^[a-f0-9]{32}$/D',$id)) {
            throw new DomainException('Payment review is not authorized.');
        }
        $row = $this->pending($id,$target,false);
        $platform = VnvPayrollConnect::platform();
        if ($row->platform_id!==$platform['id']) throw new DomainException('Check the original Stripe account.');
        $matches = $platform['client']->transfers->all(['transfer_group'=>'vnv_payroll_'.$id,'limit'=>2]);
        if (count($matches->data)!==1 || $matches->has_more) {
            throw new DomainException('No unique transfer confirmed. Sessions remain locked. Do not pay again.');
        }
        return $this->finishTransfer($id,$target,$matches->data[0]);
    }

    private function finishTransfer(string $id, int $target, object $transfer): array
    {
        $this->db->beginTransaction();
        try {
            $row = $this->pending($id,$target,true);
            if ($row->method!=='stripe' || $transfer->livemode!==true || $transfer->currency!=='usd' ||
                $transfer->amount!==(int)$row->amount_cents || $transfer->destination!==$row->recipient_id ||
                $transfer->transfer_group!=='vnv_payroll_'.$id || $transfer->reversed || $transfer->amount_reversed!==0 ||
                !preg_match('/^tr_[A-Za-z0-9]+$/D',$transfer->id)) {
                throw new DomainException('Transfer details do not match. Do not pay again.');
            }
            $result = $this->finalize($id,$target,'',$transfer->id);
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function finalize(string $id, int $target, string $proof, string $reference): array
    {
        $row = $this->pending($id,$target,true);
        $payments = new PayrollPaymentsRepository($this->db);
        $hours = $payments->recordSelectedPayment(
            $target, self::OWNER, json_decode($row->hours_ids,true,512,JSON_THROW_ON_ERROR), $proof,
            $row->hourly_rate, $row->notes, date('Y-m-d H:i:s'), $id);
        $paymentId = $payments->recordedPaymentId();
        if ($paymentId<=0) throw new DomainException('No payment ID returned.');
        $this->query("UPDATE vnv_payroll_settlements SET status='paid',payment_id=:payment,reference_id=:reference
            WHERE id=:id AND status='sending'",['payment'=>$paymentId,'reference'=>$reference,'id'=>$id])->execute();
        if ($this->db->rowCount()!==1) throw new DomainException('Payment state changed.');
        $this->release($id);
        return ['hours'=>$hours,'rate'=>$row->hourly_rate,'notes'=>$row->notes,'amount'=>(int)$row->amount_cents/100,
            'method'=>$row->method==='stripe' ? 'Stripe Connect' : 'Manual Payment'];
    }
}
