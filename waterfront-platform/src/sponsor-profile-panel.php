<?php
$sponsorProfile=$home['sponsor_profile'];
$sponsorError=!empty($error) && inputText($_POST,'action')==='sponsor-profile-save';
$sponsorTerm=$home['sponsor_term'];
$sponsorAccess=match(true) {
    $home['sponsor_active'] => 'Active',
    ($sponsorTerm['state'] ?? '')==='expired' => 'Expired',
    ($sponsorTerm['state'] ?? '')==='scheduled' => 'Scheduled',
    default => 'Not active',
};
?>
<section class="wf-profile-card wf-profile-sponsor" id="sponsor-organization" aria-labelledby="wf-sponsor-profile-title">
<p class="kicker">Organization</p><h2 id="wf-sponsor-profile-title">Sponsor profile</h2>
<?php if ($sponsorProfile): ?><p class="wf-profile-organization"><?= h($sponsorProfile['organization']) ?></p><?php endif; ?>
<dl class="wf-profile-facts wf-sponsor-profile-facts">
    <div><dt>Profile review</dt><dd><span class="wf-user-badge<?= ($sponsorProfile['state'] ?? '')==='approved'?' is-active':' is-pending' ?>"><?= h(isset($sponsorProfile['state'])?ucfirst($sponsorProfile['state']):'Not submitted') ?></span></dd></div>
    <div><dt>Sponsor access</dt><dd><span class="wf-user-badge<?= $home['sponsor_active']?' is-active':' is-pending' ?>"><?= h($sponsorAccess) ?></span></dd></div>
    <?php if ($sponsorTerm): ?><div><dt><?= $sponsorTerm['state']==='expired'?'Ended':'Valid through' ?></dt><dd><?= h(profileDate($sponsorTerm['ends_at']-1)) ?></dd></div><?php endif; ?>
    <?php if (!empty($sponsorTerm['complimentary'])): ?><div><dt>Term type</dt><dd>Complimentary</dd></div><?php endif; ?>
</dl>
<?php if (!$home['sponsor_active']): ?><p>Submit your organization for review. Profile approval does not activate sponsor access.</p><?php endif; ?>
<p>When active, your organization name, description and website are visible only to approved club members. Your personal contact details stay private.</p>
<details class="wf-profile-editor"<?= $sponsorError?' open':'' ?>>
<summary><?= $sponsorProfile?'Edit sponsor profile':'Create sponsor profile' ?></summary>
<?php startForm('sponsor-profile-save'); ?>
<label>Organization <input name="organization" required maxlength="140" autocomplete="organization" value="<?= h($sponsorError?inputText($_POST,'organization'):($sponsorProfile['organization']??'')) ?>"></label>
<label>Short description <textarea name="description" required maxlength="500" rows="3"><?= h($sponsorError?inputText($_POST,'description'):($sponsorProfile['description']??'')) ?></textarea></label>
<label><span>HTTPS website <span class="wf-profile-optional">(optional)</span></span><input name="website" type="url" maxlength="300" autocomplete="url" value="<?= h($sponsorError?inputText($_POST,'website'):($sponsorProfile['website']??'')) ?>"></label>
<?php button($sponsorProfile?'Send updated profile for review':'Send sponsor profile for review'); ?>
</details></section>
