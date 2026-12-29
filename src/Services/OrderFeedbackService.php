<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use App\Repositories\Connection;
use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use Throwable;

final class OrderFeedbackService
{
    private const PAGE_SIZE = 25;
    private const LIMIT = 5;
    private const MAX_LENGTH = 2000;
    private readonly PayrollTipService $payroll;

    public function __construct(private readonly Connection $db)
    {
        $this->payroll = new PayrollTipService($db);
    }

    private function query(string $sql, array $params): Connection
    {
        $this->db->query($sql);
        foreach ($params as $name => $value) {
            $this->db->bind(':'.$name, $value);
        }
        return $this->db;
    }

    private static function owner(): int
    {
        $owner = VnvRecruitment::owner();
        if (SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY || $owner <= 0) {
            throw new DomainException('Feedback is unavailable.', 403);
        }
        return $owner;
    }

    private static function verified(User $user): bool
    {
        return $user->getIsActive() === 1 && (int)$user->getId() > 0
            && (int)($_SESSION['vnv_credentials_verified_for'] ?? 0) === (int)$user->getId();
    }

    private static function csrf(string $scope): string
    {
        $secret = $_SESSION['vnv_order_feedback_secret'] ??= bin2hex(random_bytes(32));
        return hash_hmac('sha256', $scope, $secret);
    }

    private static function verifyCsrf(string $scope, mixed $provided): void
    {
        if (!is_string($provided) || !hash_equals(self::csrf($scope), $provided)) {
            throw new DomainException('Refresh the page and try again.', 403);
        }
    }

    /** A guest may use the signed order link, never an unrelated or auto-login session. */
    private function orderFor(string $token, bool $lock): object
    {
        try {
            $claims = OrderAccessLink::verify($token);
        } catch (InvalidArgumentException) {
            throw new DomainException('This order link is no longer valid.', 403);
        }
        $owner = self::owner();
        $user = $_SESSION['user'] ?? null;
        if ($user !== null && (!$user instanceof User || !self::verified($user)
            || $user->getLevel() !== 5 || (int)$user->getId() !== $claims['user_id'])) {
            throw new DomainException('Sign in with the account for this order.', 403);
        }
        $order = $this->query('SELECT o.* FROM orders o
            JOIN users u ON u.id=o.id_client AND u.level=5 AND u.is_active=1
            WHERE o.id=:order AND o.id_owner=:owner AND o.id_client=:client'.($lock ? ' FOR UPDATE' : ''),
            ['order'=>$claims['order_id'], 'owner'=>$owner, 'client'=>$claims['user_id']])->fetchOne();
        if (!$order || !OrderAccessLink::belongsTo($order, $claims)
            || !EventOrderSettlement::forOrder($order, $this->db)['paid']) {
            throw new DomainException('Feedback is not available for this order.', 403);
        }
        return $order;
    }

    public function formFor(string $token): ?array
    {
        try {
            $this->orderFor($token, false);
        } catch (DomainException) {
            return null;
        }
        $id = bin2hex(random_bytes(16));
        return ['submission_id'=>$id, 'csrf_token'=>self::csrf('send:'.$id.':'.$token)];
    }

