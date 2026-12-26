<?php declare(strict_types=1); ?>
<p><strong><?= h(MembershipBilling::displayConcept($annualOffer['concept'])) ?> · <?= h(MembershipBilling::dollars((int)$annualOffer['amount_cents'])) ?> USD</strong></p>
<?php if ($annualOffer['sandbox_at']): ?>
<p>Test payment confirmed. No real charge was made. Access is granted separately by Level 1.</p>
<?php elseif ($annualOffer['ends_at']): ?>
<p>Term activated. Ends <?= h(MembershipBilling::date((int)$annualOffer['ends_at'])) ?>.</p>
<?php elseif ($annualOffer['verified_at']): ?>
<p>Payment verified <?= h(MembershipBilling::date((int)$annualOffer['verified_at'])) ?>. Awaiting Level 1 activation.</p>
<?php if ($admin): startForm('annual-membership-activate',['offer'=>$annualOffer['id']]); button('Verify payment and activate annual access'); endif; ?>
<?php else: ?>
<p>Payment authorized in the member account. No payment verified yet.</p>
<?php if (!$checkoutOpen): ?><p>General checkout is closed. The payment button will appear when checkout opens.
<?php if ($admin): ?><a href="?view=operations&amp;section=annual-billing#annual-gateway">Review payment gateway setup</a><?php endif; ?></p><?php endif; ?>
<?php if ($admin):
    startForm('membership-payment-verify',['offer'=>$annualOffer['id']]); button('Verify provider payment');
    if ($checkoutOpen):
        startForm('annual-membership-email',['offer'=>$annualOffer['id']]); button('Email private payment access'); endif;
endif; ?>
<?php endif; ?>
