<?php declare(strict_types=1); ?>
<?php if (in_array($annualGate['status'],['scheduled','unscheduled','paused','unavailable'],true)): ?>
<div class="wf-billing-notice" data-state="<?= h($annualGate['status']) ?>">
    <?php if ($annualGate['status']==='scheduled'): ?>
        <strong>Scheduled opening</strong>
        <p><time datetime="<?= h(gmdate(DATE_ATOM,$annualGate['opens_at'])) ?>"><?= h(MembershipBilling::date($annualGate['opens_at'])) ?></time></p>
    <?php elseif ($annualGate['status']==='unscheduled'): ?>
        <p>We’ll post the opening date and time here once it’s set.</p>
    <?php else: ?>
        <p>Online checkout is temporarily unavailable. Your approval and price have not changed.</p>
    <?php endif; ?>
</div>
<?php endif; ?>
