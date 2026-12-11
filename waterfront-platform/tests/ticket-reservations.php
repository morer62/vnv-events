<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
$_ENV['WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED']='0';
$schema = file_get_contents(dirname(__DIR__).'/database/schema.sql');
$dsn = getenv('WATERFRONT_QA_MYSQL_DSN');
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
if ($dsn !== false && $dsn !== '') {
    if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=[1-9][0-9]{3,4};dbname=waterfront_qa_[a-f0-9]{12}\z/', $dsn)) {
        throw new RuntimeException('Use a disposable local Waterfront database.');
    }
    $db=new PDO($dsn,'root','',$options);
    $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    if (($argv[1] ?? '') === '--race-worker') {
        if (count($argv) !== 6) exit(3);
        try {
            (new TicketReservations($db))->hold(['id'=>$argv[2]],$argv[3],$argv[4],$argv[5]);
            exit(0);
        } catch (ClubError $e) {
            exit($e->status===409 && str_contains($e->getMessage(),'No seats') ? 2 : 3);
        }
    }
    if ($db->query('SHOW TABLES')->fetchColumn() !== false) throw new RuntimeException('QA database must be empty.');
    foreach(explode(';',preg_replace('/^[ \t]*--[^\r\n]*\r?$/m','',$schema)) as $statement) {
        if (trim($statement)) $db->exec($statement . ' ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
} else {
    $db = new PDO('sqlite::memory:', options:$options);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec($schema);
}
$club = new Club($db, static function (): void { throw new RuntimeException('No mail expected.'); });
$tickets = new TicketReservations($db);
$n = 0;
$assert = static function (bool $ok, string $label) use (&$n): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$label);
    $n++;
    echo 'PASS ', $label, PHP_EOL;
};
$deny = static function (Closure $op, int $status, string $label) use ($assert): void {
    try { $op(); } catch (ClubError $e) { $assert($e->status===$status,$label); return; }
    $assert(false,$label);
};
$sql=static function (string $sql,array $args=[]) use ($db): PDOStatement {
    $stmt=$db->prepare($sql); $stmt->execute($args); return $stmt;
};
$user = static function (string $tag, string $role='member', string $status='active') use ($sql): array {
    $id=Club::issueId();
    $sql('INSERT INTO club_users (id,email,name,password_hash,role,status,verified_at,created_at,terms_version,terms_at)
        VALUES (?,?,?,?,?,?,?,?,?,?)', [$id,$tag.'@example.test',$tag,'not-a-valid-authentication-hash',$role,$status,time(),time(),Club::TERMS,time()]);
    return ['id'=>$id,'role'=>$role,'status'=>$status];
};
$event = static function (int $capacity, string $method='tickets') use ($sql): string {
    $id=Club::issueId();
    $sql("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
        VALUES (?,'QA ticket reservation','QA only','solo','QA only',?,?,?,?,'published',?)",
        [$id,time()+4000,time()+7600,time()+3900,$capacity,$method]);
    return $id;
};
$tier = static function (string $event,int $inventory,int $stageOffset=0) use ($sql): array {
    $type=Club::issueId(); $stage=Club::issueId();
    $sql("INSERT INTO club_event_ticket_types (id,experience_id,name,description,price_cents) VALUES (?,?,'Custom QA tier','QA',3555)", [$type,$event]);
    $sql("INSERT INTO club_event_ticket_stages (id,experience_id,name,starts_at,ends_at,discount_percent) VALUES (?,?,'Early QA',?,?,10)",
        [$stage,$event,time()-100+$stageOffset,time()+3600+$stageOffset]);
    $sql('INSERT INTO club_event_ticket_inventory (ticket_type_id,stage_id,quantity) VALUES (?,?,?)', [$type,$stage,$inventory]);
    return [$type,$stage];
};

$a=$user('A'); $b=$user('B'); $c=$user('C'); $admin=$user('Admin','admin'); $pending=$user('Pending','member','pending');
$e=$event(2); [$t,$s]=$tier($e,1); [$t2,$s2]=$tier($e,2); [$lateType,$lateStage]=$tier($e,1,200);
$other=$event(3); [$otherType,$otherStage]=$tier($other,5);
$deny(fn()=>$tickets->hold($pending,$e,$t,$s),403,'pending Level 5 cannot hold a seat');
$deny(fn()=>$tickets->hold($admin,$e,$t,$s),403,'only active verified members hold seats');
$deny(fn()=>$tickets->hold($a,$e,$t,$otherStage),404,'stage must belong to this event');
$deny(fn()=>$tickets->hold($a,$e,$lateType,$lateStage),404,'unopened stages cannot sell');
$hold=$tickets->hold($a,$e,$t,$s);
$assert($hold['state']==='held' && (int)$hold['amount_cents']===3200,'hold locks server price and rounds the stage discount in cents');
$assert($tickets->hold($a,$e,$t,$s)['id']===$hold['id'],'retry reuses the same hold');
$deny(fn()=>$tickets->hold($a,$e,$t2,$s2),409,'one member cannot hold multiple tiers for the same event');
$deny(fn()=>$tickets->hold($b,$e,$t,$s),409,'another member cannot take the last seat in this tier');
$deny(fn()=>$tickets->beginCheckout($b,$hold['id']),404,'checkout belongs only to its hold owner');
$sql('UPDATE club_event_ticket_holds SET expires_at=? WHERE id=?',[time()-1,$hold['id']]);
$deny(fn()=>$tickets->beginCheckout($a,$hold['id']),409,'an untouched expired hold cannot start checkout');
$hold=$tickets->hold($b,$e,$t,$s);
$id=$hold['id'];
$assert($tickets->beginCheckout($b,$id)['state']==='checkout_pending','provider handoff locks the seat durably');
$assert($tickets->beginCheckout($b,$id)['id']===$id,'provider handoff can retry with the same idempotency key');
$sql('UPDATE club_event_ticket_holds SET expires_at=? WHERE id=?',[time()-1,$id]);
$deny(fn()=>$tickets->hold($a,$e,$t,$s),409,'a pending provider checkout never releases solely on the local clock');
$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','open',3200,'usd');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_wrong','expired',3200,'usd'),409,'unrelated provider session cannot release the hold');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',100,'usd','pi_test_short'),409,'wrong paid amount never issues admission');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',3200,'eur','pi_test_wrong_currency'),409,'wrong currency never issues admission');
$assert((int)$db->query('SELECT COUNT(*) FROM club_reservations')->fetchColumn()===0,'no admission before payment verification');
$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','expired',3200,'usd');
$assert($tickets->recordVerifiedCheckout($id,'cs_test_ticket1','expired',3200,'usd')['state']==='released','verified expiry releases the hold and is replay safe');
$deny(fn()=>$tickets->recordVerifiedCheckout($id,'cs_test_ticket1','paid',3200,'usd','pi_test_too_late'),409,'inconsistent late payment is held for manual review');
$paid=$tickets->hold($a,$e,$t,$s); $tickets->beginCheckout($a,$paid['id']);
$receipt=$tickets->recordVerifiedCheckout($paid['id'],'cs_test_ticket2','paid',3200,'usd','pi_test_ticket2');
$assert($receipt['state']==='confirmed' && $receipt['reservation_id'] && count($club->roster($admin,$e))===1,'verified payment creates one admission in the existing roster');
$assert($tickets->recordVerifiedCheckout($paid['id'],'cs_test_ticket2','paid',3200,'usd','pi_test_ticket2')['reservation_id']===$receipt['reservation_id']
    && count($club->roster($admin,$e))===1,'duplicate payment delivery creates no second admission');
