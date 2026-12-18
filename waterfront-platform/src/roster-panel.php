<?php if (!empty($hostRoster)): ?>
<p><a href="?view=hosted-experiences">Back to hosted experiences</a></p>
<?php endif; ?>
<?php if ($rosterContext): $rEvent=$rosterContext['event']; $arrivals=$rosterContext['arrivals'];
$checkedIn=count(array_filter($arrivals,static fn($row)=>!empty($row['checked_in_at']))); ?>
<section class="<?= !empty($embeddedRoster)?'wf-event-full':'wf-block' ?>" id="roster-results" aria-labelledby="roster-title">
<header class="wf-roster-heading"><div><p class="kicker">Check-in roster</p><h2 id="roster-title"><?= h($rEvent['title']) ?></h2>
<p><?= h(eastern($rEvent['starts_at'])) ?> · <?= h($rEvent['location']) ?></p>
</div><p class="wf-roster-count"><strong><?= count($arrivals) ?> confirmed</strong> <span aria-hidden="true">·</span> <?= $checkedIn ?> checked in</p></header>
<p class="wf-roster-state" data-state="<?= h($rosterContext['state']) ?>"><?= match($rosterContext['state']) {
    'scheduled'=>'Check-in opens '.h(eastern($rosterContext['opens_at'])).' (Eastern Time).',
    'open'=>'Check-in is open until '.h(eastern($rEvent['ends_at'])).' (Eastern Time).',
    'closed'=>'Check-in is closed. The roster is available for review.',
    default=>'Check-in is not available for this experience.',
} ?></p>
<?php if (!$arrivals): ?><p>No reservations are confirmed yet.</p>
<?php else: ?><div class="wf-table-wrap" role="region" aria-label="Confirmed guests" tabindex="0">
<table class="wf-user-table wf-roster-table" role="table"><thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Guest</th><th scope="col" role="columnheader">Reservation</th><th scope="col" role="columnheader">Arrival</th></tr></thead><tbody role="rowgroup">
<?php foreach ($arrivals as $row): ?><tr role="row"><td role="cell" class="wf-roster-guest"><?= h($row['name']) ?></td><td role="cell" class="wf-roster-reference"><span class="wf-roster-inline-label" aria-hidden="true">Reservation</span><code><?= h($row['id']) ?></code><?php if ($row['ticket_type']): ?><br><?= h($row['ticket_type']) ?> · Complimentary<?php endif; ?></td>
<td role="cell" class="wf-roster-action"><?php if ($row['checked_in_at']): ?><span class="wf-user-badge is-active">Arrival recorded</span>
<?php elseif ($rosterContext['state']==='open'): startForm('check-in',['experience'=>$rEvent['id'],'reservation'=>$row['id']]); button('Check in');
else: ?><span class="wf-user-badge is-pending">Not checked in</span><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php if ($rosterContext['waiting']): ?>
<details class="wf-invite-panel"><summary>Waitlist and pending invitations (<?= count($rosterContext['waiting']) ?>)</summary>
<ul><?php foreach ($rosterContext['waiting'] as $row): ?><li><?= h($row['name']) ?> · <?= $row['status']==='waitlist'?'Waitlisted':'Invited · awaiting response' ?></li><?php endforeach; ?></ul>
</details><?php endif; ?>
<?php if ($rosterContext['organizer_requests']): ?>
<section aria-labelledby="organizer-requests-title">
    <h3 id="organizer-requests-title">Awaiting organizer confirmation</h3>
    <p>Confirm only after checking the booking or arrangement with the guest. Waterfront does not verify the payment.</p>
    <div class="wf-table-wrap" role="region" aria-label="Organizer confirmation requests" tabindex="0">
    <table class="wf-user-table wf-roster-table" role="table"><thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Guest</th><th scope="col" role="columnheader">Request reference</th><th scope="col" role="columnheader">Action</th></tr></thead><tbody role="rowgroup">
    <?php foreach ($rosterContext['organizer_requests'] as $row): ?>
    <tr role="row"><td role="cell" class="wf-roster-guest"><?= h($row['name']) ?></td><td role="cell" class="wf-roster-reference"><span class="wf-roster-inline-label" aria-hidden="true">Request reference</span><code><?= h($row['id']) ?></code></td><td role="cell" class="wf-roster-action">
    <?php if ($rEvent['status']==='published' && time()<(int)$rEvent['ends_at']):
        startForm('confirm-organizer-guest',['experience'=>$rEvent['id'],'reservation'=>$row['id']]); button('Confirm attendance');
    else: ?>Closed<?php endif; ?>
    </td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
</section>
<?php endif; ?>
