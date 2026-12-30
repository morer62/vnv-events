<?php foreach ($profiles as $profile):
    $enabled=$settings[$profile['id']][$id]['enabled']??!str_starts_with($id,'family-');
?>
    <label class="fv-row">
        <?= $esc($profile['display_name']) ?>
        <input type="checkbox" role="switch" data-profile="<?= (int)$profile['id'] ?>" aria-label="<?= $esc($title.' · '.$profile['display_name']) ?>" <?= $enabled?'checked':'' ?>>
    </label>
<?php endforeach; ?>
<details class="fv-finish">
    <summary><?= $translate('Dejar que lo termine','Let them finish it') ?></summary>
    <?php foreach ($profiles as $profile): ?>
        <label class="fv-row">
            <?= $esc($profile['display_name']) ?>
            <input type="checkbox" role="switch" data-action="finish" data-profile="<?= (int)$profile['id'] ?>"
                aria-label="<?= $esc($translate('Dejar que lo termine','Let them finish it').' · '.$title.' · '.$profile['display_name']) ?>"
                <?= ($settings[$profile['id']][$id]['finish']??0)?'checked':'' ?>>
        </label>
    <?php endforeach; ?>
</details>