$deny(fn()=>$club->cancel($a,$e),409,'free RSVP cancellation cannot cancel a paid admission');
$deny(fn()=>$club->publishExperience($admin,$e,false),409,'free event workflow cannot cancel a ticketed event');
$deny(fn()=>$tickets->hold($a,$e,$t2,$s2),409,'an existing confirmed admission cannot be purchased twice');
$tickets->hold($b,$e,$t2,$s2);
$deny(fn()=>$tickets->hold($c,$e,$t2,$s2),409,'overall event capacity applies across different tiers');
$free=$event(1,'free'); [$ft,$fs]=$tier($free,1);
$deny(fn()=>$tickets->hold($c,$free,$ft,$fs),409,'ticket holds are unavailable for free RSVP events');
$assert($club->reserve($c,$free)==='confirmed','existing free RSVP still works');
if ($dsn !== false && $dsn !== '') {
    $race=$event(1); [$rt,$rs]=$tier($race,1);
    $workers=[];
    try {
        $db->beginTransaction();
        $sql('UPDATE club_experiences SET capacity=capacity WHERE id=?', [$race]);
        foreach ([$a,$b] as $person) {
            $process=proc_open([PHP_BINARY,__FILE__,'--race-worker',$person['id'],$race,$rt,$rs],
                [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            if (!is_resource($process)) throw new RuntimeException('Could not launch a QA reservation worker.');
            $workers[]=[$process,$pipes];
        }
    } finally {
        if ($db->inTransaction()) $db->commit();
    }
    $exits=[];
    foreach ($workers as [$process,$pipes]) {
        foreach ($pipes as $pipe) fclose($pipe);
        $exits[]=proc_close($process);
    }
    sort($exits);
    $assert($exits===[0,2] && (int)$sql('SELECT COUNT(*) FROM club_event_ticket_holds WHERE experience_id=?',[$race])->fetchColumn()===1,
        'two independent MySQL connections competing for the last seat create only one hold');
}
echo $n, ' ticket reservation checks passed. Provider evidence was simulated; no payment was attempted.', PHP_EOL;
