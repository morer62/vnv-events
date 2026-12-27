<?php declare(strict_types=1);
$cardAmount = MembershipBilling::dollars($paymentAmount);
$cardProviderName = $cardProvider['type']==='stripe' ? 'Stripe' : 'Square';
?>
<div class="wf-billing-next wf-embedded-payment">
    <form method="post" action="<?= h(MembershipBilling::paymentUrl()) ?>" id="wf-payment-form" data-wf-card
          data-provider="<?= h($cardProvider['type']) ?>" data-key="<?= h($cardProvider['key']) ?>"
          data-location="<?= h($cardProvider['location'] ?? '') ?>" data-environment="<?= h($cardProvider['environment']) ?>"
          data-amount="<?= h(number_format($paymentAmount/100,2,'.','')) ?>"
          data-test="<?= $annualGate['sandbox']?'1':'0' ?>">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="annual-card-prepare">
        <input type="hidden" name="offer" value="<?= h($annualDirect['id']) ?>">
        <input type="hidden" name="interval" value="<?= h($interval) ?>">
        <input type="hidden" name="environment" value="<?= h($cardProvider['environment']) ?>">
        <button type="button" data-wf-card-open aria-expanded="false" aria-controls="wf-card-body" disabled>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h5"/></svg>
            <?= h($payLabel) ?>
        </button>
        <div id="wf-card-body" hidden>
            <div class="wf-card-heading">
                <h4>Card details</h4>
                <button type="button" data-wf-card-close aria-label="Close card form">×</button>
            </div>
            <?php if ($cardProvider['type']==='stripe' && !empty($savedCards)): ?>
                <label>Payment method
                    <select name="saved_method">
                        <?php foreach ($savedCards as $saved): ?>
                        <option value="<?= h($saved['id']) ?>"><?= h(ucfirst($saved['brand']).' •••• '.$saved['last4']) ?><?= $saved['is_default']?' · Default':'' ?></option>
                        <?php endforeach; ?>
                        <option value="">Use a different card</option>
                    </select>
                </label>
            <?php endif; ?>
            <div class="wf-card-fields" role="group" aria-label="Card information" data-wf-card-fields></div>
            <p class="wf-card-help"><?= $annualGate['sandbox'] ? 'Use a test card only.' : 'Your access starts after the club team reviews your payment.' ?></p>
            <button type="submit" data-wf-card-submit disabled><?= $annualGate['sandbox']?'Test payment':'Pay now' ?> · <?= h($cardAmount) ?> USD</button>
            <p class="wf-card-provider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                Secured by <?= h($cardProviderName) ?>
            </p>
        </div>
        <p class="wf-card-status" role="status" aria-live="polite" aria-atomic="true" data-wf-card-status></p>
        <noscript>Enable JavaScript and reload this page to use the secure card form.</noscript>
    </form>
</div>
