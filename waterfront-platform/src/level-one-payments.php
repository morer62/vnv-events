<?php declare(strict_types=1);
$billing=$club->billing();
$paymentGate=$billing->gate($payer['email']);
$annualOffer=$billing->operatorOffer($u,$payer,$paymentGate['sandbox']);
$subscriptions=$club->subscriptions();
$subscription=$subscriptions->running($payer['id']);
$due=$subscriptions->renewalDate($payer['id'],$paymentGate['sandbox']);
$program=$payer['program'] ?? ($payer['organization_state']==='approved'?'sponsor':'member');
$renewable=$payer['status']==='active' || ($paymentGate['sandbox'] && !empty($annualOffer['sandbox_at']));
?>
<section class="wf-member-profile wf-atelier-page">
    <section class="wf-profile-card wf-annual-profile" id="membership-billing">
        <p class="kicker">Level 1 · <?= h(MembershipBilling::PROGRAMS[$program] ?? 'Membership') ?></p>
        <h1>Pay on behalf</h1>
        <h2><?= h($payer['organization'] ?: $payer['name']) ?></h2>
        <p><?= h($payer['email']) ?></p>
        <div class="wf-billing-links">
            <a href="index.php<?= h(MemberProfiles::url($payer['id'])) ?>">← View profile</a>
            <a class="wf-row-action" href="index.php?view=operations&amp;section=membership">Membership requests</a>
        </div>
        <?php if ($paymentGate['sandbox']): ?><p class="wf-billing-notice">Sandbox · Test payments only</p><?php endif; ?>
        <?php if ($payer['status']==='active' && $due>time()): ?>
            <p>Membership valid through <?= h(MembershipBilling::date($due)) ?></p>
        <?php endif; ?>
        <?php if ($annualOffer): ?>
            <?php require __DIR__.'/annual-approval.php'; ?>
        <?php elseif (!$renewable): ?>
            <p>Approve this membership before accepting payment.</p>
        <?php endif; ?>
        <?php if ($subscription): ?>
            <h3>Automatic renewal</h3>
            <p><?= h(MembershipBilling::dollars((int)$subscription['amount_cents'])) ?> per <?= h($subscription['interval_unit']) ?>
                · <?= h(MembershipBilling::date((int)$subscription['due_at'])) ?></p>
            <p><?= $subscription['state']==='past_due'?'Payment needs attention.':'An automatic renewal is already scheduled.' ?> The customer can manage it in Membership &amp; Payments.</p>
        <?php elseif ($renewable && (!$annualOffer || ($paymentGate['sandbox'] && $annualOffer['sandbox_at'])) && $paymentGate['provider_ready']): ?>
            <h3>Manual renewal</h3>
            <?php if ($due>time() && $paymentGate['sandbox']): ?><p>Simulated renewal date · <?= h(MembershipBilling::date($due)) ?></p><?php endif; ?>
            <?php startForm('membership-renew-manual',['member'=>$payer['id'],'due'=>$due,'environment'=>$paymentGate['sandbox']?'sandbox':'production']);
            button('Renew manually'); ?>
        <?php endif; ?>
    </section>
</section>
