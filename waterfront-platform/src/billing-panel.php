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
    <p><a href="?view=profile#membership-billing">← Profile &amp; Membership</a></p>
    <?php if ($onboarding):
        $statements = $annualStatements;
        $paymentDue = $annualDirect && !$annualDirect['verified_at'] && !$annualDirect['paid_at'];
        $canCheckout = $paymentDue && !empty($profileCardProvider);
        $cardProvider = $profileCardProvider ?? null;
        $payLabel = $annualGate['sandbox'] ? 'Make a test payment' : 'Pay annual membership';
    ?>
    <div role="status" aria-live="polite" data-wf-checkout-feedback<?php if ($checkoutRetryAfter !== null): ?> data-wf-retry-after="<?= h($checkoutRetryAfter) ?>"<?php endif; ?>><?php
        if ($checkoutRetryAfter !== null): ?>Try again in about <?= h($checkoutRetryAfter) ?> seconds. You can also reload My Membership after the wait.<?php endif; ?></div>
    <?php if ($paymentDue): ?>
    <section class="wf-billing-card" aria-labelledby="wf-pay-next">
        <div><p class="kicker">Approved membership</p><h3 id="wf-pay-next"><?= h(MembershipBilling::displayConcept($annualDirect['concept'])) ?></h3>
        <p><?= $annualGate['sandbox'] ? 'Test mode · No real charge will be made.' : ($canCheckout ? 'One year of membership. Pay securely here.' : 'Your approved price is reserved.') ?></p></div>
        <p class="wf-billing-amount"><?= h(MembershipBilling::dollars((int)$annualDirect['amount_cents'])) ?> <small>USD</small></p>
        <?php if ($annualSandboxConfirmed): ?><div class="wf-billing-notice" role="status"><strong>Test payment confirmed</strong><p>No real payment was recorded and your membership was not activated.</p></div><?php endif; ?>
        <?php if ($canCheckout): ?>
            <?php require __DIR__ . '/embedded-payment-panel.php'; ?>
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
    <?php if (in_array($u['status'],['active','expired'],true) && $onboarding): ?>
        <?php require __DIR__ . '/subscription-panel.php'; ?>
    <?php endif; ?>
    <?php if (in_array($u['status'],['active','expired'],true) && empty($subscription)): ?>
      <?php if ($latestRenewal): ?><p class="wf-profile-renewal">Renewal: <?= h(match($latestRenewal['state']) {
          'requested'=>'Request received', 'offer_pending'=>'In review', 'fulfilled'=>'Completed', 'declined'=>'Declined', default=>'In review'
      }) ?>.</p><?php endif; ?>
      <?php if ((!$onboarding || !$canRenew) && !in_array($latestRenewal['state'] ?? '', ['requested','offer_pending'], true)):
          startForm('membership-renewal-request'); button('Request renewal review'); endif; ?>
    <?php endif; ?>

    <?php if ($onboarding): ?>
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
                    $canCheckout && $statement['id']===$annualDirect['id'] => 'Awaiting payment', default => 'Waiting for checkout',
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
<?php else: ?><p><a href="?view=membership-pdf&amp;id=<?= h($offer['id']) ?>">View signed PDF</a></p>
<?php if (!$offer['paid_at'] && !$offer['verified_at'] && $club->membershipCheckoutReady() && $offer['checkout_url'] && str_starts_with($offer['checkout_url'],'https://checkout.stripe.com/')): ?>
<p><a class="button" href="<?= h($offer['checkout_url']) ?>" rel="noreferrer">Open <?= $club->membershipPaymentEnvironment()==='production'?'private':'TEST' ?> checkout</a></p>
<?php endif; endif; ?></article><?php endforeach; ?>
<?php endif;
?>
</section>
