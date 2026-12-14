<?php
declare(strict_types=1);
if (!$onboarding) return;
$annualRates = $annualBilling->configuration();
$statements = $annualStatements;
$currentProgram = $onboarding['program'];
$reservedFounder = $annualPath['founder_cents'] ?? null;
?>
<section class="wf-profile-card wf-annual-profile" id="membership-billing" aria-labelledby="wf-annual-title">
    <p class="kicker"><?= h($currentProgram === 'sponsor' ? 'Vendor / Sponsor' : 'Waterfront membership') ?></p><h2 id="wf-annual-title">Membership &amp; billing</h2>
    <?php if ($u['status']==='pending'): ?>
    <ol class="wf-onboarding-steps" aria-label="Application progress">
        <?php foreach (['Email verified','Profile','Review','Payment'] as $index=>$label): $step=$index+1; ?>
        <li<?= $step===$onboarding['step'] ? ' aria-current="step"' : '' ?> class="<?= $step<$onboarding['step'] ? 'is-done' : '' ?>"><span aria-hidden="true"><?= $step<$onboarding['step'] ? '✓' : $step ?></span> <strong><?= h($label) ?></strong></li>
        <?php endforeach; ?>
    </ol>
    <div class="wf-onboarding-status"><strong><?= h($onboarding['label']) ?></strong><p><?= h($onboarding['next']) ?></p></div>
    <?php endif; ?>
    <?php require __DIR__ . '/annual-payment-status.php'; ?>
    <?php if ($annualGate['sandbox']): ?><p class="wf-payment-notice">Stripe Sandbox · Test account only. Use a Stripe test card. No real charge is made.</p><?php endif; ?>
    <?php if (!$currentProgram || ($u['status']==='pending' && !$annualStatus)): ?>
    <?php startForm('membership-path-save'); ?>
    <label>Profile type <select name="program" required><option value="">Choose a profile type</option><?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?>
        <option value="<?= h($key) ?>"<?= $currentProgram===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select></label>
    <?php button('Save profile type'); ?>
    <?php endif; ?>
    <?php if ($currentProgram): ?>
        <p><strong><?= h(MembershipBilling::PROGRAMS[$currentProgram]) ?></strong>
        <?php if ($currentProgram==='member' && $reservedFounder!==null && $u['status']==='pending'): ?> · Founding price reserved: <?= h(MembershipBilling::dollars((int)$reservedFounder)) ?> USD for the first year.
        <?php elseif ($currentProgram==='member'): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['member_cents'])) ?> USD per year.
        <?php elseif ($annualRates['sponsor_cents']!==null): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['sponsor_cents'])) ?> USD per year.
        <?php else: ?> · Annual sponsor pricing will be announced here.<?php endif; ?></p>
    <?php endif; ?>
    <?php if ($u['status']==='pending' && !$annualStatus && $currentProgram): ?>
        <?php startForm('annual-membership-request'); ?>
        <?php if ($currentProgram==='sponsor'):
            $org=$home['sponsor_profile'] ?? [];
        ?>
            <p>Participating vendors offer at least one club experience a month and give Waterfront members preferred pricing. The club reviews your first experience before authorizing payment.</p>
            <div class="wf-annual-fields">
            <label>Organization <input name="organization" required maxlength="140" autocomplete="organization" value="<?= h(inputText($_POST,'organization') ?: ($org['organization'] ?? '')) ?>"></label>
            <label>HTTPS website (optional) <input type="url" name="website" maxlength="300" value="<?= h(inputText($_POST,'website') ?: ($org['website'] ?? '')) ?>"></label>
            </div>
            <label>About your business <textarea name="description" required maxlength="500" rows="3"><?= h(inputText($_POST,'description') ?: ($org['description'] ?? '')) ?></textarea></label>
            <fieldset><legend>Are you applying as a vendor offering experiences?</legend>
                <label class="choice"><input type="radio" name="vendor" value="1" required data-wf-vendor-choice<?= isChecked($_POST,'vendor')?' checked':'' ?>> Yes, I’m applying as a vendor</label>
                <label class="choice"><input type="radio" name="vendor" value="0" required data-wf-vendor-choice<?= inputText($_POST,'vendor')==='0'?' checked':'' ?>> No, I’m applying as a sponsor only</label>
            </fieldset>
            <div data-wf-vendor-fields>
                <label>First experience title <input name="vendor_title" maxlength="140" value="<?= h(inputText($_POST,'vendor_title')) ?>"></label>
                <label>Experience plan <textarea name="vendor_plan" maxlength="600" rows="3"><?= h(inputText($_POST,'vendor_plan')) ?></textarea></label>
                <label>Preferred pricing for members <input name="vendor_price" maxlength="250" value="<?= h(inputText($_POST,'vendor_price')) ?>"></label>
                <label class="choice"><input type="checkbox" name="monthly_commitment" value="1"<?= isChecked($_POST,'monthly_commitment')?' checked':'' ?>> I will offer at least one experience each month at preferred member pricing.</label>
            </div>
        <?php else: ?><p><a href="#private-profile">Edit your private profile</a> before you send your application. Sending it does not take a payment.</p><?php endif; ?>
        <?php button('Send application for review'); ?>
    <?php endif; ?>
    <?php if ($currentProgram==='sponsor' && $annualStatus && $home['sponsor_profile']): $org=$home['sponsor_profile']; ?>
        <dl class="wf-profile-facts"><div><dt>Organization</dt><dd><?= h($org['organization']) ?></dd></div>
        <?php if ($annualPath['vendor_title']): ?><div><dt>First experience</dt><dd><?= h($annualPath['vendor_title']) ?></dd></div><?php endif; ?></dl>
    <?php endif; ?>
    <?php if ($statements): ?>
        <h3>Membership statements</h3>
        <div class="wf-annual-statements">
        <?php foreach ($statements as $statement): $paid = $statement['paid_at'] ?? $statement['verified_at']; ?>
            <article class="wf-annual-statement">
                <strong><?= h($statement['concept']) ?></strong>
                <?php if ($statement['sandbox_payment']): ?><p>Stripe Sandbox · Test transaction</p><?php endif; ?>
                <p><?= h(MembershipBilling::dollars($statement['grant_type']==='complimentary'?0:(int)$statement['amount_cents'])) ?> USD
                    · <?= h($statement['grant_type']==='complimentary'?'Complimentary':($statement['paid_at']?'Term activated':($paid?'Payment verified · Awaiting activation':(($annualGate['open'] || $annualGate['sandbox'])?'Awaiting payment':'Waiting for checkout')))) ?></p>
                <?php if ($paid && $statement['grant_type']!=='complimentary'): ?><p>Payment recorded: <?= h(MembershipBilling::date((int)$paid)) ?></p><?php endif; ?>
                <?php if ($statement['ends_at']): ?><p>Term: <?= h(MembershipBilling::date((int)$statement['starts_at'])) ?> to <?= h(MembershipBilling::date((int)$statement['ends_at'])) ?></p><?php endif; ?>
                <?php if (!$paid && $statement['state']==='direct' && $statement['request_state']==='offer_pending'): ?>
                    <?php if ($annualGate['open'] || $annualGate['sandbox']): startForm('annual-membership-checkout',['offer'=>$statement['id']]); button($annualGate['sandbox']?'Run Stripe test payment':'Pay annual membership');
                    else: ?><p>Payment is not available yet.</p><?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php elseif ($u['status']!=='pending'): ?><p>No membership payments recorded yet.</p><?php endif; ?>
</section>
