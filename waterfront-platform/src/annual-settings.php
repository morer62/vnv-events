<?php
declare(strict_types=1);
$rates = $club->billing()->configuration();
$gate = $club->billing()->gate();
$amount = static fn (?int $cents): string => $cents===null?'':number_format($cents/100,2,'.','');
$active = null;
foreach ($club->paymentProviders()->list($u) as $providerRow) {
    if (!empty($providerRow['is_active'])) { $active=$providerRow; break; }
}
$liveProvider = ($active['provider_type'] ?? '')==='stripe' && ($active['environment'] ?? '')==='production';
$sandboxProvider = ($active['provider_type'] ?? '')==='stripe' && ($active['environment'] ?? '')==='sandbox';
$configuredTestAccount = filter_var(setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL'), FILTER_VALIDATE_EMAIL)!==false;
?>
<section class="wf-block" id="annual-gateway">
    <h2>Membership payment gateway</h2>
    <p role="status"><strong><?= $gate['open'] ? 'Open' : 'Closed' ?></strong> · <?= h(match ($gate['status']) {
        'open'=>'Members with authorized payments can pay.', 'scheduled'=>'The opening time has not arrived.',
        'unscheduled'=>'No opening time has been set.', 'paused'=>'The checkout switch is off.',
        default=>'The live payment provider or server configuration is not ready.',
    }) ?></p>
    <dl class="wf-billing-checklist">
        <div><dt>Opening time (Eastern)</dt><dd><?= $gate['opens_at']?h(MembershipBilling::date($gate['opens_at'])):'Not set' ?></dd></div>
        <div><dt>Checkout switch</dt><dd><?= !empty($rates['payments_enabled'])?'On':'Off' ?></dd></div>
        <div><dt>Payment provider</dt><dd><?= $liveProvider ? (!empty($active['is_verified'])&&!empty($active['has_webhook'])?'Live Stripe configured':'Live Stripe needs verification or a webhook') : ($sandboxProvider?'Stripe Sandbox · Testing only':'No active live Stripe provider') ?></dd></div>
        <div><dt>Live server setting</dt><dd><?= setting('WATERFRONT_LIVE_CHECKOUT_ENABLED','0')==='1'?'Enabled':'Disabled' ?></dd></div>
    </dl>
    <div class="wf-billing-next">
        <a class="wf-row-action" href="?view=operations&amp;section=annual-billing&amp;edit=1#billing-editor">Set opening time</a>
        <a class="wf-row-action" href="?view=operations&amp;section=payment-settings">Payment Providers</a>
    <?php if ($rates && (!empty($rates['payments_enabled']) || $gate['opens_at'])): ?>
        <?php startForm('membership-billing-toggle',['enabled'=>empty($rates['payments_enabled'])?'1':'0']); ?>
        <?php button(!empty($rates['payments_enabled'])?'Close membership checkout':'Enable scheduled checkout'); ?>
    <?php endif; ?>
    </div>
    <p class="wf-form-help">Closing prevents new checkout access from Waterfront. A checkout already open at Stripe can still finish until it expires.</p>
    <details class="wf-invite-panel"><summary>Stripe Sandbox testing</summary>
        <p><?= $configuredTestAccount?'A dedicated test account is configured on the server.':'No dedicated test account is configured on the server.' ?> Sandbox checkout does not open real payments. It requires an active verified Sandbox provider with a webhook and the live server setting off.</p>
    </details>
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
