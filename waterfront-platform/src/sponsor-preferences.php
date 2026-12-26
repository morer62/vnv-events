<?php declare(strict_types=1);
$retry=in_array($formAction,['application-sponsor-preferences','sponsor-profile-save'],true);
$selected=$retry ? ($_POST['categories'] ?? []) : ($business['categories'] ?? []);
$preferences=['social'=>$business['social'] ?? []];
?>
<fieldset class="wf-outings wf-business-categories">
    <legend>Business categories</legend>
    <div class="wf-chip-list">
        <?php foreach (Partners::CATEGORIES as $key=>[$label]): ?>
            <label><input type="checkbox" name="categories[]" value="<?= h($key) ?>"<?= is_array($selected) && in_array($key,$selected,true)?' checked':'' ?>><span><?= h($label) ?></span></label>
        <?php endforeach; ?>
    </div>
</fieldset>
<?php require __DIR__.'/application-social.php'; ?>
<label class="choice"><input type="checkbox" name="show_social" value="1"<?= ($retry ? isChecked($_POST,'show_social') : !empty($business['show_social']))?' checked':'' ?>> Show my social profiles to approved members</label>
