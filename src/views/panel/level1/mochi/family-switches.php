<p><?= $translate('¿Quién lo puede ver?','Who can watch it?') ?></p>
<?php foreach ($profiles as $profile):
    $enabled=$settings[$profile['id']][$id]['enabled']??false;
?>
    <label class="fv-row">
        <?= $esc($profile['display_name']) ?>
        <input type="checkbox" role="switch" data-profile="<?= (int)$profile['id'] ?>" aria-label="<?= $esc($title.' · '.$profile['display_name']) ?>" <?= $enabled?'checked':'' ?>>
    </label>
<?php endforeach; ?>
<details class="fv-finish">
    <summary><?= $translate('Video de hoy','Video of the day') ?></summary>
    <?php foreach ($profiles as $profile): ?>
        <label class="fv-row">
            <?= $esc($profile['display_name']) ?>
            <input type="checkbox" role="switch" data-action="pin" data-profile="<?= (int)$profile['id'] ?>"
                aria-label="<?= $esc($translate('Video de hoy','Video of the day').' · '.$title.' · '.$profile['display_name']) ?>"
                <?= ($settings[$profile['id']][$id]['pinned']??0)?'checked':'' ?>>
        </label>
    <?php endforeach; ?>
</details>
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
