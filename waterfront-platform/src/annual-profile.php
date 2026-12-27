<?php
declare(strict_types=1);
if (!$onboarding) return;
$annualRates = $annualBilling->configuration();
$currentProgram = $onboarding['program'];
$annualRate = MembershipBilling::rate($annualRates,$currentProgram);
?>
<section class="wf-profile-card wf-annual-profile" id="membership-billing" aria-labelledby="wf-annual-title">
    <p class="kicker"><?= h($currentProgram === 'sponsor' ? 'Vendor / Sponsor' : 'Waterfront membership') ?></p><h2 id="wf-annual-title">My membership</h2>
    <div class="wf-onboarding-status"><strong><?= h($onboarding['label']) ?></strong>
        <?php if ($u['status']!=='active'): ?><p><?= h($onboarding['next']) ?></p><?php endif; ?></div>
        <?php if (!$mobilePanel && $publishedSponsor && $annualStatus==='requested' && $annualRate!==null): ?>
            <p>Awaiting payment authorization</p>
        <?php endif; ?>
    <?php if (!$mobilePanel && !$canApply && !empty($home['billing_access'])): ?>
        <div class="wf-billing-links">
        <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>"><?= $annualDirect && $annualGate['provider_ready'] && !$annualSandboxConfirmed && !$annualDirect['verified_at'] ? 'Pay membership' : 'My Membership' ?> ↗</a>
        <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards">Payment Methods</a>
        </div>
    <?php endif; ?>
    <?php require __DIR__ . '/profile-access.php'; ?>
    <?php if ($canApply && $view==='profile') require __DIR__ . '/application-form.php'; ?>
    <?php if ($canApply && $view==='membership'): ?>
        <a class="button" href="?view=profile&amp;application=continue#membership-billing"><?= h($onboarding['cta']) ?></a>
    <?php endif; ?>
    <?php if ($currentProgram==='sponsor' && $annualStatus && $home['sponsor_profile'] && $u['status']!=='active'): $org=$home['sponsor_profile']; ?>
        <dl class="wf-profile-facts"><div><dt>Organization</dt><dd><?= h($org['organization']) ?></dd></div>
        <?php if ($annualPath['vendor_title']): ?><div><dt>First experience</dt><dd><?= h($annualPath['vendor_title']) ?></dd></div><?php endif; ?></dl>
    <?php endif; ?>
    <?php if ($view==='profile' && $currentProgram==='sponsor' && $canApply && $business && $business['categories']): ?>
        <?php if (!empty($home['sponsor_drafts'])): ?><a class="wf-row-action" href="?view=hosted-experiences#hosted-table">Hosted Experiences</a><?php endif; ?>
        <a class="wf-row-action" href="#sponsor-services">My services</a>
    <?php endif; ?>
</section>
