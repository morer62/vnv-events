<?php
declare(strict_types=1);

/** Waterfront adapter for the VNV Messages Hub. Both directions share one accepted connection. */
final class MemberChat
{
    private const PAGE_SIZE = 40;

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $params): PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s;
    }

    private function available(array $u): void
    {
        if (!MemberProfiles::enabled() || !Community::connectionsEnabled()) throw new ClubError('Private messages are not available.', 404);
        if (($u['role'] ?? '') !== 'member' || (!$this->club->memberAccess()->active($u['id']) && !$this->club->paidPreview($u))) {
            throw new ClubError('Active club membership is required.', 403);
        }
    }

    public function inbox(array $u): array
    {
        $this->available($u);
        $people = $this->club->community()->connections($u,false)['accepted'];
        foreach ($people as &$person) {
            [$a,$b] = Community::connectionPair($u['id'],$person['id']);
            $last = $this->query('SELECT body,sent_at FROM club_direct_messages WHERE member_a=? AND member_b=?
                ORDER BY sent_at DESC,id DESC LIMIT 1', [$a,$b])->fetch();
            $person['preview'] = $last ? mb_strimwidth($last['body'],0,72,'…') : '';
            $person['sent_at'] = (int)($last['sent_at'] ?? 0);
            $person['time'] = $last ? self::messageDate((int)$last['sent_at']) : '';
            $person['unread'] = (int)$this->query('SELECT COUNT(*) FROM club_direct_messages WHERE member_a=? AND member_b=? AND sender_id=? AND read_at IS NULL',
                [$a,$b,$person['id']])->fetchColumn();
        }
        unset($person);
        usort($people, static fn($a,$b)=>($b['sent_at'] <=> $a['sent_at']) ?: strcasecmp($a['name'],$b['name']));
        return $people;
    }

    private static function messageDate(int $us): string
    {
        return (new DateTimeImmutable('@'.intdiv($us,1000000)))->setTimezone(new DateTimeZone('America/New_York'))->format('M j · g:i A T');
    }

    public function thread(array $u, string $other, string $before = ''): array
    {
        $this->available($u);
        $peer = $this->club->community()->peer($u,$other,true);
        [$a,$b] = Community::connectionPair($u['id'],$other);
        $args = [$a,$b];
        $range = '';
        if ($before !== '') {
            if (!preg_match('/\A(\d{1,17}):([a-f0-9]{32})\z/D',$before,$m)) throw new ClubError('Invalid message page.',400);
            $range = ' AND (sent_at<? OR (sent_at=? AND id<?))';
            array_push($args,(int)$m[1],(int)$m[1],$m[2]);
        }
        $rows = $this->query('SELECT id,sender_id,body,sent_at,photo_id FROM club_direct_messages WHERE member_a=? AND member_b=?'
            .$range.' ORDER BY sent_at DESC,id DESC LIMIT '.(self::PAGE_SIZE+1),$args)->fetchAll();
        $older = '';
        if (count($rows)>self::PAGE_SIZE) {
            array_pop($rows);
            $last = end($rows);
            $older = $last['sent_at'].':'.$last['id'];
        }
        $messages = [];
        foreach (array_reverse($rows) as $row) {
            $message=['id'=>$row['id'],'mine'=>$row['sender_id']===$u['id'],'text'=>$row['body'],'time'=>self::messageDate((int)$row['sent_at'])];
            if ($row['photo_id']) {
                try { $message['photo']=$this->club->community()->photoReplyContext($u,$row['photo_id']); }
                catch (ClubError) {} // Deleted, hidden or closed-gallery photos never appear in a conversation.
            }
            $messages[]=$message;
        }
        return ['peer'=>$peer,'messages'=>$messages,'older'=>$older,'latest'=>$rows[0]['id'] ?? ''];
    }

    public function send(array $u, string $other, string $body, string $photo=''): void
    {
        $this->available($u);
        $this->club->community()->peer($u,$other,true);
        $body = trim($body);
        if ($body==='' || !mb_check_encoding($body,'UTF-8') || mb_strlen($body)>1500 || str_contains($body,"\0")) {
            throw new ClubError('Write a message between 1 and 1,500 characters.');
        }
        if ($photo!=='' && $this->club->community()->photoReplyTarget($u,$photo)['uploader_id']!==$other) {
            throw new ClubError('Photo not available for this conversation.',404);
        }
        $this->club->rate('private-message',$u['id'],60,300);
        [$a,$b] = Community::connectionPair($u['id'],$other);
        $id = Club::issueId();
        $sent = (int)(microtime(true)*1000000);
        $activeA=MemberAccess::activeSql('a',time());
        $activeB=MemberAccess::activeSql('b',time());
        if ($u['status']==='pending') {
            // peer() has checked both paid periods, sponsor status and mutual consent.
            $activeA="a.status='pending' AND a.verified_at IS NOT NULL";
            $activeB="b.status='pending' AND b.verified_at IS NOT NULL";
        }
        $result = $this->query("INSERT INTO club_direct_messages (id,member_a,member_b,sender_id,sent_at,body,photo_id)
            SELECT ?,c.member_a,c.member_b,?,?,?,?
            FROM club_connections c JOIN club_users a ON a.id=c.member_a JOIN club_users b ON b.id=c.member_b
            WHERE c.member_a=? AND c.member_b=? AND c.state='accepted' AND $activeA AND $activeB",
            [$id,$u['id'],$sent,$body,$photo!==''?$photo:null,$a,$b]);
        if (!$result->rowCount()) throw new ClubError('Conversation not available.',404);
    }

    public function markRead(array $u, string $other, string $latest): void
    {
        $this->available($u);
        $this->club->community()->peer($u,$other,true);
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$latest)) return;
        [$a,$b] = Community::connectionPair($u['id'],$other);
        $row = $this->query('SELECT sent_at FROM club_direct_messages WHERE member_a=? AND member_b=? AND id=?',[$a,$b,$latest])->fetch();
        if (!$row) return;
        $this->query('UPDATE club_direct_messages SET read_at=? WHERE member_a=? AND member_b=? AND sender_id=? AND read_at IS NULL
            AND (sent_at<? OR (sent_at=? AND id<=?))', [time(),$a,$b,$other,$row['sent_at'],$row['sent_at'],$latest]);
    }
}
