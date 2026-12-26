<?php declare(strict_types=1);
$rates=$annualBilling->configuration();
$program=$subscription['program'] ?? ($home['sponsor_profile'] ? 'sponsor' : ($annualPath['program'] ?: 'member'));
$due=$subscriptions->dueDate($u['id']);
$annualPrice=MembershipBilling::rate($rates,$program);
$monthlyPrice=MembershipBilling::rate($rates,$program,'month');
$pendingRenewal=in_array($latestRenewal['state'] ?? '',['requested','offer_pending'],true);
$waiting=$subscription && $subscription['state']==='checkout';
$canRenew=$subscriptions->canStart();
?>
<section class="wf-renewal" aria-labelledby="wf-renewal-title">
    <h2 id="wf-renewal-title">Automatic renewal</h2>
    <?php if ($subscription && !$waiting):
        $status=$subscription['state'];
        $price=MembershipBilling::dollars((int)$subscription['amount_cents']);
        $period=$subscription['interval_unit'];
    ?>
        <dl class="wf-billing-checklist">
            <div><dt>Plan</dt><dd><?= h(MembershipBilling::PROGRAMS[$program]) ?> · <?= h($price) ?> per <?= h($period) ?></dd></div>
            <div><dt><?= $status==='past_due'?'Payment due':($status==='canceling'?'Renewal ends':'Next payment') ?></dt>
                <dd><?= h(MembershipBilling::date((int)$subscription['due_at'])) ?></dd>
            </div>
        </dl>
        <?php if ($status==='past_due'): ?>
            <p class="wf-billing-notice" role="alert">Your renewal payment needs attention. Review the invoice to finish your payment.</p>
        <?php elseif ($status==='canceling'): ?>
            <p>Automatic renewal is off. Your paid access continues until the current term ends.</p>
        <?php else: ?>
            <p>Automatic renewal is on. Stripe charges your saved payment method every <?= h($period) ?>.</p>
        <?php endif; ?>
        <div class="wf-billing-next">
            <?php startForm('subscription-manage'); button($status==='past_due'?'Pay outstanding invoice':'Update payment method'); ?>
            <?php if ($status!=='canceling'): startForm('subscription-cancel'); button('Turn off automatic renewal'); endif; ?>
        </div>
    <?php else: ?>
        <p>Choose your <?= $program==='sponsor'?'sponsor':'member' ?> plan.</p>
        <?php if ($due>time()): ?>
            <p>Your next payment is due when your current access ends on <?= h(MembershipBilling::date($due)) ?>.</p>
        <?php else: ?>
            <p>Your first payment is due when you complete checkout.</p>
        <?php endif; ?>
        <?php if ($waiting): ?><p>Complete your Stripe checkout to confirm automatic renewal.</p><?php endif; ?>
        <?php if ($pendingRenewal): ?><p>Finish your existing renewal request before choosing a new plan.</p>
        <?php elseif (!$canRenew): ?><p>Online checkout is temporarily unavailable. You can review rates here.</p><?php endif; ?>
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
                            <span>I authorize Stripe to save my payment method and charge <?= h(MembershipBilling::dollars($amount)) ?> every <?= h($period) ?> until I cancel.</span>
                        </label>
                        <?php button($period==='month'?'Choose monthly':'Choose annual'); ?>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if ($waiting): startForm('subscription-cancel'); button('Cancel checkout'); endif; ?>
        <p>Cancel automatic renewal anytime here. Your paid access continues until the end of the term.</p>
    <?php endif; ?>
</section>
