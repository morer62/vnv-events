<?php declare(strict_types=1);
$networks = array_column(MemberProfiles::NETWORKS, 0);
$lastNetwork = array_pop($networks);
?>
    <div class="wf-application-social" data-wf-social>
        <label for="wf-social-input"><span>Social profiles <small>(optional)</small></span></label>
        <p><?= $currentProgram==='sponsor' ? 'Choose below whether approved members can see these links.' : 'Only you and the club administrators can see your links.' ?></p>
        <div data-wf-social-fields>
            <?php foreach (MemberProfiles::NETWORKS as $key=>[$label,$hosts]): ?>
                <label><?= h($label) ?><input name="social_<?= h($key) ?>" maxlength="300" data-hosts="<?= h(implode(',',$hosts)) ?>"
                    value="<?= h($retry ? inputText($_POST,'social_'.$key) : ($preferences['social'][$key] ?? '')) ?>"></label>
            <?php endforeach; ?>
        </div>
        <div class="wf-chip-list" data-wf-social-list></div>
        <div class="wf-entry-line" data-wf-social-entry hidden>
            <p id="wf-social-networks">Paste a profile link from <strong><?= h(implode(', ', $networks).' or '.$lastNetwork) ?></strong>.</p>
            <input id="wf-social-input" type="text" inputmode="url" autocomplete="off" maxlength="300" placeholder="Paste a profile link" aria-describedby="wf-social-networks">
            <button type="button" data-wf-add-social>Add link</button>
        </div>
        <p data-wf-social-feedback role="status"></p>
    </div>
