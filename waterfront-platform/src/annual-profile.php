<?php
declare(strict_types=1);
if (!$onboarding) return;
$annualRates = $annualBilling->configuration();
$statements = $annualStatements;
$currentProgram = $onboarding['program'];
$reservedFounder = $annualPath['founder_cents'] ?? null;
$applicationProfile = $currentProgram==='member' && $u['status']==='pending' ? $club->applicationProfiles()->details($u,$u['id']) : null;
$mayCompleteProfile = $currentProgram==='member' && $u['status']==='pending'
    && (!$annualStatus || ($annualStatus==='requested' && !$applicationProfile));
$canApply = $u['status']==='pending' && (!$annualStatus || $mayCompleteProfile)
    && ($term['state'] ?? '')!=='scheduled';
$formAction = inputText($_POST,'action');
$firstStep = !$currentProgram ? 1 : ($applicationProfile && $formAction!=='application-profile-save' ? 3 : 2);
$reopenApplication = inputText($_GET,'application')==='continue'
    || ($profileErrorAction && in_array($formAction,['membership-path-save','annual-membership-request','application-profile-save'],true));
$paymentDue = $annualDirect && !$annualDirect['verified_at'] && !$annualDirect['paid_at'];
$canCheckout = $annualGate['open'] || ($annualGate['sandbox'] && !$annualSandboxConfirmed);
$payLabel = $annualGate['sandbox'] ? 'Make a test payment' : 'Pay annual membership';
$cardProvider = $paymentDue && $canCheckout ? $club->paymentProviders()->annualPublicConfig($u['email']) : null;
$canCheckout = $canCheckout && $cardProvider !== null;
?>
<section class="wf-profile-card wf-annual-profile" id="membership-billing" aria-labelledby="wf-annual-title">
    <p class="kicker"><?= h($currentProgram === 'sponsor' ? 'Vendor / Sponsor' : 'Waterfront membership') ?></p><h2 id="wf-annual-title">My membership</h2>
    <div role="status" aria-live="polite" data-wf-checkout-feedback<?php if ($checkoutRetryAfter !== null): ?> data-wf-retry-after="<?= h($checkoutRetryAfter) ?>"<?php endif; ?>><?php
        if ($checkoutRetryAfter !== null): ?>Try again in about <?= h($checkoutRetryAfter) ?> seconds. You can also reload My Membership after the wait.<?php endif; ?></div>
    <?php if ($paymentDue): ?>
    <section class="wf-billing-card" aria-labelledby="wf-pay-next">
        <div><p class="kicker">Approved membership</p><h3 id="wf-pay-next"><?= h($annualDirect['concept']) ?></h3>
        <p><?= $annualGate['sandbox'] ? 'Test mode · No real charge will be made.' : ($canCheckout ? 'One year of membership. Pay securely here.' : 'No payment is due yet. Your approved price is reserved.') ?></p></div>
        <p class="wf-billing-amount"><?= h(MembershipBilling::dollars((int)$annualDirect['amount_cents'])) ?> <small>USD</small></p>
        <?php if ($annualSandboxConfirmed): ?><div class="wf-billing-notice" role="status"><strong>Test payment confirmed</strong><p>No real payment was recorded and your membership was not activated.</p></div><?php endif; ?>
        <?php if ($canCheckout): ?>
            <?php require __DIR__ . '/embedded-payment-panel.php'; ?>
        <?php elseif ($annualGate['open'] && !$annualSandboxConfirmed): ?>
            <p class="wf-billing-notice">The card form is temporarily unavailable. Your approved price is unchanged.</p>
        <?php endif; ?>
        <?php require __DIR__ . '/annual-payment-status.php'; ?>
    </section>
    <?php else: ?><div class="wf-onboarding-status"><strong><?= h($onboarding['label']) ?></strong>
        <?php if ($u['status']!=='active'): ?><p><?= h($onboarding['next']) ?></p><?php endif; ?></div>
    <?php endif; ?>
    <?php require __DIR__ . '/profile-access.php'; ?>
    <?php if ($canApply): ?>
    <details class="wf-invite-panel wf-application-guide" id="membership-onboarding" data-wf-onboarding="<?= $firstStep ?>"
        <?= $reopenApplication ? 'open data-wf-onboarding-resume' : '' ?>>
    <summary>Continue my application</summary>
    <div data-wf-onboarding-content>
    <?php if ($currentProgram && !$annualStatus): ?><button type="button" class="wf-application-link" data-wf-application-back="1" hidden>Change profile type</button><?php endif; ?>
    <?php endif; ?>
    <?php if ($canApply && (!$currentProgram || !$annualStatus)): ?>
    <div data-wf-application-step="1">
    <h3>Choose your profile type</h3>
    <?php startForm('membership-path-save'); ?>
    <label>Profile type <select name="program" required><option value="">Choose a profile type</option><?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?>
        <option value="<?= h($key) ?>"<?= $currentProgram===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select></label>
    <?php button('Save profile type'); ?>
    </div>
    <?php endif; ?>
    <?php if ($currentProgram && !$paymentDue): ?>
        <p><strong><?= h(MembershipBilling::PROGRAMS[$currentProgram]) ?></strong>
        <?php if ($currentProgram==='member' && $reservedFounder!==null && $u['status']==='pending'): ?> · Founding price reserved: <?= h(MembershipBilling::dollars((int)$reservedFounder)) ?> USD for the first year.
        <?php elseif ($currentProgram==='member'): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['member_cents'])) ?> USD per year.
        <?php elseif ($annualRates['sponsor_cents']!==null): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['sponsor_cents'])) ?> USD per year.
        <?php else: ?> · Annual sponsor pricing will be announced here.<?php endif; ?></p>
    <?php endif; ?>
    <?php if ($canApply && $mayCompleteProfile): ?>
        <div id="application-profile" data-wf-application-step="2">
            <h3><?= $applicationProfile ? 'Edit application profile' : 'Complete your application profile' ?></h3>
            <p>The Level 1 club administrator can see these details and your photo to review your application. They are not public or part of your private community bio.</p>
            <?php if ($applicationProfile): ?><img src="?view=application-photo&amp;id=<?= h($u['id']) ?>" width="100" height="100" style="object-fit:cover;border-radius:12px" alt="Your application photo"><?php endif; ?>
            <?php startForm('application-profile-save',[],true); ?>
            <label>Phone number <input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="32" required value="<?= h(inputText($_POST,'phone') ?: ($applicationProfile['phone'] ?? $club->applicationProfiles()->initialPhone($u))) ?>"></label>
            <div class="wf-profile-intro"><strong>Introduce yourself</strong> <small>10–400 characters</small>
            <?php wfEditor('introduction',inputText($_POST,'introduction') ?: ($applicationProfile['introduction'] ?? ''),400,3,true,'Introduce yourself'); ?></div>
            <label><?= $applicationProfile ? 'Replace profile photo (optional)' : 'Profile photo (required)' ?> <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"<?= $applicationProfile ? '' : ' required' ?>></label>
            <p class="wf-form-help">JPEG, PNG or WebP, up to 6 MB.</p>
            <?php button($annualStatus ? 'Save application profile' : 'Save and continue'); ?>
        </div>
    <?php endif; ?>
    <?php if ($canApply && !$annualStatus && ($currentProgram==='sponsor' || $applicationProfile)): ?>
        <?php startForm('annual-membership-request'); ?>
        <?php if ($currentProgram==='sponsor'):
            $org=$home['sponsor_profile'] ?? [];
        ?>
            <div data-wf-application-step="2"><h3>Organization details</h3>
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
            <button type="button" data-wf-application-next hidden>Review application</button>
            </div>
        <?php endif; ?>
        <div data-wf-application-step="3"><h3>Review your application</h3>
        <?php if ($currentProgram==='member'): ?>
            <dl class="wf-profile-facts"><div><dt>Name</dt><dd><?= h($u['name']) ?></dd></div>
            <div><dt>Phone</dt><dd><?= h($applicationProfile['phone']) ?></dd></div>
            <div><dt>Introduction</dt><dd class="wf-profile-bio"><?= wfRich($applicationProfile['introduction']) ?></dd></div></dl>
            <p>Your saved photo is included in this application.</p>
        <?php else: ?>
            <dl class="wf-profile-facts" data-wf-application-review hidden><div><dt>Organization</dt><dd data-wf-review="organization"></dd></div>
            <div data-wf-review-vendor hidden><dt>First experience</dt><dd data-wf-review="vendor_title"></dd></div></dl>
        <?php endif; ?>
        <p>Sending your application does not take a payment.</p>
        <div class="wf-application-actions">
            <button type="button" data-wf-application-back="2" class="button wf-secondary" hidden>Edit application</button>
            <button type="submit">Send application for review</button>
        </div>
        </div></form>
    <?php endif; ?>
    <?php if ($canApply): ?></div></details>
    <dialog id="wf-application-dialog" class="wf-provider-dialog wf-application-dialog" aria-labelledby="wf-application-title">
        <div class="wf-provider-dialog-head"><div><p class="kicker">The Waterfront Mom Club</p><h3 id="wf-application-title">My membership application</h3></div>
        <button type="button" data-wf-onboarding-close aria-label="Close application">×</button></div>
        <div class="wf-application-body"><p class="wf-application-progress" data-wf-application-progress aria-live="polite"></p>
        <?php if ($reopenApplication && $profileErrorAction): ?><p class="wf-payment-notice" role="alert"><?= h($error) ?></p><?php endif; ?>
        </div>
    </dialog><?php endif; ?>
    <?php if ($currentProgram==='sponsor' && $annualStatus && $home['sponsor_profile'] && $u['status']!=='active'): $org=$home['sponsor_profile']; ?>
        <dl class="wf-profile-facts"><div><dt>Organization</dt><dd><?= h($org['organization']) ?></dd></div>
        <?php if ($annualPath['vendor_title']): ?><div><dt>First experience</dt><dd><?= h($annualPath['vendor_title']) ?></dd></div><?php endif; ?></dl>
    <?php endif; ?>
    <?php if ($statements): ?>
        <?php $collapseStatements=$u['status']==='active' && !$paymentDue; ?>
        <?php if ($collapseStatements): ?><details class="wf-profile-editor"><summary id="wf-statements-title">Membership statements</summary>
        <?php else: ?><h3 id="wf-statements-title">Membership statements</h3><?php endif; ?>
        <ul class="wf-billing-history" aria-labelledby="wf-statements-title">
        <?php foreach ($statements as $statement): $paid = $statement['paid_at'] ?? $statement['verified_at']; ?>
            <li><div><strong><?= h($statement['concept']) ?></strong>
                <?php if ($statement['sandbox_payment']): ?><small>Test transaction · No real charge</small><?php endif; ?></div>
                <span class="wf-billing-history-amount"><?= h(MembershipBilling::dollars($statement['grant_type']==='complimentary'?0:(int)$statement['amount_cents'])) ?> USD</span>
                <p class="wf-billing-history-status"><span class="wf-user-badge<?= $statement['paid_at']?' is-active':'' ?>"><?= h(match (true) {
                    $statement['grant_type']==='complimentary' => 'Complimentary',
                    (bool)$statement['paid_at'] => 'Term activated',
                    (bool)$paid => 'Payment verified · Awaiting activation',
                    (bool)$statement['sandbox_payment'] && $statement['request_state']==='fulfilled' => 'Test complete · Courtesy access',
                    (bool)$statement['sandbox_payment'] => 'Test payment confirmed',
                    $statement['request_state']!=='offer_pending' => 'No payment due',
                    $canCheckout => 'Awaiting payment', default => 'Waiting for checkout',
                }) ?></span></p>
                <?php if ($paid && $statement['grant_type']!=='complimentary'): ?><small>Payment recorded: <?= h(MembershipBilling::date((int)$paid)) ?></small><?php endif; ?>
                <?php if ($statement['ends_at']): ?><small>Membership term: <?= h(MembershipBilling::date((int)$statement['starts_at'])) ?> to <?= h(MembershipBilling::date((int)$statement['ends_at'])) ?></small><?php endif; ?>
                <?php if ($canCheckout && $statement['id']===$annualDirect['id']): ?>
                    <a href="#wf-payment-form">Go to payment</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php if ($collapseStatements): ?></details><?php endif; ?>
    <?php elseif ($u['status']==='expired'): ?><p>No membership payments recorded yet.</p><?php endif; ?>
</section>
