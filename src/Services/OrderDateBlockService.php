<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use App\Utils\TemplateResponse;
use DomainException;

final class OrderDateBlockService
{
    public const NOTICE = 'Signing and payment are paused for this date. Please call VNV Events at +1 (305) 204-5427 to review your order.';

    public function __construct(private ?Connection $db = null) {}

    public function isEnabledForOwner(int $ownerId): bool
    {
        return $ownerId > 0 && OrderEventDetails::enabled($ownerId);
    }

    private function connection(int $ownerId): Connection
    {
        if (!$this->isEnabledForOwner($ownerId)) {
            throw new DomainException('Unavailable for this business.');
        }
        return $this->db ??= new Connection();
    }

    public function dates(int $ownerId): array
    {
        $db = $this->connection($ownerId);
        $db->query('SELECT event_date, is_blocked, updated_at FROM vnv_order_date_blocks
                    WHERE id_owner = :owner ORDER BY event_date');
        $db->bind(':owner', $ownerId);
        return array_map(static fn(object $row): array => (array)$row, $db->fetchAll());
    }

    public function setBlocked(int $ownerId, string $date, bool $blocked, int $actorId): void
    {
        if ($actorId < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || (int)substr($date, 0, 4) < 1000
            || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
            throw new DomainException('Invalid date or administrator.');
        }
        $db = $this->connection($ownerId);
        $db->query('INSERT INTO vnv_order_date_blocks (id_owner, event_date, is_blocked, updated_by)
                    VALUES (:owner, :day, :blocked, :actor)
                    ON DUPLICATE KEY UPDATE is_blocked=VALUES(is_blocked), updated_by=VALUES(updated_by),
                    updated_at=CURRENT_TIMESTAMP');
        $db->bind(':owner', $ownerId);
        $db->bind(':day', $date);
        $db->bind(':blocked', (int)$blocked);
        $db->bind(':actor', $actorId);
        $db->execute();
    }

    /** A form opened before the pause must recheck the current order at submission. */
    public function isBlocked(object $order, int $suborderId = 0): bool
    {
        $ownerId = (int)$order->id_owner;
        if (!$this->isEnabledForOwner($ownerId) || !empty($order->is_gourmet_to_go)) {
            return false;
        }
        $start = substr((string)$order->event_date, 0, 10);
        $end = max($start, substr((string)($order->event_end_date ?? ''), 0, 10));
        $db = $this->connection($ownerId);
        $paymentScope = '(p.id_order = :order_payment AND COALESCE(p.id_suborder,0)=0 AND COALESCE(p.is_suborder,0)=0)';
        $advanceScope = '(a.id_order = :order_advance AND COALESCE(a.is_suborder,0)=0)';
        if ($suborderId > 0) {
            // Legacy suborder advances may have a NULL parent id. The caller has loaded the
            // suborder and its parent together; never use a suborder id directly from a form.
            $paymentScope .= ' OR (p.id_suborder = :sub_payment AND (p.id_order IS NULL OR p.id_order = :parent_payment))';
            $advanceScope .= ' OR (a.id_suborder = :sub_advance AND (a.id_order IS NULL OR a.id_order = :parent_advance))';
        }
        $tip = EventOrderSettlement::tipSql('p.payment_concept');
        $db->query("SELECT 1 FROM vnv_order_date_blocks b
            WHERE b.id_owner = :owner AND b.is_blocked = 1 AND b.event_date BETWEEN :start AND :end
            AND NOT EXISTS (SELECT 1 FROM orders_payments p
                WHERE ($paymentScope) AND p.paid_at IS NOT NULL AND COALESCE(p.is_refunded,0)=0
                  AND p.amount > COALESCE(p.refunded_amount,0) AND NOT $tip)
            AND NOT EXISTS (SELECT 1 FROM orders_advances a
                WHERE ($advanceScope) AND a.amount > COALESCE(a.refunded_amount,0))
            LIMIT 1");
        $db->bind(':owner', $ownerId);
        $db->bind(':start', $start);
        $db->bind(':end', $end);
        $db->bind(':order_payment', (int)$order->id);
        $db->bind(':order_advance', (int)$order->id);
        if ($suborderId > 0) {
            $db->bind(':sub_payment', $suborderId);
            $db->bind(':sub_advance', $suborderId);
            $db->bind(':parent_payment', (int)$order->id);
            $db->bind(':parent_advance', (int)$order->id);
        }
        return (bool)$db->fetchOne();
    }

    public static function blockedPage(): string
    {
        http_response_code(409);
        header('Cache-Control: private, no-store');
        return TemplateResponse::render(dirname(__DIR__) . '/views/public/commerce/order-access/_date_blocked.twig');
    }
}
