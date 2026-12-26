<?php declare(strict_types=1); ?>
<p><strong><?= h(MembershipBilling::displayConcept($annualOffer['concept'])) ?> · <?= h(MembershipBilling::dollars((int)$annualOffer['amount_cents'])) ?> USD</strong>
<?php if ($annualOffer['monthly_cents'] && !$annualOffer['has_checkout'] && !$annualOffer['has_test_checkout']): ?>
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
<?php $canPay = $paymentGate['provider_ready'] && ($paymentGate['sandbox'] || $annualOffer['concept']!==MembershipBilling::SANDBOX_SPONSOR_CONCEPT); ?>
<p><?= $paymentGate['sandbox']?'The applicant can make a test payment in Membership &amp; Payments.':'Payment authorized in the applicant’s account.' ?></p>
<?php if (!$canPay): ?><p>Check the active provider and payment settings.
<?php if ($admin): ?><a href="?view=operations&amp;section=annual-billing#annual-gateway">Review payment gateway setup</a><?php endif; ?></p><?php endif; ?>
<?php if ($admin && $canPay):
    if ($paymentGate['open']):
        startForm('membership-payment-verify',['offer'=>$annualOffer['id']]); button('Verify provider payment'); endif;
    if ($annualOffer['concept']!==MembershipBilling::SANDBOX_SPONSOR_CONCEPT):
        startForm('annual-membership-email',['offer'=>$annualOffer['id']]); button('Email private payment access'); endif;
endif; ?>
<?php endif; ?>
