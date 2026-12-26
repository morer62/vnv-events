<?php declare(strict_types=1);
$org=$home['sponsor_profile'] ?? [];
$vendor=$fieldValue('vendor',$business ? (string)$business['vendor'] : (!empty($annualPath['vendor_title'])?'1':''));
?>
<div class="wf-application-person">
    <div class="wf-application-photo-box">
        <img data-wf-photo-preview <?= $business ? 'src="?view=sponsor-photo&amp;id='.h($u['id']).'"' : 'hidden' ?> alt="Your organization photo">
        <span data-wf-photo-placeholder<?= $business ? ' hidden' : '' ?>><?= panelIcon('user') ?></span>
    </div>
    <label><?= $business ? 'Replace profile photo (optional)' : 'Profile photo (required)' ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"<?= $business ? '' : ' required' ?>>
        <small>JPEG, PNG or WebP up to 6 MB</small>
    </label>
</div>
<label class="choice"><input type="checkbox" name="show_photo" value="1"<?= ($retryDetails ? isChecked($_POST,'show_photo') : !empty($business['show_photo']))?' checked':'' ?>> Show this photo on my club profile</label>
<div class="wf-annual-fields">
    <label>Organization <input name="organization" required maxlength="140" autocomplete="organization" value="<?= h($fieldValue('organization',$org['organization'] ?? '')) ?>"></label>
    <label>HTTPS website (optional) <input type="url" name="website" maxlength="300" value="<?= h($fieldValue('website',$org['website'] ?? '')) ?>"></label>
</div>
<?php wfSponsorEditor($fieldValue('description',$org['description'] ?? '')); ?>
<?php require __DIR__.'/application-contact.php'; ?>
<?php if ($canApply): ?>
<fieldset><legend>Will you offer club experiences?</legend>
    <label class="choice"><input type="radio" name="vendor" value="1" required<?= $vendor==='1'?' checked':'' ?>> Yes, I’m applying as a vendor</label>
    <label class="choice"><input type="radio" name="vendor" value="0" required<?= $vendor==='0'?' checked':'' ?>> No, I’m applying as a sponsor only</label>
</fieldset>
<?php endif; ?>
