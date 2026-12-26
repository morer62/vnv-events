<?php
declare(strict_types=1);
$applicationProfile = $initialProfile;
$preferences = $applicationProfile['preferences'] ?? null;
$formAction = inputText($_POST, 'action');
$firstStep = match ($formAction) {
    'membership-path-save' => 1,
    'application-profile-save' => 2,
    'application-preferences-save' => 3,
    default => $applicationStep,
};
$reopenApplication = inputText($_GET, 'application') === 'continue'
    || ($profileErrorAction && in_array($formAction, [
        'membership-path-save','annual-membership-request','application-profile-save','application-preferences-save',
    ], true));
$stepLabels = $currentProgram === 'sponsor'
    ? ['Profile type','Organization','Review']
    : ['Profile type','About you','Interests','Review'];
?>
<details class="wf-invite-panel wf-application-guide" id="membership-onboarding" data-wf-onboarding="<?= $firstStep ?>"
    <?= $reopenApplication ? 'open data-wf-onboarding-resume' : '' ?>>
    <summary>Continue my application</summary>
    <div data-wf-onboarding-content>
        <?php if (!$annualStatus): ?>
        <div data-wf-application-step="1">
            <h3>Choose your profile type</h3>
            <p>How would you like to join Waterfront?</p>
            <?php startForm('membership-path-save'); ?>
            <div class="wf-type-options">
                <?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?>
                    <label class="choice">
                        <input type="radio" name="program" value="<?= h($key) ?>" required<?= $currentProgram===$key?' checked':'' ?>>
                        <span><strong><?= h($label) ?></strong><small><?= $key==='member'
                            ? 'Join club experiences on your own, with friends or with your family.'
                            : 'Bring your business or an experience to the Waterfront community.' ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php button('Continue'); ?>
        </div>
        <?php endif; ?>
        <?php if ($currentProgram): ?>
        <p class="wf-application-rate" data-wf-application-rate><strong><?= h(MembershipBilling::PROGRAMS[$currentProgram]) ?></strong>
            <?php if ($currentProgram==='member' && $reservedFounder!==null): ?> · Founding price reserved: <?= h(MembershipBilling::dollars((int)$reservedFounder)) ?> USD for the first year.
            <?php elseif ($currentProgram==='member'): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['member_cents'])) ?> USD per year.
            <?php elseif ($annualRates['sponsor_cents']!==null): ?> · <?= h(MembershipBilling::dollars((int)$annualRates['sponsor_cents'])) ?> USD per year.
            <?php else: ?> · Annual sponsor pricing will be announced here.<?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if ($mayCompleteProfile): ?>
        <div id="application-profile" data-wf-application-step="2">
            <h3>Tell us about yourself</h3>
            <p>Your photo and introduction are private to you and the club administrators reviewing your application.</p>
            <?php startForm('application-profile-save',[],true); ?>
            <div class="wf-application-person">
                <div class="wf-application-photo-box">
                    <img data-wf-photo-preview <?= $applicationProfile ? 'src="?view=application-photo&amp;id='.h($u['id']).'"' : 'hidden' ?> alt="Your application photo">
                    <span data-wf-photo-placeholder<?= $applicationProfile ? ' hidden' : '' ?>><?= panelIcon('user') ?></span>
                </div>
                <label><?= $applicationProfile ? 'Replace profile photo (optional)' : 'Profile photo (required)' ?>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"<?= $applicationProfile ? '' : ' required' ?>>
                    <small>JPEG, PNG or WebP up to 6 MB</small>
                </label>
            </div>
            <label>Phone number <input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="32" required value="<?= h(inputText($_POST,'phone') ?: ($applicationProfile['phone'] ?? $club->applicationProfiles()->initialPhone($u))) ?>"></label>
            <div class="wf-profile-intro"><strong>Introduce yourself</strong> <small>10–400 characters</small>
                <?php wfEditor('introduction',inputText($_POST,'introduction') ?: ($applicationProfile['introduction'] ?? ''),400,3,true,'Introduce yourself'); ?>
            </div>
            <div class="wf-application-actions">
                <?php if (!$annualStatus): ?><button type="button" data-wf-application-back="1" class="button wf-secondary" hidden>Back</button><?php endif; ?>
                <button type="submit"><?= $annualStatus ? 'Save application profile' : 'Save and continue' ?></button>
            </div></form>
        </div>
        <?php endif; ?>
        <?php if ($applicationProfile && !$annualStatus): ?>
            <?php require __DIR__ . '/application-interests.php'; ?>
        <?php endif; ?>
        <?php if (!$annualStatus && ($currentProgram==='sponsor' || $preferences !== null)): ?>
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
            <div data-wf-application-step="<?= count($stepLabels) ?>">
                <h3>Review your application</h3>
                <?php if ($currentProgram==='member'): ?>
                    <div class="wf-review-member">
                        <img src="?view=application-photo&amp;id=<?= h($u['id']) ?>" alt="Your application photo">
                        <div><strong><?= h($u['name']) ?></strong><span><?= h($applicationProfile['phone']) ?></span></div>
                        <button type="button" data-wf-application-back="2" class="wf-application-link" hidden>Edit profile</button>
                    </div>
                    <div class="wf-profile-bio"><?= wfRich($applicationProfile['introduction']) ?></div>
                    <?php wfApplicationPreferences($preferences); ?>
                <?php else: ?>
                    <dl class="wf-profile-facts" data-wf-application-review hidden><div><dt>Organization</dt><dd data-wf-review="organization"></dd></div>
                    <div data-wf-review-vendor hidden><dt>First experience</dt><dd data-wf-review="vendor_title"></dd></div></dl>
                <?php endif; ?>
                <p class="wf-review-note">The club team will review your application. There’s no payment at this step.</p>
                <div class="wf-application-actions">
                    <button type="button" data-wf-application-back="<?= $currentProgram==='member'?3:2 ?>" class="button wf-secondary" hidden><?= $currentProgram==='member'?'Edit preferences':'Edit application' ?></button>
                    <button type="submit">Send application for review</button>
                </div>
            </div></form>
        <?php endif; ?>
    </div>
</details>
<dialog id="wf-application-dialog" class="wf-provider-dialog wf-application-dialog" aria-labelledby="wf-application-title">
    <div class="wf-provider-dialog-head">
        <div><p class="kicker">The Waterfront Mom Club</p><h3 id="wf-application-title">My membership application</h3></div>
        <button type="button" data-wf-onboarding-close aria-label="Close application">×</button>
    </div>
    <div class="wf-application-body">
        <nav aria-label="Application steps">
            <ol class="wf-onboarding-steps">
                <?php foreach ($stepLabels as $i=>$label): ?>
                    <li><button type="button" data-wf-step-link="<?= $i+1 ?>"><span><?= $i+1 ?></span><?= h($label) ?></button></li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <p class="wf-application-progress" data-wf-application-progress aria-live="polite"></p>
        <?php if ($reopenApplication && $profileErrorAction): ?><p class="wf-payment-notice" role="alert"><?= h($error) ?></p><?php endif; ?>
    </div>
</dialog>
