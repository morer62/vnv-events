<?php
$sponsorProfile=$home['sponsor_profile'];
$sponsorError=!empty($error) && inputText($_POST,'action')==='sponsor-profile-save';
?>
<section class="wf-profile-card wf-profile-sponsor" id="sponsor-organization">
<p class="kicker">Organization</p><h2>Sponsor profile</h2>
<?php if ($sponsorProfile): ?><p class="wf-profile-organization"><?= h($sponsorProfile['organization']) ?></p><?php endif; ?>
<p><?= $home['sponsor_active'] ? 'Your sponsor access is active.' : 'Submit your organization for review. Profile approval does not activate sponsor access.' ?></p>
<?php if ($sponsorTerm=$home['sponsor_term']): ?>
<p><?= h(ucfirst($sponsorTerm['state'])) ?> term<?= $sponsorTerm['complimentary']?' · Complimentary':'' ?>. <?= $sponsorTerm['state']==='expired'?'Ended':'Valid through' ?> <?= h(profileDate($sponsorTerm['ends_at']-1)) ?>.</p>
<?php endif; ?>
<p>When active, your organization name, description and website are visible only to approved club members. Your personal contact details stay private.</p>
<?php if ($sponsorProfile): ?><p>Review: <?= h(ucfirst($sponsorProfile['state'])) ?>.</p><?php endif; ?>
<details class="wf-profile-editor"<?= $sponsorError?' open':'' ?>>
<summary><?= $sponsorProfile?'Edit sponsor profile':'Create sponsor profile' ?></summary>
<?php startForm('sponsor-profile-save'); ?>
<label>Organization <input name="organization" required maxlength="140" autocomplete="organization" value="<?= h($sponsorError?inputText($_POST,'organization'):($sponsorProfile['organization']??'')) ?>"></label>
<label>Short description <textarea name="description" required maxlength="500" rows="3"><?= h($sponsorError?inputText($_POST,'description'):($sponsorProfile['description']??'')) ?></textarea></label>
<label><span>HTTPS website <span class="wf-profile-optional">(optional)</span></span><input name="website" type="url" maxlength="300" autocomplete="url" value="<?= h($sponsorError?inputText($_POST,'website'):($sponsorProfile['website']??'')) ?>"></label>
<?php button($sponsorProfile?'Send updated profile for review':'Send sponsor profile for review'); ?>
</details></section>
