<?php
declare(strict_types=1);
$rates = $club->billing()->configuration();
$gate = $club->billing()->gate();
$amount = static fn (?int $cents): string => $cents===null?'':MembershipBilling::dollars($cents);
$active = null;
foreach ($club->paymentProviders()->list($u) as $providerRow) {
    if (!empty($providerRow['is_active'])) { $active=$providerRow; break; }
}
$providerLabel = !$active ? 'No active provider' : ucfirst($active['provider_type']).' · '.ucfirst($active['environment'])
    .(!empty($active['is_verified'])?' · Verified':' · Needs verification');
$billingEditorUrl = '?view=operations&section=annual-billing&edit=1#billing-editor';
$isBillingRetry = inputText($_POST,'action')==='membership-billing-save';
$billingInput = static fn (string $key, string $saved): string => $isBillingRetry ? inputText($_POST,$key) : $saved;
?>
<section class="wf-block wf-billing-admin" id="annual-gateway" data-state="<?= h($gate['status']) ?>" aria-labelledby="annual-gateway-title">
    <h2 id="annual-gateway-title">Membership payment gateway</h2>
    <p role="status"><strong><?= h(match ($gate['status']) {
        'sandbox'=>'Test payments', 'open'=>'Live payments', 'paused'=>'Payments paused', default=>'Payment setup required',
    }) ?></strong> · <?= h(match ($gate['status']) {
        'open'=>'Approved members and sponsors can pay.',
        'sandbox'=>'Approved members and sponsors can use a test card. No real charges or automatic access.',
        'paused'=>'Turn on membership payments to accept new payments.',
        default=>'Activate a verified payment provider and check its settings.',
    }) ?></p>
    <dl class="wf-billing-checklist">
        <div><dt>Checkout switch</dt><dd><?= !empty($rates['payments_enabled'])?'On':'Off' ?></dd></div>
        <div><dt>Payment provider</dt><dd><?= h($providerLabel) ?></dd></div>
        <?php if (($active['environment'] ?? '')==='production'): ?>
        <div><dt>Live server setting</dt><dd><?= setting('WATERFRONT_LIVE_CHECKOUT_ENABLED','0')==='1'?'Enabled':'Disabled' ?></dd></div>
        <?php endif; ?>
    </dl>
    <div class="wf-billing-next">
        <a class="wf-row-action" href="?view=operations&amp;section=payment-settings">Payment Providers</a>
    <?php if ($rates): ?>
        <?php startForm('membership-billing-toggle',['enabled'=>empty($rates['payments_enabled'])?'1':'0']); ?>
        <?php button(!empty($rates['payments_enabled'])?'Pause new payments':'Allow payments'); ?>
    <?php endif; ?>
    </div>
    <p class="wf-form-help">The active provider determines the payment mode. Pausing new payments leaves authorized renewals in place.</p>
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
        <p class="wf-form-help">New approvals and renewal plans use these rates. Existing authorizations keep their agreed amounts.</p>
        <?php button('Save rates'); ?>
    </div><?php endif; ?>
<?php endif; ?></section>
