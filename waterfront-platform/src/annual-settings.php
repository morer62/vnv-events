<?php
declare(strict_types=1);
$rates = $club->billing()->configuration();
$gate = $club->billing()->gate();
$amount = static fn (?int $cents): string => $cents===null?'':MembershipBilling::dollars($cents);
$active = null;
foreach ($club->paymentProviders()->list($u) as $providerRow) {
    if (!empty($providerRow['is_active'])) { $active=$providerRow; break; }
}
$testAccounts = array_filter(array_map('trim',explode(',',setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAIL').','.setting('WATERFRONT_ANNUAL_SANDBOX_QA_EMAILS'))));
$configuredTestAccount = (bool)$testAccounts;
$sandboxReady = $configuredTestAccount && $club->paymentProviders()->annualSandboxReady(reset($testAccounts));
$providerLabel = !$active ? 'No active provider' : ucfirst($active['provider_type']).' · '.ucfirst($active['environment'])
    .(!empty($active['is_verified'])?' · Verified':' · Needs verification');
$billingEditorUrl = '?view=operations&section=annual-billing&edit=1#billing-editor';
$isBillingRetry = inputText($_POST,'action')==='membership-billing-save';
$billingInput = static fn (string $key, string $saved): string => $isBillingRetry ? inputText($_POST,$key) : $saved;
?>
<section class="wf-block wf-billing-admin" id="annual-gateway" data-state="<?= h($gate['status']) ?>" aria-labelledby="annual-gateway-title">
    <h2 id="annual-gateway-title">Membership payment gateway</h2>
    <p role="status"><strong><?= $gate['open'] ? 'Open' : 'Closed' ?></strong> · <?= h(match ($gate['status']) {
        'open'=>'Members and sponsors with authorized payments can pay.',
        'paused'=>'The checkout switch is off.',
        default=>'Activate a verified live payment provider to accept real payments.',
    }) ?></p>
    <dl class="wf-billing-checklist">
        <div><dt>Checkout switch</dt><dd><?= !empty($rates['payments_enabled'])?'On':'Off' ?></dd></div>
        <div><dt>Payment provider</dt><dd><?= h($providerLabel) ?></dd></div>
        <div><dt>Live server setting</dt><dd><?= setting('WATERFRONT_LIVE_CHECKOUT_ENABLED','0')==='1'?'Enabled':'Disabled' ?></dd></div>
    </dl>
    <div class="wf-billing-next">
        <a class="wf-row-action" href="?view=operations&amp;section=payment-settings">Payment Providers</a>
    <?php if ($rates): ?>
        <?php startForm('membership-billing-toggle',['enabled'=>empty($rates['payments_enabled'])?'1':'0']); ?>
        <?php button(!empty($rates['payments_enabled'])?'Close membership checkout':'Open membership checkout'); ?>
    <?php endif; ?>
    </div>
    <p class="wf-form-help">Closing checkout stops new purchases. Existing automatic renewals continue until canceled.</p>
    <details class="wf-invite-panel"><summary>Sandbox testing</summary>
        <p><?= $sandboxReady?'Test checkout is open for the authorized test account. ':($configuredTestAccount?'The test account is configured, but Sandbox checkout is not ready.':'No test account has been authorized yet.') ?> Sandbox checkout does not open real payments or activate memberships.</p>
    </details>
</section>
<section class="wf-block wf-billing-admin" aria-labelledby="annual-rates-title">
<div class="wf-billing-rates-heading"><h2 id="annual-rates-title">Membership rates</h2>
<?php if ($rates): ?><a class="wf-row-action" href="<?= h($billingEditorUrl) ?>">Edit rates</a><?php endif; ?></div>
<?php if (!$rates): ?><p>Membership settings are unavailable until the Waterfront migration runs.</p>
<?php else: ?>
    <div role="region" aria-label="Membership rates">
        <dl class="wf-billing-checklist wf-billing-rates">
            <?php foreach (MembershipBilling::PROGRAMS as $program=>$label): ?>
                <?php foreach (['month'=>'Monthly','year'=>'Annual'] as $interval=>$period): $rate=MembershipBilling::rate($rates,$program,$interval); ?>
                    <div><dt><?= h($label.' · '.$period) ?></dt><dd><?= $rate!==null?h(MembershipBilling::dollars($rate)):'Not configured' ?></dd>
                        <small><?= $rate!==null?'USD per '.$interval:'Set a rate to offer this plan' ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </dl>
        <p class="wf-form-help">The sponsor rate covers organizations and experience hosts. Each host sets admission prices separately.</p>
    </div>
    <?php if (inputText($_GET,'edit')==='1' || $isBillingRetry || $rates['sponsor_cents']===null): ?>
    <div class="wf-list-detail wf-billing-editor" id="billing-editor"><h3>Edit rates</h3><?php startForm('membership-billing-save'); ?>
        <div class="wf-annual-fields">
            <?php foreach (MembershipBilling::PROGRAMS as $program=>$label): ?>
                <?php foreach (['month','year'] as $interval):
                    $rate=MembershipBilling::rate($rates,$program,$interval);
                    $field=$program.($interval==='month'?'_monthly':'').'_price'; ?>
                    <label id="<?= h(str_replace('_','-',$field)) ?>"><?= h($label.' (USD per '.$interval.')') ?>
                        <?= wfMoneyInput($field,$billingInput($field,$amount($rate)),9999999,100,$rate!==null) ?>
                    </label>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <p class="wf-form-help">New approvals and subscriptions use these rates. Existing payment authorizations and subscriptions keep their agreed amounts.</p>
        <?php button('Save rates'); ?>
    </div><?php endif; ?>
<?php endif; ?></section>
