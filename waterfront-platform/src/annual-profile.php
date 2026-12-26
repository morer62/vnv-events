<?php
declare(strict_types=1);
if (!$onboarding) return;
$annualRates = $annualBilling->configuration();
$statements = $annualStatements;
$currentProgram = $onboarding['program'];
$annualRate = MembershipBilling::rate($annualRates,$currentProgram);
$paymentDue = $annualDirect && !$annualDirect['verified_at'] && !$annualDirect['paid_at'];
$canCheckout = $annualGate['open'] || ($annualGate['sandbox'] && !$annualSandboxConfirmed);
$payLabel = $annualGate['sandbox'] ? 'Make a test payment' : 'Pay annual membership';
$cardProvider = $paymentDue && $canCheckout ? $club->paymentProviders()->annualPublicConfig($u['email']) : null;
$canCheckout = $canCheckout && $cardProvider !== null;
?>
<section class="wf-profile-card wf-annual-profile" id="membership-billing" aria-labelledby="wf-annual-title">
    <p class="kicker"><?= h($currentProgram === 'sponsor' ? 'Vendor / Sponsor' : 'Waterfront membership') ?></p><h2 id="wf-annual-title">My membership</h2>
    <div role="status" aria-live="polite" data-wf-checkout-feedback<?php if ($checkoutRetryAfter !== null): ?> data-wf-retry-after="<?= h($checkoutRetryAfter) ?>"<?php endif; ?>><?php
        if ($checkoutRetryAfter !== null): ?>Try again in about <?= h($checkoutRetryAfter) ?> seconds. You can also reload My Membership after the wait.<?php endif; ?></div>
    <?php if ($paymentDue): ?>
    <section class="wf-billing-card" aria-labelledby="wf-pay-next">
        <div><p class="kicker">Approved membership</p><h3 id="wf-pay-next"><?= h(MembershipBilling::displayConcept($annualDirect['concept'])) ?></h3>
        <p><?= $annualGate['sandbox'] ? 'Test mode · No real charge will be made.' : ($canCheckout ? 'One year of membership. Pay securely here.' : 'No payment is due yet. Your approved price is reserved.') ?></p></div>
        <p class="wf-billing-amount"><?= h(MembershipBilling::dollars((int)$annualDirect['amount_cents'])) ?> <small>USD</small></p>
        <?php if ($annualSandboxConfirmed): ?><div class="wf-billing-notice" role="status"><strong>Test payment confirmed</strong><p>No real payment was recorded and your membership was not activated.</p></div><?php endif; ?>
        <?php if ($canCheckout): ?>
            <?php require __DIR__ . '/embedded-payment-panel.php'; ?>
        <?php elseif ($annualGate['open'] && !$annualSandboxConfirmed): ?>
            <p class="wf-billing-notice">The card form is temporarily unavailable. Your approved price is unchanged.</p>
        <?php endif; ?>
        <?php require __DIR__ . '/annual-payment-status.php'; ?>
    </section>
    <?php else: ?><div class="wf-onboarding-status"><strong><?= h($onboarding['label']) ?></strong>
        <?php if ($u['status']!=='active'): ?><p><?= h($onboarding['next']) ?></p><?php endif; ?></div>
        <?php if ($publishedSponsor && $annualStatus==='requested' && $annualRate!==null): ?>
            <p><?= h(MembershipBilling::dollars($annualRate)) ?> USD per year · Awaiting payment authorization</p>
        <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/profile-access.php'; ?>
    <?php if ($canApply) require __DIR__ . '/application-form.php'; ?>
    <?php if ($currentProgram==='sponsor' && $annualStatus && $home['sponsor_profile'] && $u['status']!=='active'): $org=$home['sponsor_profile']; ?>
        <dl class="wf-profile-facts"><div><dt>Organization</dt><dd><?= h($org['organization']) ?></dd></div>
        <?php if ($annualPath['vendor_title']): ?><div><dt>First experience</dt><dd><?= h($annualPath['vendor_title']) ?></dd></div><?php endif; ?></dl>
    <?php endif; ?>
    <?php if ($currentProgram==='sponsor' && $canApply && $business && $business['categories']): ?>
        <?php if ($needsFirstExperience): ?><a class="wf-row-action" href="?view=hosted-experiences&amp;draft=first#new-host-experience">Add first experience</a><?php endif; ?>
        <?php if (!empty($home['sponsor_drafts']) && !empty($business['first_experience_id'])): ?><a class="wf-row-action" href="?view=hosted-experiences#hosted-table">Your experiences</a><?php endif; ?>
        <a class="wf-row-action" href="#sponsor-services">My services</a>
    <?php endif; ?>
    <?php if ($statements): ?>
        <?php $collapseStatements=$u['status']==='active' && !$paymentDue; ?>
        <?php if ($collapseStatements): ?><details class="wf-profile-editor"><summary id="wf-statements-title">Membership statements</summary>
        <?php else: ?><h3 id="wf-statements-title">Membership statements</h3><?php endif; ?>
        <ul class="wf-billing-history" aria-labelledby="wf-statements-title">
        <?php foreach ($statements as $statement): $paid = $statement['paid_at'] ?? $statement['verified_at']; ?>
            <li><div><strong><?= h(MembershipBilling::displayConcept($statement['concept'])) ?></strong>
                <?php if ($statement['sandbox_payment']): ?><small>Test transaction · No real charge</small><?php endif; ?></div>
                <span class="wf-billing-history-amount"><?= h(MembershipBilling::dollars($statement['grant_type']==='complimentary'?0:(int)$statement['amount_cents'])) ?> USD</span>
                <p class="wf-billing-history-status"><span class="wf-user-badge<?= $statement['paid_at']?' is-active':'' ?>"><?= h(match (true) {
                    $statement['grant_type']==='complimentary' => 'Complimentary',
                    (bool)$statement['paid_at'] => 'Term activated',
                    (bool)$paid => 'Payment verified · Awaiting activation',
                    (bool)$statement['sandbox_payment'] && $statement['request_state']==='fulfilled' => 'Test complete · Courtesy access',
                    (bool)$statement['sandbox_payment'] => 'Test payment confirmed',
                    $statement['request_state']!=='offer_pending' => 'No payment due',
                    $canCheckout => 'Awaiting payment', default => 'Waiting for checkout',
                }) ?></span></p>
                <?php if ($paid && $statement['grant_type']!=='complimentary'): ?><small>Payment recorded: <?= h(MembershipBilling::date((int)$paid)) ?></small><?php endif; ?>
                <?php if ($statement['ends_at']): ?><small>Membership term: <?= h(MembershipBilling::date((int)$statement['starts_at'])) ?> to <?= h(MembershipBilling::date((int)$statement['ends_at'])) ?></small><?php endif; ?>
                <?php if ($canCheckout && $statement['id']===$annualDirect['id']): ?>
                    <a href="#wf-payment-form">Go to payment</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php if ($collapseStatements): ?></details><?php endif; ?>
    <?php elseif ($u['status']==='expired'): ?><p>No membership payments recorded yet.</p><?php endif; ?>
</section>
