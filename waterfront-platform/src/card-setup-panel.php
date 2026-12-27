<?php declare(strict_types=1);
$endpoint=MembershipBilling::paymentUrl().($renewalSetup?'':'?section=cards');
?>
<section class="wf-embedded-payment">
    <form method="post" action="<?= h($endpoint) ?>" id="wf-card-setup" data-wf-card
        data-provider="stripe" data-key="<?= h($profileCardProvider['key']) ?>" data-setup="<?= $renewalSetup?'renewal':'card' ?>">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="<?= $renewalSetup?'subscription-card-prepare':'card-add' ?>">
        <?php if ($renewalSetup): ?>
            <input type="hidden" name="enrollment" value="<?= h($subscription['id']) ?>">
        <?php endif; ?>
        <button type="button" data-wf-card-open aria-expanded="false" aria-controls="wf-card-body" disabled>
            <?= $renewalSetup?'Add a card for renewal':'Add card' ?>
        </button>
        <div id="wf-card-body" hidden>
            <div class="wf-card-heading">
                <h4><?= $renewalSetup?'Renewal card':'Add a card' ?></h4>
                <button type="button" data-wf-card-close aria-label="Close card form">×</button>
            </div>
            <div class="wf-card-fields" role="group" aria-label="Card information" data-wf-card-fields></div>
            <?php if (!$renewalSetup): ?>
                <label class="choice"><input type="checkbox" name="save_card" value="1" required>
                    Save my card for future payments.</label>
                <label class="choice"><input type="checkbox" name="phone_consent" value="1">
                    Allow Waterfront to charge this card when I call and approve the amount for my membership.</label>
                <label class="choice"><input type="checkbox" name="renewal_consent" value="1">
                    Allow this card for automatic renewal, including as a backup.</label>
            <?php else: ?>
                <p class="wf-card-help">Use this card for your <?= h($subscription['interval_unit']==='month'?'monthly':'annual') ?> renewal of <?= h(MembershipBilling::dollars((int)$subscription['amount_cents'])) ?>.</p>
            <?php endif; ?>
            <button type="submit" data-wf-card-submit disabled><?= $renewalSetup?'Save card and confirm renewal':'Save card' ?></button>
            <p class="wf-card-provider">Secured by Stripe</p>
        </div>
        <p class="wf-card-status" role="status" aria-live="polite" aria-atomic="true" data-wf-card-status></p>
    </form>
</section>
