<?php
declare(strict_types=1);
$savedCounty = $home['member_region']['county'] ?? '';
$countyOptions = $club->serviceArea()->enabled();
if ($savedCounty && !in_array($savedCounty,$countyOptions,true)) $countyOptions[] = $savedCounty;
?>
<div class="wf-annual-fields">
    <label>Display name <input name="name" autocomplete="name" maxlength="120" required value="<?= h($fieldValue('name',$u['name'])) ?>"></label>
    <label>Contact email <input name="contact_email" type="email" autocomplete="email" maxlength="190" required value="<?= h($fieldValue('contact_email',$contact['email'])) ?>">
        <small>For the club team. You’ll still sign in with your verified email.</small>
    </label>
    <label>Phone number <input name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="32" required
        value="<?= h($fieldValue('phone',$applicationProfile['phone'] ?? ($contact['phone'] ?: $club->applicationProfiles()->initialPhone($u)))) ?>"></label>
    <label>County <select name="county" required>
        <option value="">Choose your county</option>
        <?php foreach ($countyOptions as $county): ?>
            <option value="<?= h($county) ?>"<?= $fieldValue('county',$savedCounty)===$county?' selected':'' ?>><?= h($county) ?></option>
        <?php endforeach; ?>
    </select></label>
</div>
<?php if ($currentProgram==='sponsor'): ?>
    <label>Business address <small>(optional)</small>
        <input name="business_address" maxlength="240" data-wf-address autocomplete="off" value="<?= h($fieldValue('business_address',$business['business_address'] ?? '')) ?>">
    </label>
    <label class="choice"><input type="checkbox" name="show_address" value="1"<?= ($retryDetails ? isChecked($_POST,'show_address') : !empty($business['show_address']))?' checked':'' ?>> Show my business address to approved members</label>
    <label class="choice"><input type="checkbox" name="show_phone" value="1"<?= ($retryDetails ? isChecked($_POST,'show_phone') : !empty($business['show_phone']))?' checked':'' ?>> Let approved members call my business number</label>
<?php else: ?>
<label>City, neighborhood or address <small>(optional · private)</small>
    <input name="area" maxlength="80" data-wf-address autocomplete="off" aria-label="City, neighborhood or address"
           value="<?= h($fieldValue('area',$memberProfile['area'] ?? '')) ?>">
    <small>Only you can see this field. The club uses your county to manage membership.</small>
</label>
<?php if ($profileExtras): ?>
    <label class="choice"><input type="checkbox" name="show_county" value="1"<?= ($retryDetails ? isChecked($_POST,'show_county') : $profileExtras['show_county'])?' checked':'' ?>> Show my county on my profile</label>
<?php endif; ?>
<?php endif; ?>
