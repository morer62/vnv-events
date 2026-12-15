<p>Open an experience to review confirmed guests and record their arrival during the check-in window.</p>
<?php if (!empty($hostRoster)): ?>
<p><a href="?view=hosted-experiences">Back to hosted experiences</a></p>
<?php elseif (!$staffEvents && !$rosterContext): ?>
<article class="wf-block"><h2>No experiences available for check-in</h2>
<p><?= $admin?'Create or publish an experience to get started.':'Your assigned experiences will appear here.' ?></p>
<a class="button wf-secondary" href="?view=operations&amp;section=events"><?= $admin?'Manage experiences':'View assigned experiences' ?></a></article>
<?php else: ?>
<form method="get" action="index.php#roster-results" class="wf-toolbar"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="roster">
<label for="wf-roster">Experience</label><select name="event" id="wf-roster" required><option value="">Choose an experience</option>
<?php $choices=array_column($staffEvents,null,'id');
if ($rosterContext) $choices[$rosterContext['event']['id']] ??= $rosterContext['event'];
foreach ($choices as $choice): ?><option value="<?= h($choice['id']) ?>"<?= ($event??'')===$choice['id']?' selected':'' ?>><?= h($choice['title']) ?></option><?php endforeach; ?>
</select><button>Open roster</button></form>
<?php endif; ?>
<?php if ($rosterContext): $rEvent=$rosterContext['event']; $arrivals=$rosterContext['arrivals']; ?>
<section class="wf-block" id="roster-results" aria-labelledby="roster-title">
<p class="kicker">Check-in roster</p><h2 id="roster-title"><?= h($rEvent['title']) ?></h2>
<p><?= h(eastern($rEvent['starts_at'])) ?> · <?= h($rEvent['location']) ?></p>
<p><strong><?= count($arrivals) ?> confirmed · <?= count(array_filter($arrivals,static fn($row)=>!empty($row['checked_in_at']))) ?> checked in</strong></p>
<p><?= match($rosterContext['state']) {
    'scheduled'=>'Check-in opens '.h(eastern($rosterContext['opens_at'])).' (Eastern Time).',
    'open'=>'Check-in is open until '.h(eastern($rEvent['ends_at'])).' (Eastern Time).',
    'closed'=>'Check-in is closed. The roster is available for review.',
    default=>'Check-in is not available for this experience.',
} ?></p>
<?php if (!$arrivals): ?><p>No reservations are confirmed yet.</p>
<?php else: ?><div class="wf-table-wrap" role="region" aria-label="Confirmed guests" tabindex="0">
<table class="wf-user-table"><thead><tr><th scope="col">Guest</th><th scope="col">Reservation</th><th scope="col">Arrival</th></tr></thead><tbody>
<?php foreach ($arrivals as $row): ?><tr><td data-label="Guest"><?= h($row['name']) ?></td><td data-label="Reservation"><code><?= h($row['id']) ?></code><?php if ($row['ticket_type']): ?><br><?= h($row['ticket_type']) ?> · Complimentary<?php endif; ?></td>
<td data-label="Arrival"><?php if ($row['checked_in_at']): ?>Arrival recorded
<?php elseif ($rosterContext['state']==='open'): startForm('check-in',['experience'=>$rEvent['id'],'reservation'=>$row['id']]); button('Check in');
else: ?>Not checked in<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php if ($rosterContext['waiting']): ?>
<details class="wf-invite-panel"><summary>Waitlist and pending invitations (<?= count($rosterContext['waiting']) ?>)</summary>
<ul><?php foreach ($rosterContext['waiting'] as $row): ?><li><?= h($row['name']) ?> · <?= $row['status']==='waitlist'?'Waitlisted':'Invited · awaiting response' ?></li><?php endforeach; ?></ul>
</details><?php endif; ?>
</section>
<?php endif; ?>
