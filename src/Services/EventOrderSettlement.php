<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use DateTimeImmutable;
use DomainException;

/** The receipt, checkout and feedback form all use the same eligibility rules. */
final class EventOrderSettlement
{
    public const TIP_CONCEPT = 'Gratuity/Tip';
    public const TIP_CONCEPTS = [self::TIP_CONCEPT,'Tip Receipt','💝 Tip Receipt','tip_receipt'];
    // The production payment_concept column is latin1. Compare the old emoji label
    // as bytes instead of mixing its Unicode collation with that of the column.
    public static function tipSql(string $column): string
    {
        if (!in_array($column, ['payment_concept','op.payment_concept','p.payment_concept'], true)) {
            throw new \InvalidArgumentException('Invalid payment concept column');
        }
        $legacy = strtoupper(bin2hex(self::TIP_CONCEPTS[2]));
        return "(COALESCE(TRIM($column),'') IN ('Gratuity/Tip','Tip Receipt','tip_receipt')
            OR HEX(TRIM(COALESCE($column,'')))='$legacy')";
    }
    public const PERCENTAGES = [10, 15, 20];

    public static function csrf(string $token): string
    {
        $_SESSION['vnv_tip_csrf'] ??= bin2hex(random_bytes(32));
        return hash_hmac('sha256', $token, $_SESSION['vnv_tip_csrf']);
    }

    public static function requestedTip(object $order, array $post): int
    {
        if (!is_string($post['tip_csrf'] ?? null) || !hash_equals(self::csrf((string)$post['token']), $post['tip_csrf'])) {
            throw new DomainException('Refresh your order link and try again.');
        }
        $session = LoginService::getSession();
        if ($session && ((int)$session->getId() !== (int)$order->id_client || (int)$session->getLevel() !== 5
            || (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) !== (int)$order->id_client)) {
            throw new DomainException('Please sign in as the order customer.');
        }
        return self::tipCents(self::forOrder($order), $post);
    }

    public static function reserveTip(object $order, int $cents, string $provider): string
    {
        $db = new Connection();
        $key = bin2hex(random_bytes(16));
        $db->query('INSERT INTO vnv_order_tip_attempts (id_owner,id_order,id_client,attempt_key,amount_cents,provider)
            VALUES (:owner,:order_id,:client,:attempt,:amount,:provider)');
        $db->bind(':owner',(int)$order->id_owner);
        $db->bind(':order_id',(int)$order->id);
        $db->bind(':client',(int)$order->id_client);
        $db->bind(':attempt',$key);
        $db->bind(':amount',$cents);
        $db->bind(':provider',$provider);
        $db->execute();
        return $key;
    }

    public static function finishTip(object $order, string $key, ?int $paymentId): void
    {
        $db = new Connection();
        // Only an explicit decline can release an attempt. Unknown outcomes remain blocked for review.
        $sql = $paymentId ? "UPDATE vnv_order_tip_attempts SET state='paid', payment_id=:payment" : 'DELETE FROM vnv_order_tip_attempts';
        $db->query($sql . " WHERE id_order=:id AND id_owner=:owner AND attempt_key=:key AND state='processing'");
        $db->bind(':owner',(int)$order->id_owner);
        $db->bind(':id',(int)$order->id);
        $db->bind(':key',$key);
        if ($paymentId) $db->bind(':payment',$paymentId);
        $db->execute();
    }

    public static function forOrder(object $order, ?Connection $db = null): array
    {
        $empty = ['paid'=>false, 'eligible'=>false, 'base_cents'=>0, 'tip'=>null, 'end'=>null];
        if (!OrderEventDetails::enabled((int)$order->id_owner) || !empty($order->is_gourmet_to_go)
            || !in_array($order->status_workflow, ['INVOICE_PAID','INVOICE_READY','INVOICE_PARTIAL'], true)) {
            return $empty;
        }
        $db ??= new Connection();
        $db->query("SELECT COALESCE(SUM(CASE WHEN a.unit_price>0 THEN a.quantity*a.unit_price
            WHEN a.is_variable='YES' AND a.variable_price IS NOT NULL THEN a.quantity*a.variable_price
            ELSE COALESCE(a.subtotal,a.quantity*s.price) END),0) AS subtotal
            FROM orders_services_assigned a LEFT JOIN orders_services s ON s.id=a.id_service WHERE a.id_order=:id");
        $db->bind(':id', (int)$order->id);
        $subtotal = (float)$db->fetchOne()->subtotal;
        $db->query("SELECT id, amount, paid_at, payment_concept, receipt_pdf, is_refunded, refunded_amount,
            loyalty_discount_amount FROM orders_payments WHERE id_order=:id AND COALESCE(id_suborder,0)=0
            AND COALESCE(is_suborder,0)=0 AND paid_at IS NOT NULL ORDER BY id DESC");
        $db->bind(':id', (int)$order->id);
        $payments = $db->fetchAll();
        $db->query("SELECT COALESCE(SUM(GREATEST(0, amount-COALESCE(refunded_amount,0))),0) AS amount
            FROM orders_advances WHERE id_order=:id AND COALESCE(is_suborder,0)=0");
        $db->bind(':id', (int)$order->id);
        $advance = (float)$db->fetchOne()->amount;
        $legacy = 0.0;
        if (!empty($order->id_tip)) {
            $db->query('SELECT percentage FROM tips WHERE id=:id AND is_active=1');
            $db->bind(':id', (int)$order->id_tip);
            $legacy = (float)($db->fetchOne()->percentage ?? 0);
        }
        return self::evaluate($order, $subtotal, $payments, $advance, $legacy);
    }

    public static function evaluate(object $order, float $subtotal, array $payments, float $advance,
        float $legacyPercentage = 0, ?DateTimeImmutable $now = null): array
    {
        // Event orders store the actual discount amount even when the editor accepts a percentage.
        $base = max(0, $subtotal - (float)($order->discount_value ?? 0));
        $total = (int)round($base * (100 + (float)($order->tax_percentage ?? 0) + $legacyPercentage));
        $received = (int)round($advance * 100);
        $tip = null;
        foreach ($payments as $payment) {
            if (in_array(trim((string)$payment->payment_concept), self::TIP_CONCEPTS, true)) {
                if (!$payment->is_refunded && (float)$payment->refunded_amount <= 0) {
                    $tip ??= $payment;
                }
                continue;
            }
            $received += self::servicePaymentCents($payment);
        }
        $end = OrderEventDetails::end($order);
        $paid = $total > 0 && $received >= $total && in_array($order->status_workflow,
            ['INVOICE_PAID','INVOICE_READY','INVOICE_PARTIAL'], true);
        $eligible = $paid && $end && $end <= ($now ?? new DateTimeImmutable('now'))
            && !$tip && empty($order->id_tip);
        return ['paid'=>$paid, 'eligible'=>$eligible, 'base_cents'=>(int)round($base*100), 'tip'=>$tip, 'end'=>$end];
    }

    public static function servicePaymentCents(object $payment): int
    {
        if (!empty($payment->is_suborder) || !empty($payment->id_suborder) || !empty($payment->is_refunded)
            || in_array(trim((string)($payment->payment_concept ?? '')), self::TIP_CONCEPTS, true)) {
            return 0;
        }
        return (int)round(max(0, (float)$payment->amount - (float)($payment->refunded_amount ?? 0)
            + (float)($payment->loyalty_discount_amount ?? 0)) * 100);
    }

    public static function tipCents(array $state, array $input): int
    {
        if (!$state['eligible']) {
            throw new DomainException('A tip is not available for this order.');
        }
        $amount = (string)($input['tip_amount'] ?? '');
        if (!preg_match('/^(?:0|[1-9]\d{0,6})(?:\.\d{1,2})?$/D', $amount)) {
            throw new DomainException('Enter a valid amount.');
        }
        $cents = (int)round((float)$amount * 100);
        $type = $input['tip_type'] ?? 'custom';
        if ($type === 'percentage') {
            $percentage = (string)($input['tip_percentage'] ?? '');
            if (!in_array($percentage, ['10','15','20'], true)
                || $cents !== (int)round($state['base_cents'] * (int)$percentage / 100)) {
                throw new DomainException('Check the tip amount and try again.');
            }
        } elseif ($type !== 'custom') {
            throw new DomainException('Choose a tip amount.');
        }
        if ($cents < 1) {
            throw new DomainException('Enter a positive amount.');
        }
        return $cents;
    }

    public static function rewards(object $order): array
    {
        $customer = LoginService::getSession();
        $owner = (int)$order->id_owner;
        $id = (int)$order->id_client;
        $verified = $customer && (int)$customer->getLevel() === 5 && (int)$customer->getId() === $id
            && (int)$customer->getOwner() === $owner && (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) === $id;
        $balance = $verified ? (new LoyaltyRewardsService())->balance($owner, $id) : null;
        return self::orderRewards($order, new Connection()) + [
            'signed_in' => $customer !== null,
            'balance' => $balance,
        ];
    }

    /** A shared order link shows only this purchase, never rewards from other orders. */
    public static function orderRewards(object $order, Connection $db): array
    {
        $db->query("SELECT SUM(t.points) earned, SUM(t.monetary_value) earned_value,
            MAX(CASE WHEN t.transaction_type='EARN' THEN t.available_at END) available_at
            FROM loyalty_transactions t
            WHERE t.id_owner=:owner AND t.id_user=:user AND t.site_key='vnvevents'
            AND t.status NOT IN ('CANCELLED','REVERSED')
            AND ((t.source_type='EVENT_ORDER' AND t.source_id=:id AND t.transaction_type IN ('EARN','REVERSE'))
              OR (t.transaction_type='REVERSE' AND t.parent_transaction_id IN (
                  SELECT e.id FROM loyalty_transactions e
                  WHERE e.id_owner=t.id_owner AND e.id_user=t.id_user AND e.site_key=t.site_key
                  AND e.transaction_type='EARN' AND e.source_type='EVENT_ORDER' AND e.source_id=:parent_order
                  AND e.status NOT IN ('CANCELLED','REVERSED')
              ))
              OR (t.transaction_type='REVERSE' AND t.source_type='EVENT_PAYMENT_REFUND'
                  AND t.source_id IN (SELECT p.id FROM orders_payments p WHERE p.id_order=:payment_order)))");
        $db->bind(':owner', (int)$order->id_owner);
        $db->bind(':user', (int)$order->id_client);
        $db->bind(':id', (int)$order->id);
        $db->bind(':parent_order', (int)$order->id);
        $db->bind(':payment_order', (int)$order->id);
        $entry = $db->fetchOne();
        return [
            'order_points' => $entry->earned === null ? null : max(0, (float)$entry->earned),
            'order_value' => $entry->earned_value === null ? null : max(0, (float)$entry->earned_value),
            'available_at' => $entry->available_at,
        ];
    }
}
