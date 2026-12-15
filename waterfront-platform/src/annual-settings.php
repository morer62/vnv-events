<?php
declare(strict_types=1);
$rates = $club->billing()->configuration();
$gate = $club->billing()->gate();
$amount = static fn (?int $cents): string => $cents===null?'':number_format($cents/100,2,'.','');
?>
<section class="wf-block" id="annual-gateway">
    <h2>Membership payment gateway</h2>
    <p role="status"><strong><?= $gate['open'] ? 'Open' : 'Closed' ?></strong><?= $gate['opens_at'] ? ' · Scheduled for '.h(MembershipBilling::date($gate['opens_at'])) : ' · Exact opening time not announced' ?></p>
    <p>Opens only when the switch is enabled, the scheduled Eastern date and time has arrived, and Waterfront has an active live Stripe provider and webhook.</p>
    <p class="wf-form-help">Hosted Sandbox QA is separate. It requires a verified active Stripe Sandbox provider with a signing secret, live payments disabled, and a dedicated test email set in the private server configuration.</p>
    <?php if ($gate['scheduled'] && !$gate['provider_ready']): ?><p class="wf-payment-notice">The provider or private live gate is not ready. No member can start checkout.</p><?php endif; ?>
    <?php if ($rates): ?>
        <?php startForm('membership-billing-toggle',['enabled'=>empty($rates['payments_enabled'])?'1':'0']); ?>
        <?php button(!empty($rates['payments_enabled'])?'Close membership checkout':'Enable scheduled checkout'); ?>
        <p class="wf-form-help">Closing prevents new checkout access from Waterfront. A checkout already open at Stripe can still finish until it expires.</p>
    <?php endif; ?>
</section>
<section class="wf-block"><h2>Annual rates and opening time</h2>
<?php if (!$rates): ?><p>Membership settings are unavailable until the Waterfront migration runs.</p>
<?php else: ?>
    <div class="wf-table-wrap" role="region" aria-label="Membership rates and schedule" tabindex="0">
    <table class="wf-user-table"><thead><tr><th scope="col">Standard member</th><th scope="col">Founding member</th><th scope="col">Vendor / Sponsor</th><th scope="col">Opens (ET)</th><th scope="col">Actions</th></tr></thead>
    <tbody><tr><td><?= h(MembershipBilling::dollars((int)$rates['member_cents'])) ?></td><td><?= h(MembershipBilling::dollars((int)$rates['founder_cents'])) ?></td>
    <td><?= $rates['sponsor_cents']!==null?h(MembershipBilling::dollars((int)$rates['sponsor_cents'])):'—' ?></td>
    <td><?= $gate['opens_at']?h(MembershipBilling::date($gate['opens_at'])):'Not scheduled' ?></td>
    <td><a class="wf-row-action" href="?view=operations&amp;section=annual-billing&amp;edit=1#billing-editor">Edit</a></td></tr></tbody></table></div>
    <?php if (inputText($_GET,'edit')==='1' || inputText($_POST,'action')==='membership-billing-save'): ?>
    <div class="wf-list-detail" id="billing-editor"><?php startForm('membership-billing-save'); ?>
    <div class="wf-annual-fields">
        <label>Standard member (USD per year) <input type="number" min="1" max="99999.99" step="0.01" name="member_price" value="<?= h($amount((int)$rates['member_cents'])) ?>" required></label>
        <label>Founding member (USD for the first year) <input type="number" min="1" max="99999.99" step="0.01" name="founder_price" value="<?= h($amount((int)$rates['founder_cents'])) ?>" required></label>
        <label>Vendor / Sponsor (USD per year) <input type="number" min="1" max="99999.99" step="0.01" name="sponsor_price" value="<?= h($amount($rates['sponsor_cents']===null?null:(int)$rates['sponsor_cents'])) ?>"></label>
        <label>Checkout opens (Eastern) <input type="datetime-local" name="opens_at" min="2027-01-01T00:00" value="<?= h($gate['opens_at']?easternInput($gate['opens_at']):'') ?>"></label>
    </div>
    <p class="wf-form-help">Leaving the sponsor price blank prevents sponsor payment authorization. Changes never reprice a founding reservation or previously authorized charge.</p>
    <?php button('Save rates and schedule'); ?></div><?php endif; ?>
<?php endif; ?></section>
