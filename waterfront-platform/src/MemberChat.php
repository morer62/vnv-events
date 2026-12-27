<?php
declare(strict_types=1);

/** Waterfront adapter for the VNV Messages Hub. Both directions share one accepted connection. */
final class MemberChat
{
    private const PAGE_SIZE = 40;

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function install(PDO $db): void
    {
        $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
        $columns=$db->query($mysql?'SHOW COLUMNS FROM club_direct_messages':'PRAGMA table_info(club_direct_messages)')
            ->fetchAll(PDO::FETCH_COLUMN,$mysql?0:1);
        if (!in_array('experience_id',$columns,true)) {
            $db->exec('ALTER TABLE club_direct_messages ADD COLUMN experience_id CHAR(32) NULL');
        }
    }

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
        $connections=$this->club->community()->connections($u,false);
        $people=array_merge($connections['accepted'],$connections['incoming'],$connections['outgoing']);
        $companies=array_column($this->club->sponsors()->directory($u),'organization','user_id');
        foreach ($people as &$person) {
            $person['company']=$companies[$person['id']]??'';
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

    private function threadPeer(array $u,string $other): array
    {
        $peer=$this->club->community()->peer($u,$other);
        if ($peer['relation']==='accepted') return $peer;
        [$a,$b]=Community::connectionPair($u['id'],$other);
        if (!$this->query('SELECT 1 FROM club_direct_messages WHERE member_a=? AND member_b=? LIMIT 1',[$a,$b])->fetchColumn()) {
            throw new ClubError('Conversation not available.',404);
        }
        return $peer;
    }

    public function thread(array $u, string $other, string $before = '', string $experience = ''): array
    {
        $this->available($u);
        $peer = $experience === '' ? $this->threadPeer($u,$other) : $this->hostForQuestion($u,$experience,$other);
        [$a,$b] = Community::connectionPair($u['id'],$other);
        $args = [$a,$b];
        $range = '';
        if ($before !== '') {
            if (!preg_match('/\A(\d{1,17}):([a-f0-9]{32})\z/D',$before,$m)) throw new ClubError('Invalid message page.',400);
            $range = ' AND (sent_at<? OR (sent_at=? AND id<?))';
            array_push($args,(int)$m[1],(int)$m[1],$m[2]);
        }
        $rows = $this->query("SELECT id,sender_id,body,sent_at,photo_id,experience_id,
            (SELECT e.title FROM club_experiences e JOIN club_experience_hosts h ON h.experience_id=e.id
             WHERE e.id=m.experience_id AND e.status='published' AND h.review_state='approved'
               AND h.user_id=CASE WHEN m.sender_id=m.member_a THEN m.member_b ELSE m.member_a END) AS event_title
            FROM club_direct_messages m WHERE member_a=? AND member_b=?"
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
            } elseif ($row['event_title']) {
                $message['experience']=['id'=>$row['experience_id'],'title'=>$row['event_title']];
            }
            $messages[]=$message;
        }
        return ['peer'=>$peer,'messages'=>$messages,'older'=>$older,'latest'=>$rows[0]['id'] ?? ''];
    }

    private function hostForQuestion(array $u,string $experience,string $other): array
    {
        $peer=$this->club->experienceHostPeer($u,$experience);
        if (!$peer || $peer['relation']==='incoming' || ($other!=='' && $peer['id']!==$other)) {
            throw new ClubError('The host is not available for this question.',403);
        }
        return $peer;
    }

    /** An initial question is visible in Messages while the host decides whether to connect. */
    public function askHost(array $u,string $experience,string $question,string $expectedHost=''): string
    {
        $this->available($u);
        $peer=$this->hostForQuestion($u,$experience,$expectedHost);
        if (trim($question)==='') throw new ClubError('Enter your question.');
        $other=$peer['id'];
        if ($peer['relation']==='accepted') {
            $this->write($u,$other,$question,'',false,$experience);
            return $other;
        }
        $this->db->beginTransaction();
        try {
            if ($peer['relation']==='available') $this->club->community()->requestConnection($u,$other,true,true);
            $this->write($u,$other,$question,'',true,$experience);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $other;
    }

    public function send(array $u, string $other, string $body, string $photo='', string $experience=''): void
    {
        if ($experience!=='') {
            if ($photo!=='') throw new ClubError('Choose a single message reference.',400);
            $this->askHost($u,$experience,$body,$other);
            return;
        }
        $this->available($u);
        $this->club->community()->peer($u,$other,true);
        $this->write($u,$other,$body,$photo,false);
    }

    private function write(array $u,string $other,string $body,string $photo,bool $firstQuestion,string $experience=''): void
    {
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
        $condition=$firstQuestion ? "c.state='pending' AND c.requester_id=?" : "c.state='accepted'";
        $args=[$id,$u['id'],$sent,$body,$photo!==''?$photo:null,$experience!==''?$experience:null,$a,$b];
        if ($firstQuestion) {
            // Serialize the first question on its existing connection, including retries.
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
            $pending=$this->query("SELECT 1 FROM club_connections WHERE member_a=? AND member_b=? AND requester_id=? AND state='pending'".$lock,
                [$a,$b,$u['id']])->fetchColumn();
            if (!$pending || $this->query("SELECT 1 FROM club_direct_messages WHERE member_a=? AND member_b=? LIMIT 1".$lock,[$a,$b])->fetchColumn()) {
                throw new ClubError('Check your existing conversation in Messages.',409);
            }
            $args[]=$u['id'];
        }
        $result = $this->query("INSERT INTO club_direct_messages (id,member_a,member_b,sender_id,sent_at,body,photo_id,experience_id)
            SELECT ?,c.member_a,c.member_b,?,?,?,?,?
            FROM club_connections c JOIN club_users a ON a.id=c.member_a JOIN club_users b ON b.id=c.member_b
            WHERE c.member_a=? AND c.member_b=? AND $condition AND $activeA AND $activeB",$args);
        if (!$result->rowCount()) throw new ClubError($firstQuestion?'Your question is already in Messages.':'Conversation not available.',409);
    }

    public function markRead(array $u, string $other, string $latest): void
    {
        $this->available($u);
        $this->threadPeer($u,$other);
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$latest)) return;
        [$a,$b] = Community::connectionPair($u['id'],$other);
        $row = $this->query('SELECT sent_at FROM club_direct_messages WHERE member_a=? AND member_b=? AND id=?',[$a,$b,$latest])->fetch();
        if (!$row) return;
        $this->query('UPDATE club_direct_messages SET read_at=? WHERE member_a=? AND member_b=? AND sender_id=? AND read_at IS NULL
            AND (sent_at<? OR (sent_at=? AND id<=?))', [time(),$a,$b,$other,$row['sent_at'],$row['sent_at'],$latest]);
    }
}
