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
$sandboxReady = $configuredTestAccount && $club->paymentProviders()->annualSandboxReady(setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL'));
$billingEditorUrl = '?view=operations&section=annual-billing&edit=1#billing-editor';
$isBillingRetry = inputText($_POST,'action')==='membership-billing-save';
$billingInput = static fn (string $key, string $saved): string => $isBillingRetry ? inputText($_POST,$key) : $saved;
?>
<section class="wf-block wf-billing-admin" id="annual-gateway" data-state="<?= h($gate['status']) ?>" aria-labelledby="annual-gateway-title">
    <h2 id="annual-gateway-title">Membership payment gateway</h2>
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
        <?php if ($rates): ?><a class="wf-row-action" href="<?= h($billingEditorUrl) ?>"><?= $gate['opens_at']?'Edit opening time':'Set opening time' ?></a><?php endif; ?>
        <a class="wf-row-action" href="?view=operations&amp;section=payment-settings">Payment Providers</a>
    <?php if ($rates && (!empty($rates['payments_enabled']) || $gate['opens_at'])): ?>
        <?php startForm('membership-billing-toggle',['enabled'=>empty($rates['payments_enabled'])?'1':'0']); ?>
        <?php button(!empty($rates['payments_enabled'])?'Close membership checkout':'Enable scheduled checkout'); ?>
    <?php endif; ?>
    </div>
    <p class="wf-form-help">Closing prevents new checkout access from Waterfront. A checkout already open at Stripe can still finish until it expires.</p>
    <details class="wf-invite-panel"><summary>Stripe Sandbox testing</summary>
        <p><?= $sandboxReady?'Test checkout is open for the authorized test account. No opening date is required.':($configuredTestAccount?'The test account is configured, but Sandbox checkout is not ready.':'No test account has been authorized yet.') ?> Sandbox checkout does not open real payments or activate memberships.</p>
    </details>
</section>
<section class="wf-block wf-billing-admin" aria-labelledby="annual-rates-title">
<div class="wf-billing-rates-heading"><h2 id="annual-rates-title">Annual rates and opening time</h2>
<?php if ($rates): ?><a class="wf-row-action" href="<?= h($billingEditorUrl) ?>">Edit rates</a><?php endif; ?></div>
<?php if (!$rates): ?><p>Membership settings are unavailable until the Waterfront migration runs.</p>
<?php else: ?>
    <div role="region" aria-label="Membership rates and schedule">
        <dl class="wf-billing-checklist wf-billing-rates">
            <div><dt>Standard member</dt><dd><?= h(MembershipBilling::dollars((int)$rates['member_cents'])) ?></dd><small>USD per year</small></div>
            <div><dt>Founding member</dt><dd><?= h(MembershipBilling::dollars((int)$rates['founder_cents'])) ?></dd><small>USD for the first year</small></div>
            <div><dt>Vendor / Sponsor</dt><dd><?= $rates['sponsor_cents']!==null?h(MembershipBilling::dollars((int)$rates['sponsor_cents'])):'Not configured' ?></dd><?php if ($rates['sponsor_cents']!==null): ?><small>USD per year</small><?php endif; ?></div>
        </dl>
    </div>
    <?php if (inputText($_GET,'edit')==='1' || $isBillingRetry): ?>
    <div class="wf-list-detail wf-billing-editor" id="billing-editor"><h3>Edit rates and schedule</h3><?php startForm('membership-billing-save'); ?>
        <div class="wf-annual-fields">
            <label>Standard member (USD per year) <input type="number" min="1" max="99999.99" step="0.01" name="member_price" value="<?= h($billingInput('member_price',$amount((int)$rates['member_cents']))) ?>" required></label>
            <label>Founding member (USD for the first year) <input type="number" min="1" max="99999.99" step="0.01" name="founder_price" value="<?= h($billingInput('founder_price',$amount((int)$rates['founder_cents']))) ?>" required></label>
            <label>Vendor / Sponsor (USD per year) <input type="number" min="1" max="99999.99" step="0.01" name="sponsor_price" value="<?= h($billingInput('sponsor_price',$amount($rates['sponsor_cents']===null?null:(int)$rates['sponsor_cents']))) ?>"></label>
            <label>Checkout opens (Eastern) <input type="datetime-local" name="opens_at" min="<?= h(substr(str_replace(' ','T',MembershipBilling::MINIMUM_OPEN),0,16)) ?>" value="<?= h($billingInput('opens_at',$gate['opens_at']?easternInput($gate['opens_at']):'')) ?>"></label>
        </div>
        <p class="wf-form-help">Leaving the sponsor price blank prevents sponsor payment authorization. Changes never reprice a founding reservation or previously authorized charge.</p>
        <?php button('Save rates and schedule'); ?>
    </div><?php endif; ?>
<?php endif; ?></section>
