<?php declare(strict_types=1);
$sources=[];
foreach ($club->previousGuests($u,$rEvent['id']) as $guest) {
    $sources[$guest['source_id']][]=$guest;
}
?>
<section id="invite-guests" class="wf-invite-panel">
    <h3>Invite returning guests</h3>
    <?php if ($rosterContext['host_invited']): ?>
    <details><summary>Invited · awaiting response (<?= count($rosterContext['host_invited']) ?>)</summary>
        <ul><?php foreach ($rosterContext['host_invited'] as $guest): ?><li><?= h($guest['name']) ?></li><?php endforeach; ?></ul>
    </details>
    <?php endif; ?>
    <?php if (!$sources): ?><p>No other guests are available to invite.</p>
    <?php else: ?>
    <p>Choose an earlier experience and select up to 50 guests. They’ll receive an invitation in the club and can decide whether to join.</p>
    <?php foreach ($sources as $source=>$guests): ?>
    <details>
        <summary><?= h($guests[0]['title']) ?> · <?= h(ExperienceCalendar::localDate($guests[0]['starts_at'])) ?> (<?= count($guests) ?>)</summary>
        <?php startForm('invite-previous-guests',['experience'=>$rEvent['id'],'source'=>$source]); ?>
        <div class="wf-guest-options">
            <?php foreach ($guests as $guest): ?>
            <label class="choice"><input type="checkbox" name="guests[]" value="<?= h($guest['user_id']) ?>">
                <?= h($guest['name']) ?><?= $guest['checked_in_at']?' · Attended':'' ?>
            </label>
            <?php endforeach; ?>
        </div>
        <?php button('Send invitations'); ?>
    </details>
    <?php endforeach; ?>
    <?php endif; ?>
</section>
