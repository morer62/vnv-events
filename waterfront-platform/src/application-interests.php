<?php
declare(strict_types=1);
$retry = $formAction === 'application-preferences-save';
$interests = $retry ? ($_POST['application_interests'] ?? []) : ($preferences['interests'] ?? []);
$outings = $retry ? ($_POST['outings'] ?? []) : ($preferences['outings'] ?? []);
$interests = is_array($interests) ? array_slice(array_filter($interests, 'is_string'), 0, ApplicationProfiles::MAX_INTERESTS) : [];
$outings = is_array($outings) ? $outings : [];
$networks = array_column(MemberProfiles::NETWORKS, 0);
$lastNetwork = array_pop($networks);
?>
<div data-wf-application-step="3">
    <h3>What would you love to do?</h3>
    <p>Pick up to eight interests or add your own. You can skip any of these questions.</p>
    <?php startForm('application-preferences-save'); ?>
    <div class="wf-interest-picker" data-wf-interests data-limit="<?= ApplicationProfiles::MAX_INTERESTS ?>">
        <div class="wf-interest-heading">
            <label for="wf-interest-input">My interests</label>
            <span data-wf-interest-count aria-live="polite"></span>
        </div>
        <div class="wf-chip-list" data-wf-interest-list>
            <?php foreach ($interests as $interest): ?><span><?= h($interest) ?></span><?php endforeach; ?>
        </div>
        <div class="wf-entry-line" data-wf-interest-entry hidden>
            <input id="wf-interest-input" type="text" autocomplete="off" maxlength="48" placeholder="Try Pilates, brunch or sailing">
            <button type="button" data-wf-add-interest>Add</button>
        </div>
        <div class="wf-suggestions" data-wf-suggestions aria-label="Suggested interests" role="group"></div>
        <noscript>
            <?php for ($i=0; $i<ApplicationProfiles::MAX_INTERESTS; $i++): ?>
                <label>Interest <?= $i+1 ?><input name="application_interests[]" maxlength="48" value="<?= h($interests[$i] ?? '') ?>"></label>
            <?php endfor; ?>
        </noscript>
    </div>
    <fieldset class="wf-outings">
        <legend>Who would you bring along?</legend>
        <div class="wf-chip-list">
            <?php foreach (ApplicationProfiles::OUTINGS as $key=>$label): ?>
                <label><input type="checkbox" name="outings[]" value="<?= h($key) ?>"<?= in_array($key,$outings,true)?' checked':'' ?>>
                    <span><?= h($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <div class="wf-application-social" data-wf-social>
        <label for="wf-social-input"><span>Social profiles <small>(optional)</small></span></label>
        <p>Only you and the club administrators can see your links.</p>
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
    <div class="wf-application-actions">
        <button type="button" data-wf-application-back="2" class="button wf-secondary" hidden>Back</button>
        <button type="submit">Save and review</button>
    </div></form>
</div>
