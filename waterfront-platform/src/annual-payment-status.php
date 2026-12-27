<?php declare(strict_types=1); ?>
<?php if (!$canCheckout && !$annualSandboxConfirmed): ?>
<div class="wf-billing-notice" data-wf-payment-help>
    <p><a href="mailto:contact@vnvevents.com">Contact Waterfront</a> for help completing your payment.</p>
</div>
<?php endif; ?>
