<?php declare(strict_types=1); ?>
<?php
$testMode=$paymentGate['sandbox'];
$interval=$testMode ? ($annualOffer['test_interval'] ?? 'year') : $annualOffer['interval_unit'];
$amount=(int)($interval==='month' ? $annualOffer['monthly_cents'] : $annualOffer['amount_cents']);
$canChooseMonth=$annualOffer['monthly_cents'] && !$annualOffer['has_checkout'] && (!$testMode || !$annualOffer['has_test_checkout']);
$concept=MembershipBilling::displayConcept($annualOffer['concept']);
?>
<p><strong><?= h($interval==='month'?str_replace('annual','monthly',$concept):$concept) ?> · <?= h(MembershipBilling::dollars($amount)) ?> USD</strong>
<?php if ($canChooseMonth): ?>
 · <?= h(MembershipBilling::dollars((int)$annualOffer['monthly_cents'])) ?> USD per month
<?php endif; ?></p>
<?php if ($annualOffer['ends_at']): ?>
<p>Term activated. Ends <?= h(MembershipBilling::date((int)$annualOffer['ends_at'])) ?>.</p>
<?php elseif ($annualOffer['verified_at']): ?>
<p>Payment verified <?= h(MembershipBilling::date((int)$annualOffer['verified_at'])) ?>. Awaiting Level 1 activation.</p>
<?php if ($admin): startForm('annual-membership-activate',['offer'=>$annualOffer['id']]); button('Verify payment and activate access'); endif; ?>
<?php elseif ($annualOffer['sandbox_at'] && (!$paymentGate['open'] || $annualOffer['concept']===MembershipBilling::SANDBOX_SPONSOR_CONCEPT)): ?>
<p>Test payment confirmed. Level 1 can grant complimentary access separately.</p>
<?php else: ?>
<?php $canPay = $paymentGate['provider_ready'] && ($paymentGate['sandbox'] || ($annualOffer['concept']!==MembershipBilling::SANDBOX_SPONSOR_CONCEPT && empty($annualOffer['test_only']))); ?>
<p><?= $paymentGate['sandbox']?'The applicant can make a test payment in Membership &amp; Payments.':'Payment authorized in the applicant’s account.' ?></p>
<?php if (!$canPay): ?><p>Check the active provider and payment settings.
<?php if ($admin): ?><a href="index.php?view=operations&amp;section=annual-billing#annual-gateway">Review payment gateway setup</a><?php endif; ?></p><?php endif; ?>
<?php if ($admin && $canPay):
    $provider=$club->paymentProviders()->activeCredentials();
    if (($provider['provider_type'] ?? '')==='stripe') require __DIR__.'/phone-payment.php';
    if ($paymentGate['open'] && empty($operatorPayments)):
        startForm('membership-payment-verify',['offer'=>$annualOffer['id']]); button('Verify provider payment'); endif;
    if ($annualOffer['concept']!==MembershipBilling::SANDBOX_SPONSOR_CONCEPT):
        startForm('annual-membership-email',['offer'=>$annualOffer['id']]); button('Email private payment access'); endif;
endif; ?>
<?php endif; ?>
