<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/src/bootstrap.php';
if (setting('WATERFRONT_TICKET_SANDBOX_WEBHOOK_ENABLED','0')!=='1') {
    fwrite(STDERR,"Waterfront ticket sandbox intake and worker are disabled.\n");
    exit(1);
}
try {
    $db=connectClub();
    $inbox=new TicketWebhookInbox($db,setting('WATERFRONT_TICKET_SANDBOX_ACCOUNT'));
    if (($argv[1] ?? '')==='review' && count($argv)===2) {
        echo json_encode($inbox->reviewQueue(),JSON_THROW_ON_ERROR),PHP_EOL;
        exit(0);
    }
    if (($argv[1] ?? '')==='retry' && count($argv)===3) {
        $queued=$inbox->retryReviewed($argv[2]);
        echo $queued?"Ticket sandbox event queued again.\n":"No review event matched.\n";
        exit($queued?0:1);
    }
    $isManual=($argv[1] ?? '')==='reconcile' && count($argv)===4;
    if (count($argv)!==1 && !$isManual) {
        fwrite(STDERR,"Usage: ticket-sandbox-worker.php [review | retry <event-id> | reconcile <hold-id> <session-id>]\n");
        exit(1);
    }
    $checkout=new SandboxTicketCheckout(new TicketReservations($db),new StripeSandboxTicketGateway(setting('WATERFRONT_TICKET_SANDBOX_STRIPE_KEY')));
    if ($isManual) {
        $result=$checkout->reconcile($argv[2],$argv[3],setting('WATERFRONT_TICKET_SANDBOX_ACCOUNT'));
        echo json_encode(['state'=>$result['state'],'refunded_cents'=>(int)$result['refunded_cents']],JSON_THROW_ON_ERROR),PHP_EOL;
        exit(0);
    }
    $result=$inbox->process($checkout);
    echo json_encode($result,JSON_THROW_ON_ERROR),PHP_EOL;
    exit($result['review']>0?2:0);
} catch (Throwable $err) {
    fwrite(STDERR,'Waterfront ticket sandbox worker failed ('.get_class($err).").\n");
    exit(1);
}