    public function submit(array $input): void
    {
        $token = $input['token'] ?? null;
        $id = $input['submission_id'] ?? null;
        if (!is_string($token) || strlen($token) > 1024 || !is_string($id) || !preg_match('/\A[a-f0-9]{32}\z/D', $id)) {
            throw new DomainException('Refresh the page and try again.', 403);
        }
        self::verifyCsrf('send:'.$id.':'.$token, $input['csrf_token'] ?? null);
        $body = $input['body'] ?? null;
        if (!is_string($body) || strlen($body) > self::MAX_LENGTH * 4 || !mb_check_encoding($body, 'UTF-8')) {
            throw new DomainException('Enter a message of up to 2,000 characters.', 422);
        }
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body), " \t\n");
        if (mb_strlen($body, 'UTF-8') > self::MAX_LENGTH || !preg_match('/[^\p{Z}\p{C}]/u', $body)
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $body)) {
            throw new DomainException('Enter a message of up to 2,000 characters.', 422);
        }
        // Serialize submissions on the owning order, including retries from other devices.
        $this->db->beginTransaction();
        try {
            $order = $this->orderFor($token, true);
            $params = ['owner'=>(int)$order->id_owner, 'order'=>(int)$order->id, 'client'=>(int)$order->id_client];
            $key = hash('sha256', $id);
            $prior = $this->query('SELECT body FROM vnv_order_feedback
                WHERE id_owner=:owner AND id_order=:order AND id_client=:client AND submission_key=:key',
                $params + ['key'=>$key])->fetchOne();
            if ($prior) {
                if (!hash_equals($prior->body, $body)) {
                    throw new DomainException('This form was already submitted. Refresh to send a new message.', 409);
                }
                $this->db->commit();
                return;
            }
            $recent = $this->query('SELECT body FROM vnv_order_feedback
                WHERE id_owner=:owner AND id_order=:order AND id_client=:client
                AND created_at >= :since ORDER BY id DESC LIMIT '.self::LIMIT,
                $params + ['since'=>gmdate('Y-m-d H:i:s', time() - 86400)])->fetchAll();
            foreach ($recent as $message) {
                if (hash_equals($message->body, $body)) {
                    $this->db->commit();
                    return;
                }
            }
            if (count($recent) >= self::LIMIT) {
                throw new DomainException('Please wait before sending another message.', 429);
            }
            $this->query('INSERT INTO vnv_order_feedback (id_owner,id_order,id_client,body,submission_key,created_at)
                VALUES (:owner,:order,:client,:body,:key,:created)',
                $params + ['key'=>$key, 'body'=>$body, 'created'=>gmdate('Y-m-d H:i:s')])->execute();
            $this->db->commit();
        } catch (Throwable $failure) {
            $this->db->rollback();
            throw $failure;
        }
    }

    private function access(User $user, int $level): int
    {
        $owner = self::owner();
        $institution = filter_var($_SESSION['current_institution_id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if (!self::verified($user) || $user->getLevel() !== $level || $institution === false
            || ($level === 1 && $user->getOwner() !== $owner)
            || $this->payroll->ownerFor((int)$user->getId(), $level, $institution) !== $owner) {
            throw new DomainException('Access denied.', 403);
        }
        return $owner;
    }

    public function changeArchive(User $user, int $id, bool $archive, mixed $csrf): void
    {
        $owner = $this->access($user, 1);
        self::verifyCsrf('inbox:'.$user->getId(), $csrf);
        if ($id <= 0) {
            throw new DomainException('Message not found.', 404);
        }
        $this->query('UPDATE vnv_order_feedback SET archived_at=:archived, archived_by=:actor
            WHERE id_owner=:owner AND id=:id AND archived_at IS '.($archive ? 'NULL' : 'NOT NULL'),
            ['archived'=>$archive ? gmdate('Y-m-d H:i:s') : null, 'actor'=>$archive ? (int)$user->getId() : null,
                'owner'=>$owner, 'id'=>$id])->execute();
    }

    public function inbox(User $user, bool $archived, int $page): array
    {
        $admin = $user->getLevel() === 1;
        $owner = $this->access($user, $admin ? 1 : 4);
        $actor = (int)$user->getId();
        $page = min(max($page, 1), 100000);
        $params = ['owner'=>$owner];
        $where = $admin ? ' AND f.archived_at IS '.($archived ? 'NOT NULL' : 'NULL') : '';
        $assignment = '';
        if (!$admin) {
            // A partial tip distribution must never hide an assigned event.
            $assignment = ', (o.main_manager_id=:manager OR EXISTS (SELECT 1 FROM orders_staff_invites i
                    WHERE i.id_order=o.id AND i.id_user=:invited AND i.is_confirmed=1)
                OR EXISTS (SELECT 1 FROM orders_team_tasks t
                    WHERE t.id_order=o.id AND t.id_owner=o.id_owner AND t.id_user=:assigned)) AS assigned';
            $where = ' AND (o.main_manager_id=:manager_filter OR EXISTS (SELECT 1 FROM orders_staff_invites i
                    WHERE i.id_order=o.id AND i.id_user=:invited_filter AND i.is_confirmed=1)
                OR EXISTS (SELECT 1 FROM orders_team_tasks t
                    WHERE t.id_order=o.id AND t.id_owner=o.id_owner AND t.id_user=:assigned_filter)
                OR EXISTS (SELECT 1 FROM payroll_tip_distributions d
                    JOIN payroll_tip_shares s ON s.id_payment=d.id_payment
                    WHERE d.id_owner=o.id_owner AND d.id_order=o.id AND s.id_user=:attendee))';
            $params += ['manager'=>$actor, 'invited'=>$actor, 'assigned'=>$actor, 'attendee'=>$actor];
            $params += ['manager_filter'=>$actor, 'invited_filter'=>$actor, 'assigned_filter'=>$actor];
        }
        $rows = $this->query('SELECT f.id, f.id_order, f.body, f.created_at, o.event_date, o.is_archived,
            u.name, u.lastname'.$assignment.' FROM vnv_order_feedback f
            JOIN orders o ON o.id=f.id_order AND o.id_owner=f.id_owner AND o.id_client=f.id_client
            LEFT JOIN users u ON u.id=f.id_client WHERE f.id_owner=:owner'.$where.
            ' ORDER BY f.id DESC LIMIT :limit OFFSET :offset',
            $params + ['limit'=>self::PAGE_SIZE + 1, 'offset'=>($page - 1) * self::PAGE_SIZE])->fetchAll();
        $messages = [];
        $attendance = [];
        foreach (array_slice($rows, 0, self::PAGE_SIZE) as $row) {
            $orderId = (int)$row->id_order;
            if (!$admin && !$row->assigned) {
                if (!array_key_exists($orderId, $attendance)) {
                    $attendance[$orderId] = $this->payroll->confirmedAttendeeIds($owner, $orderId);
                }
                if (!in_array($actor, $attendance[$orderId] ?? [], true)) {
                    continue;
                }
            }
            $message = ['order_id'=>$orderId, 'event_date'=>$row->event_date,
                'created_at'=>new DateTimeImmutable($row->created_at, new DateTimeZone('UTC')),
                'body'=>$admin ? $row->body : self::teamText($row)];
            if ($admin) {
                $message += ['id'=>(int)$row->id, 'name'=>trim($row->name.' '.$row->lastname),
                    'order_archived'=>(bool)$row->is_archived];
            }
            $messages[] = $message;
        }
        return ['messages'=>$messages, 'admin'=>$admin, 'archived'=>$admin && $archived,
            'page'=>$page, 'has_next'=>count($rows) > self::PAGE_SIZE,
            'csrf_token'=>$admin ? self::csrf('inbox:'.$actor) : null];
    }

    private static function teamText(object $message): string
    {
        // Only publish the message, not contact fields. Also mask known names
        // and common contact details that the sender may have typed into it.
        $body = preg_replace('~(?:https?://|www\.)\S+|\S+@\S+|(?<!\w)\+?\d[\d .()\-]{6,}\d~iu', '[private]', $message->body);
        foreach ([$message->name, $message->lastname] as $name) {
            $name = trim((string)$name);
            if ($name !== '') {
                $body = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', '[private]', $body);
            }
        }
        return $body ?? '[private]';
    }
}
