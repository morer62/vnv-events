<?php declare(strict_types=1);
$term = $home['access_term'];
$latestRenewal = null;
foreach ($home['membership_requests'] as $request) {
    if ($request['kind'] === 'renewal') $latestRenewal ??= $request;
}
?>
<section class="wf-member-profile wf-atelier-page">
<section class="wf-profile-card wf-annual-profile" id="membership-billing" aria-labelledby="wf-annual-title">
    <p class="kicker">The Waterfront Mom Club</p>
    <h1 id="wf-annual-title">Membership &amp; Payments</h1>
    <?php if ($onboarding): ?>
        <p class="wf-billing-identity"><?= h($u['name']) ?> · <?= h(MembershipBilling::PROGRAMS[$onboarding['program']] ?? 'Membership') ?></p>
    <?php endif; ?>
    <div class="wf-billing-links">
        <a href="index.php?view=profile#membership-billing">← Profile &amp; Membership</a>
        <?php if (!empty($home['billing_access'])): ?>
        <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards">Payment Methods</a>
        <a class="wf-row-action" href="#renewals">Renewals</a>
        <?php endif; ?>
    </div>
    <?php if ($onboarding):
        $statements = $annualStatements;
        $paymentDue = $annualDirect && !$annualDirect['verified_at'] && !$annualDirect['paid_at'];
        $canCheckout = $paymentDue && !$annualSandboxConfirmed && !empty($profileCardProvider);
        $cardProvider = $profileCardProvider ?? null;
        $testInterval = $annualGate['sandbox'] ? ($annualDirect['test_interval'] ?? null) : null;
        $monthlyOption = $paymentDue && !$testInterval ? $annualDirect['monthly_option'] : null;
        $monthly = $paymentDue && (($testInterval ?? $annualDirect['interval_unit'])==='month' || ($monthlyOption && inputText($_GET,'interval')==='month'));
        $interval = $monthly ? 'month' : 'year';
        $paymentAmount = (int)($monthly ? $annualDirect['monthly_cents'] : ($annualDirect['amount_cents'] ?? 0));
        $payLabel = $annualGate['sandbox'] ? 'Make a test payment' : ($monthly?'Pay monthly membership':'Pay annual membership');
    ?>
    <div role="status" aria-live="polite" data-wf-checkout-feedback<?php if ($checkoutRetryAfter !== null): ?> data-wf-retry-after="<?= h($checkoutRetryAfter) ?>"<?php endif; ?>><?php
        if ($checkoutRetryAfter !== null): ?>Try again in about <?= h($checkoutRetryAfter) ?> seconds. You can also reload My Membership after the wait.<?php endif; ?></div>
    <?php if ($paymentDue): ?>
    <section class="wf-billing-card" aria-labelledby="wf-pay-next">
        <div><p class="kicker"><?= $annualDirect['kind']==='renewal' ? 'Manual renewal' : 'Approved membership' ?></p><h3 id="wf-pay-next"><?= h($monthly ? str_replace('annual','monthly',$annualDirect['concept']) : MembershipBilling::displayConcept($annualDirect['concept'])) ?></h3>
        <p><?= $annualGate['sandbox'] ? 'Test mode · No real charge will be made.' : ($canCheckout ? 'Pay securely here.' : 'Your approved price is reserved.') ?></p>
        <?php if ($monthlyOption && $canCheckout): ?>
            <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>?interval=<?= $monthly?'year':'month' ?>#membership-billing">
                <?= $monthly?'Switch to annual':'Switch to monthly' ?> · <?= h(MembershipBilling::dollars((int)($monthly?$annualDirect['amount_cents']:$monthlyOption))) ?>
            </a>
        <?php endif; ?></div>
        <p class="wf-billing-amount"><?= h(MembershipBilling::dollars($paymentAmount)) ?> <small>USD per <?= h($interval) ?></small></p>
        <?php if ($annualSandboxConfirmed): ?><div class="wf-billing-notice" role="status"><strong>Test payment confirmed</strong><p>Choose how to renew below. Your test payment did not change your club access.</p></div><?php endif; ?>
        <?php if ($canCheckout): ?>
            <?php require __DIR__ . '/embedded-payment-panel.php'; ?>
            <?php if ($cardProvider['type']==='stripe'): ?>
                <p class="wf-card-help">Paying by phone? <a href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards">Save a card and allow phone payments</a> before calling Waterfront.</p>
            <?php endif; ?>
        <?php elseif ($annualGate['open'] && !$annualSandboxConfirmed): ?>
            <p class="wf-billing-notice">The card form is temporarily unavailable. Your approved price is unchanged.</p>
        <?php endif; ?>
        <?php require __DIR__ . '/annual-payment-status.php'; ?>
    </section>

    <?php elseif ($annualDirect && $annualDirect['verified_at']): ?>
        <p>Payment verified. The Waterfront team will confirm your membership activation.</p>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($term): ?><p><?= $term['state']==='expired'?'Access ended':'Current term ends' ?> <?= h(MembershipBilling::date($term['ends_at'])) ?></p><?php endif; ?>
    <?php if ($onboarding && (in_array($u['status'],['active','expired'],true) || $annualSandboxConfirmed || !empty($subscription))): ?>
        <?php require __DIR__ . '/subscription-panel.php'; ?>
    <?php elseif (!empty($home['billing_access'])): ?>
        <section class="wf-renewal" id="renewals">
            <h2>Renewals</h2>
            <p>After your first payment, choose manual or automatic renewal here. You can save a card now.</p>
            <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards">Manage payment methods</a>
        </section>
    <?php endif; ?>
    <?php if (in_array($u['status'],['active','expired'],true) && empty($subscription)): ?>
      <?php if ($latestRenewal && !$annualSandboxConfirmed && !$paymentDue): ?><p class="wf-profile-renewal">Renewal: <?= h(match($latestRenewal['state']) {
          'requested'=>'Request received', 'offer_pending'=>'In review', 'fulfilled'=>'Completed', 'declined'=>'Declined', default=>'In review'
      }) ?>.</p><?php endif; ?>
      <?php if ((!$onboarding || !$annualGate['provider_ready']) && !in_array($latestRenewal['state'] ?? '', ['requested','offer_pending'], true)):
          startForm('membership-renewal-request'); button('Request renewal review'); endif; ?>
    <?php endif; ?>

    <?php if ($onboarding): ?>
    <?php if ($statements): ?>
        <?php $collapseStatements=$u['status']==='active' && !$paymentDue; ?>
        <?php if ($collapseStatements): ?><details class="wf-profile-editor"><summary id="wf-statements-title">Membership statements</summary>
        <?php else: ?><h3 id="wf-statements-title">Membership statements</h3><?php endif; ?>
        <ul class="wf-billing-history" aria-labelledby="wf-statements-title">
        <?php foreach ($statements as $statement): $paid = $statement['paid_at'] ?? $statement['verified_at'];
            $current = $paymentDue && $statement['id']===$annualDirect['id'];
            $testResult = $annualGate['sandbox'] && !$paid && $statement['test_amount']!==null;
            $chosenMonth = $current ? $monthly : ($testResult && $statement['test_interval']==='month');
            $statementAmount = $current ? $paymentAmount : (int)($testResult?$statement['test_amount']:$statement['amount_cents']);
            $concept = MembershipBilling::displayConcept($statement['concept']);
        ?>
            <li><div><strong><?= h($chosenMonth ? str_replace('annual','monthly',$concept) : $concept) ?></strong>
                <?php if ($statement['sandbox_payment'] && !$paid): ?><small>Test transaction · No real charge</small><?php endif; ?></div>
                <span class="wf-billing-history-amount"><?= h(MembershipBilling::dollars($statement['grant_type']==='complimentary'?0:$statementAmount)) ?> USD</span>
                <p class="wf-billing-history-status"><span class="wf-user-badge<?= $statement['paid_at']?' is-active':'' ?>"><?= h(match (true) {
                    $statement['grant_type']==='complimentary' => 'Complimentary',
                    (bool)$statement['paid_at'] => 'Term activated',
                    (bool)$paid => 'Payment verified · Awaiting activation',
                    (bool)$statement['sandbox_payment'] && $statement['request_state']==='fulfilled' => 'Test complete · Courtesy access',
                    (bool)$statement['sandbox_payment'] && !$annualGate['open'] => 'Test payment confirmed',
                    $statement['request_state']!=='offer_pending' => 'No payment due',
                    $canCheckout && $current => $annualGate['sandbox']?'Test payment available':'Awaiting payment', default => 'Waiting for checkout',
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
    <?php endif; ?>
</section>
<?php if ($membershipEnabled && $home['membership_offers']): ?>
<h2>Membership agreements</h2>
<?php foreach ($home['membership_offers'] as $offer): ?><article class="wf-block"><h3><?= h($offer['concept']) ?></h3>
<p><?= h($offer['program']==='sponsor'?'Annual sponsor offer':'Annual club membership offer') ?> · <?= h(MembershipBilling::dollars((int)$offer['amount_cents'])) ?> USD · <?= h($offer['paid_at'] ? 'Activated by the club' : ($offer['verified_at'] ? 'Payment verified; awaiting Level 1 activation' : ($offer['state']==='signed'?'Signed, awaiting payment':'Ready for your signature'))) ?></p>
<details><summary>Read the exact agreement</summary><div><?= nl2br(h($offer['agreement_text'])) ?></div></details>
<?php if ($offer['state']==='offered'): startForm('membership-offer-sign',['offer'=>$offer['id']],true); ?>
<label>Type your full signature name <input name="signature_name" required maxlength="120" autocomplete="name"></label>
<label>Or upload a signature image <input name="signature_image" type="file" accept="image/png,image/jpeg"></label>
<label class="choice"><input type="checkbox" name="esign_consent" value="1" required> I have read this exact agreement and agree to sign it electronically.</label>
<?php button('Sign membership agreement'); ?>
<?php else: ?><p><a href="index.php?view=membership-pdf&amp;id=<?= h($offer['id']) ?>">View signed PDF</a></p>
<?php if (!$offer['paid_at'] && !$offer['verified_at'] && $club->membershipCheckoutReady() && $offer['checkout_url'] && str_starts_with($offer['checkout_url'],'https://checkout.stripe.com/')): ?>
<p><a class="button" href="<?= h($offer['checkout_url']) ?>" rel="noreferrer">Open <?= $club->membershipPaymentEnvironment()==='production'?'private':'TEST' ?> checkout</a></p>
<?php endif; endif; ?></article><?php endforeach; ?>
<?php endif;
?>
</section>
