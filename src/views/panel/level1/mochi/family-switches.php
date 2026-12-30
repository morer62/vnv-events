<?php foreach ($profiles as $profile):
    $enabled=$settings[$profile['id']][$id]['enabled']??!str_starts_with($id,'family-');
?>
    <label class="fv-row">
        <?= $esc($profile['display_name']) ?>
        <input type="checkbox" role="switch" data-profile="<?= (int)$profile['id'] ?>" aria-label="<?= $esc($title.' · '.$profile['display_name']) ?>" <?= $enabled?'checked':'' ?>>
    </label>
<?php endforeach; ?>
