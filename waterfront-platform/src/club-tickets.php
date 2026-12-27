<?php declare(strict_types=1);
$eventId=inputText($_GET,'experience');
$event=array_column($home['experiences'],null,'id')[$eventId] ?? null;
$selected=null;
if ($event && $event['method']==='paid' && $event['club_event'] && $profileCardProvider) {
    $options=$club->ticketSales()->options($u,$event);
    foreach ($options['rows'] as $tier) {
        if ($tier['open'] && $tier['ticket_type_id']===inputText($_GET,'ticket_type') && $tier['stage_id']===inputText($_GET,'stage')) {
            $selected=$tier;
            break;
        }
    }
}
?>
<section class="wf-panel-page wf-operations-page">
<?php if ($selected): ?>
    <?php panelPageIntro('Waterfront · Club event','Your ticket','ticket',$event['title'],
        ['url'=>'?view=experiences&details='.$eventId.'#discover-details','label'=>'Back to event']); ?>
    <article class="wf-club-event-details wf-ticket-checkout">
        <p class="kicker"><?= h(ucfirst($selected['category']).' · '.$selected['stage']) ?></p>
        <h2><?= h($selected['name']) ?></h2>
        <p><?= h(eastern($event['starts_at'])) ?> · <?= h($event['location']) ?></p>
        <p><?= h($selected['description']) ?></p>
        <strong><?= h(MembershipBilling::dollars($selected['amount_cents'])) ?> USD · One admission</strong>
        <?php
        $ticketOrder=['experience'=>$eventId,'ticket_type'=>$selected['ticket_type_id'],'stage'=>$selected['stage_id'],
            'amount_cents'=>$selected['amount_cents'],'provider_id'=>$profileCardProvider['id']];
        $cardProvider=$profileCardProvider;
        $paymentAmount=$selected['amount_cents'];
        $payLabel='Pay by card';
        require __DIR__.'/embedded-payment-panel.php';
        ?>
    </article>
<?php else: ?>
    <?php panelPageIntro('The Waterfront Mom Club','My Tickets','ticket','Your club admissions and payment receipts.',
        ['url'=>'?view=experiences&club=1','label'=>'Explore club events']); ?>
    <?php if ($eventId!=='' && !isset(array_column($home['tickets'],null,'experience_id')[$eventId])): ?>
        <p>This selection is unavailable. <a href="?view=experiences&amp;details=<?= h($eventId) ?>#discover-details">Review the event</a></p>
    <?php endif; ?>
    <?php if (!$home['tickets']): ?><article class="wf-block"><h2>No tickets yet</h2><p>Your tickets will appear here after payment.</p></article><?php endif; ?>
    <div class="wf-club-events-grid">
    <?php foreach ($home['tickets'] as $ticket): ?>
        <article class="wf-club-event-card wf-club-pick" id="ticket-<?= h($ticket['id']) ?>">
            <p class="kicker"><?= h(ucfirst($ticket['ticket_category']).' · '.$ticket['stage']) ?></p>
            <h2><?= h($ticket['title']) ?></h2>
            <strong><?= h($ticket['ticket_type']) ?> · <?= h(MembershipBilling::dollars((int)$ticket['amount_cents'])) ?> USD</strong>
            <p><?= h(eastern($ticket['starts_at'])) ?> · <?= h($ticket['location']) ?></p>
            <p><?= $ticket['checked_in_at']?'Checked in':($ticket['ends_at']<=time()?'Past event':'Confirmed') ?> · Paid <?= h(profileDate((int)$ticket['verified_at'])) ?></p>
            <small>Admission reference</small><code><?= h($ticket['id']) ?></code>
            <div class="wf-club-event-actions">
                <?php if ($ticket['ends_at']>time() && $home['club_chat']): ?>
                    <a href="?view=experiences&amp;details=<?= h($ticket['experience_id']) ?>#discover-details">Event details</a>
                    <a href="?view=club-chat&amp;experience=<?= h($ticket['experience_id']) ?>">Message the club</a>
                <?php endif; ?>
                <?php if ($home['billing_access']): ?><a href="<?= h(MembershipBilling::paymentUrl()) ?>?section=history">Payment History</a><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
