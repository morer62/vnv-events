<?php declare(strict_types=1);
$rates=$annualBilling->configuration();
$program=$subscription['program'] ?? ($home['sponsor_profile'] ? 'sponsor' : ($annualPath['program'] ?: 'member'));
$due=$subscriptions->renewalDate($u['id'],$annualGate['sandbox']);
$annualPrice=MembershipBilling::rate($rates,$program);
$monthlyPrice=MembershipBilling::rate($rates,$program,'month');
$pendingRenewal=$annualBilling->pendingRenewal($u['id'],$annualGate['sandbox']) || ($paymentDue && !$annualSandboxConfirmed);
$waiting=$subscription && $subscription['state']==='checkout';
$canRenew=$subscriptions->canStart($u['email']);
$testRenewal=($subscription['environment'] ?? '')==='sandbox' || $annualGate['sandbox'];
?>
<section class="wf-renewal" id="renewals" aria-labelledby="wf-renewal-title">
    <h2 id="wf-renewal-title">Renewals</h2>
    <?php if ($testRenewal): ?><p class="wf-billing-notice">Test mode · Renewals simulate a payment without extending access.</p><?php endif; ?>
    <?php if (!$subscription && ($subscriptions->latest($u['id'])['state'] ?? '')==='test_complete'): ?>
        <p role="status">Test renewal confirmed. No real charge was made.</p>
    <?php endif; ?>
    <?php if ($subscription && !$waiting):
        $status=$subscription['state'];
        $price=MembershipBilling::dollars((int)$subscription['amount_cents']);
        $period=$subscription['interval_unit'];
    ?>
        <dl class="wf-billing-checklist">
            <div><dt>Plan</dt><dd><?= h(MembershipBilling::PROGRAMS[$program]) ?> · <?= h($price) ?> per <?= h($period) ?></dd></div>
            <div><dt><?= $status==='past_due'?'Payment due':'Next payment' ?></dt>
                <dd><?= h(MembershipBilling::date((int)$subscription['due_at'])) ?></dd>
            </div>
        </dl>
        <?php if ($status==='past_due'): ?>
            <p class="wf-billing-notice" role="alert">Your renewal payment needs attention. Confirm a payment method to retry.</p>
        <?php elseif ($status==='processing'): ?>
            <p role="status">Your payment is being verified. Refresh this page to check its status.</p>
        <?php else: ?>
            <p>Automatic renewal is on. Waterfront will charge your saved payment method every <?= h($period) ?>.</p>
        <?php endif; ?>
        <?php if ($status!=='processing'): ?><div class="wf-billing-next">
            <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards"><?= $status==='past_due'?'Update card and retry':'Manage payment methods' ?></a>
            <?php startForm('subscription-cancel'); button('Turn off automatic renewal'); ?>
        </div><?php endif; ?>
    <?php else: ?>
        <p>Choose your <?= $program==='sponsor'?'sponsor':'member' ?> plan.</p>
        <?php if ($due>time()): ?>
            <p><?= $testRenewal?'Simulated renewal date':'Your next payment is due' ?> · <?= h(MembershipBilling::date($due)) ?></p>
        <?php else: ?>
            <p>Your renewal is due now.</p>
        <?php endif; ?>
        <?php if ($waiting): ?><p>Complete your secure card setup to confirm automatic renewal.</p><?php endif; ?>
        <?php if ($pendingRenewal): ?><p>Complete your current payment before choosing another renewal.</p>
        <?php elseif (!$annualGate['provider_ready']): ?><p>Online checkout is temporarily unavailable. You can review rates here.</p>
        <?php elseif (!$waiting): ?>
            <div class="wf-renewal-plan wf-manual-renewal">
                <h3>Manual renewal</h3>
                <p>Pay once for the next term. Choose monthly or annual at checkout.</p>
                <?php startForm('membership-renew-manual',['member'=>$u['id'],'due'=>$due,'environment'=>$annualGate['sandbox']?'sandbox':'production']);
                button('Renew manually'); ?>
            </div>
        <?php endif; ?>
        <h3>Automatic renewal <?= $waiting?'· Card setup pending':'· Off' ?></h3>
        <div class="wf-annual-fields">
            <?php foreach (['month'=>$monthlyPrice,'year'=>$annualPrice] as $period=>$amount): ?>
            <article class="wf-renewal-plan">
                <h3><?= $period==='month'?'Monthly':'Annual' ?></h3>
                <?php if ($amount===null): ?><p>Rate not set</p>
                <?php else: ?>
                    <p class="wf-billing-amount"><?= h(MembershipBilling::dollars($amount)) ?> <small>USD per <?= h($period) ?></small></p>
                    <?php if ($canRenew && !$pendingRenewal): ?>
                        <?php startForm('subscription-start',['interval'=>$period,'price'=>(string)$amount,'due'=>(string)$due]); ?>
                        <label class="choice">
                            <input type="checkbox" name="automatic_renewal" value="1" required>
                            <span>I authorize Waterfront to charge <?= h(MembershipBilling::dollars($amount)) ?> every <?= h($period) ?> until I cancel. Use my default authorized card first, then my authorized backups.</span>
                        </label>
                        <?php button($period==='month'?'Turn on monthly renewal':'Turn on annual renewal'); ?>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if ($waiting): startForm('subscription-cancel'); button('Cancel checkout'); endif; ?>
        <p>Cancel automatic renewal anytime here. Your paid access continues until the end of the term.</p>
    <?php endif; ?>
</section>
