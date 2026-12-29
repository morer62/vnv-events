<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use Throwable;

final class PayrollTipService
{
    public function __construct(private readonly Connection $db) {}

    private function query(string $sql, array $params): Connection
    {
        $this->db->query($sql);
        foreach ($params as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        return $this->db;
    }

    public function ownerFor(int $actor, int $level, int $institution = 0): int
    {
        if ($actor <= 0 || $institution < 0) {
            return 0;
        }
        if ($level === 1) {
            $user = $this->query('SELECT id, id_owner FROM users
                WHERE id=:actor AND level=1 AND is_active=1', ['actor'=>$actor])->fetchOne();
            return $user ? (int)($user->id_owner ?: $user->id) : 0;
        }
        if ($level !== 4) {
            return 0;
        }
        if ($institution) {
            $row = $this->query('SELECT ip.id_owner FROM institution_profile ip
                JOIN user_institutions ui ON COALESCE(ui.secondary_institution_id,ui.institution_id)=ip.id
                JOIN users u ON u.id=ui.user_id AND u.level=4 AND u.is_active=1
                WHERE ip.id=:institution AND ui.is_active=1 AND u.id=:actor',
                ['institution'=>$institution, 'actor'=>$actor])->fetchOne();
            return (int)($row->id_owner ?? 0);
        }
        // Legacy team accounts without a linked institution can only use their own company.
        $row = $this->query('SELECT id_owner FROM users u WHERE id=:actor AND level=4 AND is_active=1
            AND NOT EXISTS (SELECT 1 FROM user_institutions ui WHERE ui.user_id=u.id)', ['actor'=>$actor])->fetchOne();
        return (int)($row->id_owner ?? 0);
    }

    public function confirmedAttendeeIds(int $ownerId, int $orderId): ?array
    {
        $rows = $this->query('SELECT DISTINCT s.id_user FROM payroll_tip_distributions d
            JOIN payroll_tip_shares s ON s.id_payment=d.id_payment
            WHERE d.id_owner=:owner AND d.id_order=:order ORDER BY s.id_user',
            ['owner'=>$ownerId, 'order'=>$orderId])->fetchAll();
        return $rows ? array_map('intval', array_column($rows, 'id_user')) : null;
    }

    // Match a receipt to its payment, never to every payment on the same order.
    private static function sourceSql(): string
    {
        return "FROM orders_payments p JOIN orders o ON o.id=p.id_order
        WHERE o.id_owner=:owner AND p.paid_at IS NOT NULL AND p.amount>0
        AND COALESCE(p.is_refunded,0)=0 AND COALESCE(p.refunded_amount,0)=0
        AND COALESCE(p.is_suborder,0)=0 AND COALESCE(p.id_suborder,0)=0
        AND (" . EventOrderSettlement::tipSql('p.payment_concept') . "
            OR (p.receipt_pdf IS NOT NULL AND p.receipt_pdf<>''
                AND EXISTS (SELECT 1 FROM document_logs dl WHERE dl.id_order=p.id_order
                    AND dl.doc_type='tip_receipt' AND dl.file_path=p.receipt_pdf)))";
    }

    public function pending(int $owner): array
    {
        return $this->query('SELECT p.id AS id_payment, p.id_order, p.paid_at, p.amount, o.event_date '
            . self::sourceSql() . ' AND NOT EXISTS (SELECT 1 FROM payroll_tip_distributions d WHERE d.id_payment=p.id)
            ORDER BY p.paid_at DESC, p.id DESC', ['owner'=>$owner])->fetchAll();
    }

    private function source(int $owner, int $payment, bool $lock=false): ?object
    {
        $row = $this->query('SELECT p.id AS id_payment, p.id_order, p.paid_at, p.amount, o.event_date '
            . self::sourceSql() . ' AND p.id=:payment' . ($lock ? ' FOR UPDATE' : ''),
            ['owner'=>$owner, 'payment'=>$payment])->fetchOne();
        return $row ?: null;
    }

    public function history(int $owner): array
    {
        return $this->query('SELECT d.id_payment,d.id_order,d.event_date,d.amount_cents,d.confirmed_at,d.confirmed_by,
            COUNT(*) AS attendees, SUM(CASE WHEN s.amount_cents>0 AND s.paid_at IS NULL THEN 1 ELSE 0 END) AS outstanding
            FROM payroll_tip_distributions d JOIN payroll_tip_shares s ON s.id_payment=d.id_payment
            WHERE d.id_owner=:owner
            GROUP BY d.id_payment,d.id_order,d.event_date,d.amount_cents,d.confirmed_at,d.confirmed_by
            ORDER BY d.confirmed_at DESC,d.id_payment DESC', ['owner'=>$owner])->fetchAll();
    }

    public function personal(int $owner, int $actor): array
    {
        return $this->query("SELECT d.id_order, d.event_date, p.paid_at AS tip_received_at, s.amount_cents,
            CASE WHEN s.paid_at IS NOT NULL THEN 'Paid'
                WHEN p.id IS NULL OR p.paid_at IS NULL OR COALESCE(p.is_refunded,0)<>0
                    OR COALESCE(p.refunded_amount,0)<>0 OR p.amount*100<>d.amount_cents THEN 'Under review'
                ELSE 'Pending' END AS status
            FROM payroll_tip_shares s JOIN payroll_tip_distributions d ON d.id_payment=s.id_payment
            LEFT JOIN orders_payments p ON p.id=d.id_payment AND p.id_order=d.id_order
            WHERE d.id_owner=:owner AND s.id_user=:actor AND s.amount_cents>0
            ORDER BY d.event_date DESC,d.id_payment DESC", ['owner'=>$owner, 'actor'=>$actor])->fetchAll();
    }

    private function roster(int $owner, int $order): array
    {
        $rows = $this->query('SELECT u.id,u.name,u.lastname,
            CASE WHEN o.main_manager_id=u.id THEN 1 ELSE 0 END AS manager,
            EXISTS (SELECT 1 FROM orders_staff_invites i WHERE i.id_order=o.id AND i.id_user=u.id AND i.is_confirmed=1) AS invited,
            EXISTS (SELECT 1 FROM orders_team_tasks t WHERE t.id_order=o.id AND t.id_owner=o.id_owner AND t.id_user=u.id) AS assigned
            FROM users u JOIN orders o ON o.id=:order AND o.id_owner=:owner
            WHERE u.is_active=1 AND u.level=4 AND (
                EXISTS (SELECT 1 FROM user_institutions ui JOIN institution_profile ip
                    ON ip.id=COALESCE(ui.secondary_institution_id,ui.institution_id)
                    WHERE ui.user_id=u.id AND ui.is_active=1 AND ip.id_owner=o.id_owner)
                OR (u.id_owner=o.id_owner AND NOT EXISTS (SELECT 1 FROM user_institutions ui WHERE ui.user_id=u.id))
            ) ORDER BY u.name,u.lastname,u.id', ['order'=>$order,'owner'=>$owner])->fetchAll();
        return array_column($rows, null, 'id');
    }

    public function detail(int $owner, int $payment): array
    {
        $source = $this->source($owner,$payment);
        $distribution = $this->query('SELECT * FROM payroll_tip_distributions
            WHERE id_owner=:owner AND id_payment=:payment', ['owner'=>$owner,'payment'=>$payment])->fetchOne();
        if (!$distribution) {
            if (!$source) {
                throw new DomainException('This tip is not available.');
            }
            return ['tip'=>$source, 'roster'=>$this->roster($owner,(int)$source->id_order)];
        }
        $shares = $this->query('SELECT s.id_user,s.weight,s.amount_cents,s.paid_by,s.paid_at,u.name,u.lastname
            FROM payroll_tip_shares s JOIN payroll_tip_distributions d ON d.id_payment=s.id_payment
            LEFT JOIN users u ON u.id=s.id_user
            WHERE d.id_owner=:owner AND d.id_payment=:payment ORDER BY s.id_user',
            ['owner'=>$owner, 'payment'=>$payment])->fetchAll();
        return ['tip'=>$distribution, 'shares'=>$shares, 'review'=>!$source
            || (int)$distribution->id_order !== (int)$source->id_order
            || (int)$distribution->amount_cents !== PayrollTipAllocation::cents((string)$source->amount)];
    }

    public function confirm(int $actor, int $payment, int $expectedCents, array $attendees, string $mode, array $percentages): void
    {
        $this->write($actor, $payment, function (int $owner, object $tip) use ($actor, $payment, $expectedCents, $attendees, $mode, $percentages): void {
            $cents = PayrollTipAllocation::cents((string)$tip->amount);
            if ($cents !== $expectedCents) {
                throw new DomainException('The amount changed. Review the payment again.');
            }
            if ($this->query('SELECT id_payment FROM payroll_tip_distributions WHERE id_payment=:payment',
                ['payment'=>$payment])->fetchOne()) {
                throw new DomainException('This tip has already been distributed.');
            }
            $shares = PayrollTipAllocation::split($cents, $attendees, $mode, $percentages);
            $roster = $this->roster($owner,(int)$tip->id_order);
            if (array_diff_key($shares,$roster)) {
                throw new DomainException('Only active team members of this company may be included.');
            }
            $this->query('INSERT INTO payroll_tip_distributions
                (id_payment,id_owner,id_order,event_date,amount_cents,split_mode,confirmed_by)
                VALUES (:payment,:owner,:order,:date,:amount,:mode,:actor)', [
                'payment'=>$payment,'owner'=>$owner,'order'=>(int)$tip->id_order,'date'=>$tip->event_date ?: null,
                'amount'=>$cents,'mode'=>$mode,'actor'=>$actor,
            ])->execute();
            foreach ($shares as $user=>$share) {
                $this->query('INSERT INTO payroll_tip_shares (id_payment,id_user,weight,amount_cents)
                    VALUES (:payment,:user,:weight,:amount)', [
                    'payment'=>$payment,'user'=>$user,'weight'=>$share['weight'],'amount'=>$share['amount_cents'],
                ])->execute();
            }
        });
    }

    public function recordPaid(int $actor, int $payment, int $recipient): void
    {
        $this->write($actor,$payment,function (int $owner, object $tip) use ($actor,$payment,$recipient): void {
            $this->query('UPDATE payroll_tip_shares SET paid_at=CURRENT_TIMESTAMP,paid_by=:actor
                WHERE id_payment=:payment AND id_user=:recipient AND amount_cents>0 AND paid_at IS NULL
                AND EXISTS (SELECT 1 FROM payroll_tip_distributions d WHERE d.id_payment=payroll_tip_shares.id_payment
                    AND d.id_owner=:owner AND d.id_order=:order AND d.amount_cents=:amount)', [
                'actor'=>$actor,'payment'=>$payment,'recipient'=>$recipient,'owner'=>$owner,
                'order'=>(int)$tip->id_order,'amount'=>PayrollTipAllocation::cents((string)$tip->amount),
            ])->execute();
            if ($this->db->rowCount() !== 1) {
                throw new DomainException('This share is unavailable, has changed or is already marked paid.');
            }
        });
    }

    private function write(int $actor, int $payment, callable $operation): void
    {
        $owner = $this->ownerFor($actor,1);
        if (!$owner || $payment <= 0) {
            throw new DomainException('This tip is not available.');
        }
        $this->db->beginTransaction();
        try {
            $tip = $this->source($owner,$payment,true);
            if (!$tip) {
                throw new DomainException('This payment is unavailable or has been refunded.');
            }
            $operation($owner,$tip);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }
}
