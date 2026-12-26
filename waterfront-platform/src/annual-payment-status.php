<?php declare(strict_types=1); ?>
<?php if (in_array($annualGate['status'],['paused','unavailable'],true)): ?>
<div class="wf-billing-notice" data-state="<?= h($annualGate['status']) ?>">
    <p>Online checkout is temporarily unavailable. Your approval and price have not changed.</p>
</div>
<?php endif; ?>
