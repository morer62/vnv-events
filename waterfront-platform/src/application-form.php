<?php
declare(strict_types=1);
$applicationProfile = $initialProfile;
$preferences = $applicationProfile['preferences'] ?? null;
$formAction = inputText($_POST, 'action');
$contact = $club->applicationContact($u);
$retryDetails = in_array($formAction,['application-profile-save','application-organization-save','annual-membership-request','application-sponsor-save'],true);
$fieldValue = static fn(string $field, string $saved=''):string => $retryDetails && array_key_exists($field,$_POST) ? inputText($_POST,$field) : $saved;
$firstStep = match ($formAction) {
    'membership-path-save' => 1,
    'application-profile-save','application-organization-save' => 2,
    'application-preferences-save' => 3,
    'application-sponsor-save' => 2,
    'application-sponsor-preferences' => 3,
    default => $currentProgram==='sponsor' && $business && inputText($_GET,'step')==='3' ? 3 : $applicationStep,
};
$reopenApplication = inputText($_GET, 'application') === 'continue'
    || ($profileErrorAction && in_array($formAction, [
        'membership-path-save','annual-membership-request','application-profile-save','application-preferences-save','application-organization-save',
        'application-sponsor-save','application-sponsor-preferences','application-sponsor-submit',
    ], true));
$stepLabels = $currentProgram === 'sponsor'
    ? ['Profile type','Organization','Categories','Review']
    : ['Profile type','About you','Interests','Review'];
?>
<details class="wf-invite-panel wf-application-guide" id="membership-onboarding" data-wf-onboarding="<?= $firstStep ?>"
    <?= $reopenApplication ? 'open data-wf-onboarding-resume' : '' ?>>
    <summary><?= $editingApplication ? 'Edit application' : 'Continue my application' ?></summary>
    <div data-wf-onboarding-content>
        <?php if (!$editingApplication || ($home['sponsor_profile']['state'] ?? '')!=='approved'): ?>
        <div data-wf-application-step="1">
            <h3>Choose your profile type</h3>
            <p>How would you like to join Waterfront?</p>
            <?php if ($editingApplication): ?><p>Changing your profile type updates this application. Complete the details for your new selection before the club can approve it.</p><?php endif; ?>
            <?php startForm('membership-path-save',$editingApplication?['change_requested'=>'1']:[]); ?>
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
            <?php button($editingApplication?'Save profile type':'Continue'); ?>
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
            <?php require __DIR__.'/application-contact.php'; ?>
            <div class="wf-profile-intro"><strong>Introduce yourself</strong> <small>10–400 characters</small>
                <?php wfEditor('introduction',$fieldValue('introduction',$applicationProfile['introduction'] ?? ''),400,3,true,'Introduce yourself'); ?>
            </div>
            <div class="wf-application-actions">
                    <?php if (!$editingApplication): ?><button type="button" data-wf-application-back="1" class="button wf-secondary" hidden>Back</button><?php endif; ?>
                <button type="submit"><?= $editingApplication ? 'Save changes' : 'Save and continue' ?></button>
            </div></form>
        </div>
        <?php endif; ?>
        <?php if ($applicationProfile): ?>
            <?php require __DIR__ . '/application-interests.php'; ?>
        <?php endif; ?>
        <?php if ($currentProgram==='sponsor'): ?>
            <div data-wf-application-step="2"><h3>Organization details</h3>
                <p>Vendors offer at least one experience a month with preferred pricing for members. You’ll plan the first one after your profile review.</p>
                <?php startForm('application-sponsor-save',[],true); require __DIR__.'/sponsor-fields.php'; ?>
                <div class="wf-application-actions">
                    <?php if (($org['state'] ?? '')!=='approved'): ?><button type="button" data-wf-application-back="1" class="button wf-secondary" hidden>Back</button><?php endif; ?>
                    <button type="submit">Save and continue</button>
                </div></form>
            </div>
            <?php if ($business): ?>
                <div data-wf-application-step="3"><h3>Categories &amp; social profiles</h3>
                    <p>Choose the categories that best describe your work.</p>
                    <?php startForm('application-sponsor-preferences'); require __DIR__.'/sponsor-preferences.php'; ?>
                    <div class="wf-application-actions">
                        <button type="button" data-wf-application-back="2" class="button wf-secondary" hidden>Back</button>
                        <button type="submit">Save and review</button>
                    </div></form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($currentProgram==='sponsor' ? !empty($business['categories']) : $preferences !== null): ?>
            <?php if ($currentProgram==='sponsor') startForm('application-sponsor-submit');
                elseif (!$editingApplication) startForm('annual-membership-request'); ?>
            <div data-wf-application-step="<?= count($stepLabels) ?>">
                <h3>Review your application</h3>
                <?php if ($currentProgram==='member'): ?>
                    <div class="wf-review-member">
                        <img src="?view=application-photo&amp;id=<?= h($u['id']) ?>" alt="Your application photo">
                        <div><strong><?= h($u['name']) ?></strong><span><?= h($contact['email']) ?></span><span><?= h($applicationProfile['phone']) ?></span>
                        <span><?= h($home['member_region']['county'] ?: 'Choose your county') ?></span></div>
                        <button type="button" data-wf-application-back="2" class="wf-application-link" hidden>Edit profile</button>
                    </div>
                    <div class="wf-profile-bio"><?= wfRich($applicationProfile['introduction']) ?></div>
                    <?php wfApplicationPreferences($preferences); ?>
                <?php else: ?>
                    <div class="wf-review-member">
                        <img src="?view=sponsor-photo&amp;id=<?= h($u['id']) ?>" alt="Your organization photo">
                        <div><strong><?= h($org['organization']) ?></strong><span><?= h($u['name']) ?></span><span><?= h($contact['email']) ?></span>
                        <span><?= h($savedCounty) ?></span></div>
                        <button type="button" data-wf-application-back="2" class="wf-application-link" hidden>Edit organization</button>
                    </div>
                    <?php wfBusinessDetails($org,$business); ?>
                    <?php if ($needsFirstExperience): ?><p>Next, add your first experience in Hosted Experiences. Saving it sends your application to the club team for review.</p><?php endif; ?>
                <?php endif; ?>
                <p class="wf-review-note"><?= $editingApplication ? 'Your application is in review. The club team sees your saved changes automatically.' : 'The club team will review your application. There’s no payment at this step.' ?></p>
                <div class="wf-application-actions">
                    <button type="button" data-wf-application-back="3" class="button wf-secondary" hidden><?= $currentProgram==='member'?'Edit preferences':'Edit categories' ?></button>
                    <?php if ($needsFirstExperience): ?><a class="button" href="?view=hosted-experiences&amp;draft=first#new-host-experience">Add first experience</a>
                    <?php elseif (!$editingApplication): ?><button type="submit">Send application for review</button>
                    <?php elseif ($currentProgram==='sponsor' && !$business['vendor']): ?><button type="submit">Save changes</button>
                    <?php elseif ($currentProgram==='sponsor'): ?><a class="button" href="?view=hosted-experiences&amp;edit=<?= h($business['first_experience_id']) ?>#host-<?= h($business['first_experience_id']) ?>">Edit first experience</a>
                    <?php else: ?><button type="button" data-wf-onboarding-close hidden>Done</button><?php endif; ?>
                </div>
            </div><?php if (!$editingApplication || $currentProgram==='sponsor'): ?></form><?php endif; ?>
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
