<div class="wf-payment-notice"><strong>Membership payments: <?= $annualGate['open']?'Open':'Closed' ?></strong>
    <?php if ($annualGate['opens_at'] && ($annualGate['opens_at'] > time() || $annualGate['open'])): ?>
        <p><?= $annualGate['open'] ? 'Opening date:' : ($annualGate['scheduled'] ? 'Scheduled opening:' : 'Planned opening:') ?>
            <time datetime="<?= h(gmdate(DATE_ATOM,$annualGate['opens_at'])) ?>"><?= h(MembershipBilling::date($annualGate['opens_at'])) ?></time></p>
    <?php elseif ($annualGate['opens_at']): ?>
        <p>Checkout is not available yet. Check this page for updates.</p>
    <?php else: ?><p>The opening date and time will be announced here.</p><?php endif; ?>
</div>
