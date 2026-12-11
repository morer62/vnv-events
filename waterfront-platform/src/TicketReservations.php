<?php
declare(strict_types=1);

/**
 * Pending admission against VNV-style type/stage inventory. Intentionally has
 * no public endpoint or provider adapter until sandbox reconciliation is ready.
 */
final class TicketReservations
{
    private const CHECKOUT_SECONDS = 35 * 60;
    private const MIN_CHECKOUT_SECONDS = 31 * 60;

    public function __construct(private readonly PDO $db) {}

    private function query(string $sql, array $data = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        return $stmt;
    }

    private function transaction(Closure $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function lockEvent(string $id): array
    {
        // Same row lock used by the existing RSVP and event operations.
        $this->query('UPDATE club_experiences SET capacity=capacity WHERE id=?', [$id]);
        return $this->query('SELECT * FROM club_experiences WHERE id=?', [$id])->fetch()
            ?: throw new ClubError('Experience not found.', 404);
    }

    private function lockMember(string $id, bool $checkAccess): void
    {
        $this->query('UPDATE club_users SET status=status WHERE id=?', [$id]);
        if (!$checkAccess) return;
        $u = $this->query('SELECT role,status,verified_at FROM club_users WHERE id=?', [$id])->fetch();
        if (!$u || $u['role'] !== 'member' || $u['status'] !== 'active' || !$u['verified_at']) {
            throw new ClubError('Approved membership is required to reserve a ticket.', 403);
        }
        if (MembershipRequests::enabled()) {
            $expiry = $this->query('SELECT MAX(ends_at) FROM club_membership_terms WHERE user_id=?', [$id])->fetchColumn();
            if ($expiry !== null && (int)$expiry <= time()) throw new ClubError('Your membership has expired.', 403);
        }
    }

    public function hold(array $member, string $eventId, string $typeId, string $stageId): array
    {
        return $this->transaction(function () use ($member, $eventId, $typeId, $stageId): array {
            $user = $member['id'];
            $this->lockMember($user, true);
            $e = $this->lockEvent($eventId);
            $now = time();
            $cutoff = min((int)$e['starts_at'], (int)$e['deadline']);
            if ($e['status'] !== 'published' || $e['method'] !== 'tickets' || $now >= $cutoff) {
                throw new ClubError('Ticket reservations are not open for this event.', 409);
            }
            $old = $this->query("SELECT * FROM club_event_ticket_holds WHERE experience_id=? AND user_id=?
                AND (state='checkout_pending' OR (state='held' AND expires_at>?))", [$eventId,$user,$now])->fetch();
            if ($old) {
                if ($old['ticket_type_id'] === $typeId && $old['stage_id'] === $stageId) return $old;
                throw new ClubError('You already have a ticket reservation in progress for this event.', 409);
            }
            if ($this->query("SELECT 1 FROM club_reservations WHERE experience_id=? AND user_id=? AND status<>'cancelled'", [$eventId,$user])->fetchColumn()) {
                throw new ClubError('You already have an admission for this event.', 409);
            }
            $tier = $this->query('SELECT t.price_cents,s.discount_percent,s.ends_at,i.quantity
                FROM club_event_ticket_inventory i JOIN club_event_ticket_types t ON t.id=i.ticket_type_id
                JOIN club_event_ticket_stages s ON s.id=i.stage_id
                WHERE t.experience_id=? AND s.experience_id=? AND t.id=? AND s.id=? AND s.starts_at<=? AND s.ends_at>?',
                [$eventId,$eventId,$typeId,$stageId,$now,$now])->fetch();
            if (!$tier) throw new ClubError('This ticket is not available in the current sales stage.', 404);
            $amount = intdiv((int)$tier['price_cents'] * (100 - (int)$tier['discount_percent']) + 50, 100);
            if ($amount <= 0) throw new ClubError('This tier does not have a payable price.', 409);
            $occupied = "(state IN ('checkout_pending','confirmed') OR (state='held' AND expires_at>?))";
            $tierUsed = (int)$this->query("SELECT COUNT(*) FROM club_event_ticket_holds
                WHERE experience_id=? AND ticket_type_id=? AND stage_id=? AND $occupied", [$eventId,$typeId,$stageId,$now])->fetchColumn();
            $eventUsed = (int)$this->query("SELECT COUNT(*) FROM club_event_ticket_holds
                WHERE experience_id=? AND $occupied", [$eventId,$now])->fetchColumn();
            $legacyUsed = (int)$this->query("SELECT COUNT(*) FROM club_reservations r
                WHERE r.experience_id=? AND r.status IN ('confirmed','invited')
                AND NOT EXISTS (SELECT 1 FROM club_event_ticket_holds h WHERE h.reservation_id=r.id AND h.state='confirmed')", [$eventId])->fetchColumn();
            if ($tierUsed >= (int)$tier['quantity'] || $eventUsed + $legacyUsed >= (int)$e['capacity']) {
                throw new ClubError('No seats are available for this ticket.', 409);
            }
            $id = Club::issueId();
            $this->query("INSERT INTO club_event_ticket_holds
                (id,experience_id,user_id,ticket_type_id,stage_id,amount_cents,state,created_at,expires_at)
                VALUES (?,?,?,?,?,?,'held',?,?)", [$id,$eventId,$user,$typeId,$stageId,$amount,$now,min($cutoff,(int)$tier['ends_at'],$now+300)]);
            return $this->byId($id);
        });
    }

    private function byId(string $id): array
    {
        return $this->query('SELECT * FROM club_event_ticket_holds WHERE id=?', [$id])->fetch()
            ?: throw new ClubError('Ticket reservation not found.', 404);
    }

    /** Claim before calling the provider; use the hold ID as the provider idempotency key. */
    public function beginCheckout(array $member, string $id, string $account): array
    {
        if ($account !== 'platform' && !preg_match('/\Aacct_[A-Za-z0-9]{8,95}\z/D',$account)) {
            throw new ClubError('Invalid ticket payment account.', 422);
        }
        return $this->transaction(function () use ($member,$id,$account): array {
            $this->lockMember($member['id'], true);
            $initial = $this->byId($id);
            if ($initial['user_id'] !== $member['id']) throw new ClubError('Ticket reservation not found.', 404);
            $event = $this->lockEvent($initial['experience_id']);
            $hold = $this->byId($id);
            if ($event['status'] !== 'published' || $event['method'] !== 'tickets'
                || time() >= min((int)$event['starts_at'],(int)$event['deadline'])) {
                throw new ClubError('This event is not accepting checkouts.', 409);
            }
            if ($hold['state'] === 'checkout_pending') {
                if ($hold['checkout_account'] !== $account) throw new ClubError('The checkout account cannot change.', 409);
                return $hold;
            }
            $now = time();
            if ($hold['state'] !== 'held' || (int)$hold['expires_at'] <= $now) throw new ClubError('Ticket reservation expired.', 409);
            $stageEnd = $this->query('SELECT ends_at FROM club_event_ticket_stages WHERE id=? AND experience_id=?',
                [$hold['stage_id'],$hold['experience_id']])->fetchColumn();
            $deadline = min((int)$stageEnd,(int)$event['starts_at'],(int)$event['deadline'],$now+self::CHECKOUT_SECONDS);
            if ($deadline - $now < self::MIN_CHECKOUT_SECONDS) throw new ClubError('Not enough time remains to start checkout.', 409);
            $this->query("UPDATE club_event_ticket_holds SET state='checkout_pending',checkout_account=?,checkout_deadline=? WHERE id=?", [$account,$deadline,$id]);
            return $this->byId($id);
        });
    }

    /** Internal lookup for provider reconciliation, not a member-facing endpoint. */
    public function checkoutClaim(string $id): array
    {
        $hold = $this->byId($id);
        if ($hold['checkout_account'] === null) throw new ClubError('No checkout was started for this reservation.', 409);
        return $hold;
    }

    /**
     * Internal only. Accepts canonical provider evidence, never client fields or
     * a redirect. The adapter verifies the provider account, session metadata,
     * capture, and canonical refund totals before calling this method.
     */
    public function recordVerifiedCheckout(
        string $id, string $checkoutRef, string $state, int $amount, string $currency, ?string $paymentRef = null,
        int $refunded = 0
    ): array {
        if (!preg_match('/\A[A-Za-z0-9_-]{8,190}\z/D',$checkoutRef) || !in_array($state,['open','expired','paid'],true)
            || $refunded < 0 || $refunded > $amount || ($state !== 'paid' && $refunded !== 0)
            || ($state === 'paid' && !preg_match('/\A[A-Za-z0-9_-]{8,190}\z/D',$paymentRef ?? ''))) {
            throw new ClubError('Invalid checkout evidence.', 422);
        }
        return $this->transaction(function () use ($id,$checkoutRef,$state,$amount,$currency,$paymentRef,$refunded): array {
            $initial = $this->byId($id);
            if ($initial['user_id'] !== null) $this->lockMember($initial['user_id'], false);
            $event = $this->lockEvent($initial['experience_id']);
            $hold = $this->byId($id);
            if ((int)$hold['amount_cents'] !== $amount || $currency !== 'usd'
                || ($hold['checkout_ref'] !== null && $hold['checkout_ref'] !== $checkoutRef)
                || ($state === 'paid' && $hold['payment_ref'] !== null && $hold['payment_ref'] !== $paymentRef)) {
                throw new ClubError('Checkout evidence does not match this ticket.', 409);
            }
            if ($state === 'paid' && in_array($hold['state'],['checkout_pending','confirmed','refunded'],true)
                && ($refunded > 0 || (int)$hold['refunded_cents'] > 0)) {
                // Ignore older observations: a webhook replay must not revive an
                // already refunded seat or fulfill a partially refunded payment.
                if ($refunded <= (int)$hold['refunded_cents']) return $hold;
                $next = $hold['state'];
                if ($refunded === $amount) {
                    $checkedIn = $hold['reservation_id'] !== null
                        && $this->query('SELECT 1 FROM club_reservations WHERE id=? AND checked_in_at IS NOT NULL', [$hold['reservation_id']])->fetchColumn();
                    if (!$checkedIn) {
                        if ($hold['reservation_id'] !== null) {
                            $this->query("UPDATE club_reservations SET status='cancelled' WHERE id=? AND checked_in_at IS NULL", [$hold['reservation_id']]);
                        }
                        $next = 'refunded';
                    }
                }
                $this->query('UPDATE club_event_ticket_holds SET checkout_ref=?,payment_ref=?,refunded_cents=?,state=? WHERE id=?',
                    [$checkoutRef,$paymentRef,$refunded,$next,$id]);
                return $this->byId($id);
            }
            if ($hold['state'] === 'confirmed' && $state === 'paid' && $hold['payment_ref'] === $paymentRef) return $hold;
            if ($hold['state'] === 'released' && $state === 'expired' && $hold['checkout_ref'] === $checkoutRef) return $hold;
            if ($hold['state'] !== 'checkout_pending') throw new ClubError('Ticket payment needs manual review.', 409);
            if ($state === 'open' || $state === 'expired') {
                $this->query('UPDATE club_event_ticket_holds SET checkout_ref=?,state=? WHERE id=?',
                    [$checkoutRef,$state==='open'?'checkout_pending':'released',$id]);
                return $this->byId($id);
            }
            if ($hold['user_id'] === null || $event['status'] !== 'published' || $event['method'] !== 'tickets') {
                throw new ClubError('Verified payment cannot be fulfilled automatically; keep the seat for review.', 409);
            }
            $reservation = $this->query('SELECT id,status,checked_in_at FROM club_reservations WHERE user_id=? AND experience_id=?',
                [$hold['user_id'],$hold['experience_id']])->fetch();
            if ($reservation && ($reservation['status'] !== 'cancelled' || $reservation['checked_in_at'] !== null)) {
                throw new ClubError('An existing admission conflicts with this payment.', 409);
            }
            $reservationId = $reservation['id'] ?? Club::issueId();
            if ($reservation) {
                $this->query("UPDATE club_reservations SET status='confirmed',created_at=? WHERE id=?", [time(),$reservationId]);
            } else {
                $this->query("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at) VALUES (?,?,?,'confirmed',?)",
                    [$reservationId,$hold['user_id'],$hold['experience_id'],time()]);
            }
            $this->query("UPDATE club_event_ticket_holds SET checkout_ref=?,payment_ref=?,reservation_id=?,state='confirmed' WHERE id=?",
                [$checkoutRef,$paymentRef,$reservationId,$id]);
            return $this->byId($id);
        });
    }
}
