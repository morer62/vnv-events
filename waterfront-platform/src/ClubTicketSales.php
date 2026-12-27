<?php declare(strict_types=1);

/** One admission per account and experience. The club owns every ticket payment. */
final class ClubTicketSales
{
    public function __construct(
        private readonly PDO $db,
        private readonly Club $club,
        private readonly Closure $transaction,
        private readonly Closure $lockEvent
    ) {}

    private function query(string $sql, array $args): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private function inventory(string $event, string $environment): array
    {
        $rows=$this->query("SELECT t.id AS ticket_type_id,t.name,t.description,t.price_cents,
            COALESCE(c.category,'general') AS category,s.id AS stage_id,s.name AS stage,
            s.starts_at,s.ends_at,s.discount_percent,i.quantity,
            (SELECT COUNT(*) FROM club_ticket_sales p WHERE p.ticket_type_id=t.id AND p.stage_id=s.id
                AND p.environment=? AND p.status IN ('paid','pending')) AS allocated
            FROM club_event_ticket_inventory i
            JOIN club_event_ticket_types t ON t.id=i.ticket_type_id
            JOIN club_event_ticket_stages s ON s.id=i.stage_id AND s.experience_id=t.experience_id
            LEFT JOIN club_ticket_categories c ON c.ticket_type_id=t.id
            WHERE t.experience_id=? AND i.quantity>0 ORDER BY c.category,t.price_cents,s.starts_at,t.id",[$environment,$event])->fetchAll();
        foreach ($rows as &$row) {
            $row['amount_cents']=intdiv((int)$row['price_cents']*(100-(int)$row['discount_percent'])+50,100);
            $row['available']=(int)$row['quantity']-(int)$row['allocated'];
        }
        return $rows;
    }

    public function validateInventory(array $event): void
    {
        $rows=$this->inventory($event['id'],'production');
        if (!$rows || array_sum(array_column($rows,'quantity'))>(int)$event['capacity']) {
            throw new ClubError('Allocate at least one ticket and keep the total within the event capacity.',409);
        }
        foreach ($rows as $row) {
            if ($row['amount_cents']<50 || $row['starts_at']>=$event['deadline'] || $row['ends_at']>$event['starts_at']
                || $row['ends_at']<=time()) {
                throw new ClubError('Check the sales dates and set each final price to at least $0.50.',409);
            }
        }
    }

    private function sale(string $user,string $event,string $environment): ?array
    {
        return $this->query("SELECT * FROM club_ticket_sales WHERE user_id=? AND experience_id=? AND environment=?
            AND status IN ('paid','pending')",[$user,$event,$environment])->fetch() ?: null;
    }

    public function options(array $user,array $event): array
    {
        $this->club->requireClubAccess($user);
        $config=$this->club->paymentProviders()->ticketConfig();
        $environment=$config['environment'] ?? 'production';
        $sale=$this->sale($user['id'],$event['id'],$environment);
        $rows=$this->inventory($event['id'],$environment);
        foreach ($rows as &$row) {
            $row['close_at']=min((int)$event['deadline'],(int)$row['ends_at'],(int)$event['starts_at']);
            $row['held']=$sale && $sale['status']==='pending' && $sale['expires_at']>time() && $sale['ticket_type_id']===$row['ticket_type_id']
                && $sale['stage_id']===$row['stage_id'];
            $row['open']=$row['held'] || (!$sale && time()>=$row['starts_at'] && time()<$row['close_at'] && $row['available']>0);
        }
        return compact('rows','sale','config');
    }

    public function prepare(array $user,array $input): array
    {
        $this->club->requireClubAccess($user);
        $this->club->rate('club-ticket',$user['id'],20,300);
        $eventId=inputText($input,'experience');
        $this->releaseExpired($eventId);
        $pending=$this->sale($user['id'],$eventId,inputText($input,'environment'));
        if ($pending && $pending['status']==='pending') {
            $state=$this->reconcile($pending,$this->club->paymentProviders()->activeCredentials());
            if ($state['status']==='confirmed') return $state;
        }
        return ($this->transaction)(function () use ($user,$eventId,$input) {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$user['id']]);
            $event=($this->lockEvent)($eventId);
            $this->query('UPDATE club_payment_providers SET is_active=is_active WHERE id=?',[inputText($input,'provider_id')]);
            $this->club->requireClubAccess($user);
            if ($event['status']!=='published' || $event['method']!=='paid'
                || $this->query('SELECT 1 FROM club_experience_hosts WHERE experience_id=?',[$eventId])->fetchColumn()) {
                throw new ClubError('This experience is unavailable for club ticket sales.',409);
            }
            $options=$this->options($user,$event);
            $config=$options['config'];
            if (!$config || $config['id']!==inputText($input,'provider_id') || $config['environment']!==inputText($input,'environment')) {
                throw new ClubError('Refresh the event to check the available payment method.',409);
            }
            $provider=$this->club->paymentProviders()->activeCredentials();
            if (!$provider || $provider['id']!==$config['id'] || $provider['environment']!==$config['environment']) {
                throw new ClubError('Please refresh your payment details.',409);
            }
            $stripe=new EmbeddedStripe($provider);
            $sandbox=$provider['environment']==='sandbox';
            if ($this->club->paidPreview($user) && !$sandbox) throw new ClubError('Activate your membership to purchase tickets.',403);
            $previous=$options['sale'];
            if ($previous && $previous['status']==='paid') return ['status'=>'confirmed'];
            foreach ($options['rows'] as $row) {
                if ($row['ticket_type_id']!==inputText($input,'ticket_type') || $row['stage_id']!==inputText($input,'stage')) continue;
                if (!$row['open'] || (string)$row['amount_cents']!==inputText($input,'amount_cents')) break;
                if ($previous) {
                    if ($previous['provider_id']!==$provider['id'] || (int)$previous['amount_cents']!==$row['amount_cents']
                        || $previous['expires_at']<=time()) break;
                    $intent=$stripe->retrieve($previous,$sandbox,$previous['reference']);
                    // A successful charge racing this retry must be registered through reconciliation.
                    return $intent['status']==='ready' ? $intent : ['status'=>'pending'];
                }
                $sale=['id'=>Club::issueId(),'user_id'=>$user['id'],'experience_id'=>$eventId,
                    'amount_cents'=>$row['amount_cents'],'concept'=>'Waterfront • '.$event['title'].' • '.$row['name'],
                    'member_email'=>$user['email']];
                // Keep the event locked until the intent and the seat hold are recorded together.
                $intent=$stripe->prepare($sale,$sandbox);
                if ($intent['status']!=='ready') throw new ClubError('Please refresh before continuing.',409);
                $now=time();
                $this->query("INSERT INTO club_ticket_sales
                    (id,experience_id,user_id,ticket_type_id,stage_id,provider_id,environment,reference,amount_cents,status,created_at,expires_at)
                    VALUES (?,?,?,?,?,?,?,?,?,'pending',?,?)",[$sale['id'],$eventId,$user['id'],$row['ticket_type_id'],$row['stage_id'],
                    $provider['id'],$provider['environment'],$intent['reference'],$row['amount_cents'],$now,min($now+900,$row['close_at'])]);
                return $intent;
            }
            throw new ClubError('This ticket is no longer available. Refresh the event to see current options.',409);
        });
    }

    public function confirm(array $user,string $reference): array
    {
        $this->club->requireClubAccess($user);
        $sale=$this->query('SELECT * FROM club_ticket_sales WHERE reference=? AND user_id=?',[$reference,$user['id']])->fetch();
        if (!$sale) throw new ClubError('Ticket payment not found.',404);
        return $this->reconcile($sale,$this->club->paymentProviders()->activeCredentials());
    }

    public function webhook(array $provider,string $id,string $reference): void
    {
        $sale=$this->query('SELECT * FROM club_ticket_sales WHERE id=? AND reference=?',[$id,$reference])->fetch();
        if (!$sale || $this->reconcile($sale,$provider)['status']!=='confirmed') {
            throw new ClubError('Ticket payment requires verification.',409);
        }
    }

    private function reconcile(array $sale, ?array $provider): array
    {
        if (!$provider || $provider['id']!==$sale['provider_id'] || $provider['environment']!==$sale['environment']) {
            throw new ClubError('Check the payment status with the club.',409);
        }
        if ($sale['status']==='paid') return ['status'=>'confirmed'];
        if ($sale['status']==='cancelled') return ['status'=>'cancelled'];
        $stripe=new EmbeddedStripe($provider);
        $result=$sale['expires_at']<=time() ? $stripe->expireTicket($sale)
            : $stripe->retrieve($sale,$sale['environment']==='sandbox',$sale['reference']);
        if (!in_array($result['status'],['confirmed','cancelled'],true)) return ['status'=>'pending'];
        return ($this->transaction)(function () use ($sale,$result) {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$sale['user_id']]);
            $event=($this->lockEvent)($sale['experience_id']);
            $status=$this->query('SELECT status FROM club_ticket_sales WHERE id=?',[$sale['id']])->fetchColumn();
            if ($status==='paid') return ['status'=>'confirmed'];
            if ($status!=='pending') return ['status'=>'cancelled'];
            if ($result['status']==='cancelled') {
                $this->query("UPDATE club_ticket_sales SET status='cancelled' WHERE id=?",[$sale['id']]);
                return ['status'=>'cancelled'];
            }
            $now=time();
            $this->query("UPDATE club_ticket_sales SET status='paid',paid_at=? WHERE id=?",[$now,$sale['id']]);
            if ($sale['environment']==='production') {
                $this->query("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at)
                    VALUES (?,?,?,'confirmed',?)",[$sale['id'],$sale['user_id'],$event['id'],$now]);
            }
            return ['status'=>'confirmed'];
        });
    }

    /** A timeout alone cannot release a seat. Stripe must confirm cancellation or payment. */
    public function releaseExpired(string $event=''): int
    {
        $where=$event===''?'':' AND experience_id=?';
        $rows=$this->query("SELECT * FROM club_ticket_sales WHERE status='pending' AND expires_at<=?$where ORDER BY expires_at LIMIT 50",
            $event===''?[time()]:[time(),$event])->fetchAll();
        if (!$rows) return 0;
        $provider=$this->club->paymentProviders()->activeCredentials();
        $errors=0;
        foreach ($rows as $row) {
            try {
                $this->reconcile($row,$provider);
            } catch (Throwable $error) {
                error_log('Waterfront ticket reconciliation failed ('.get_class($error).').');
                $errors++;
            }
        }
        return $errors;
    }

    public function receipts(array $user, string $event=''): array
    {
        $admin=$user['role']==='admin';
        if ($admin) $this->club->staffOnly($user,true);
        elseif ($user['role']!=='member' || empty($user['verified_at'])) throw new ClubError('Sign in to see your tickets.',403);
        $where=$admin?'p.experience_id=?':'p.user_id=?';
        $environment=$this->club->paymentProviders()->membershipMode() ?? 'production';
        return $this->query("SELECT p.id,p.experience_id,p.amount_cents,p.paid_at AS verified_at,p.status,
            t.name AS ticket_type,s.name AS stage,COALESCE(c.category,'general') AS ticket_category,
            e.title,e.starts_at,e.ends_at,e.location,e.method,e.status AS experience_status,
            u.name AS buyer,r.checked_in_at
            FROM club_ticket_sales p JOIN club_users u ON u.id=p.user_id JOIN club_experiences e ON e.id=p.experience_id
            JOIN club_event_ticket_types t ON t.id=p.ticket_type_id JOIN club_event_ticket_stages s ON s.id=p.stage_id
            LEFT JOIN club_ticket_categories c ON c.ticket_type_id=t.id LEFT JOIN club_reservations r ON r.id=p.id
            WHERE $where AND p.environment=? AND p.status='paid' ORDER BY p.paid_at DESC,p.id",
            [$admin?$event:$user['id'],$environment])->fetchAll();
    }
}
