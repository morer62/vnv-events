<?php
$retry=$profileErrorAction==='member-profile';
$choices=$retry && is_array($_POST['profile_interests'] ?? null) ? $_POST['profile_interests'] : ($retry ? [] : $profileExtras['interests']);
$hasDetails=$memberProfile['bio']!=='' || $profileExtras['interests'] || $profileExtras['social'];
?>
<section class="wf-profile-card wf-personal-space" id="private-profile" aria-labelledby="wf-space-title">
    <div class="wf-space-head">
        <div><p class="kicker">My space</p><h2 id="wf-space-title">About me</h2></div>
    </div>
    <?php if ($hasDetails): ?>
        <?php wfProfileAbout($memberProfile + $profileExtras); ?>
    <?php else: ?><p>Introduce yourself, choose your interests and add the social links you love.</p><?php endif; ?>
    <div class="wf-space-status">
        <?= panelIcon('eye') ?>
        <?php if ($profileExtras['review_visible'] || $profileExtras['connections_visible']): ?>
            Shared with <?= $profileExtras['review_visible']?'Level 1':'' ?><?= $profileExtras['review_visible'] && $profileExtras['connections_visible']?' and ':'' ?><?= $profileExtras['connections_visible']?'accepted connections':'' ?>
        <?php else: ?>Only you can see these details<?php endif; ?>
    </div>
    <details id="wf-edit-personal" class="wf-profile-editor"<?= $retry?' open':'' ?>>
        <summary><?= $hasDetails?'Edit my profile':'Create my profile' ?></summary>
        <?php startForm('member-profile',['community_profile'=>'1','profile_editor'=>'1']); ?>
        <div class="wf-profile-intro"><strong>My bio</strong> <small>Up to 400 characters</small>
            <?php wfEditor('bio',$retry?inputText($_POST,'bio'):$memberProfile['bio'],400,4,false,'My bio'); ?>
        </div>
        <label>City, neighborhood or address <span class="wf-profile-optional">(private)</span>
            <input name="area" maxlength="80" data-wf-address autocomplete="off" value="<?= h($retry?inputText($_POST,'area'):$memberProfile['area']) ?>">
        </label>
        <label class="choice"><input type="checkbox" name="show_county" value="1"<?= ($retry?isChecked($_POST,'show_county'):$profileExtras['show_county'])?' checked':'' ?>> Show my county on my profile</label>
        <fieldset class="wf-profile-interests">
            <legend>My interests</legend>
            <?php foreach (WebsiteRequests::INTERESTS as $key=>[$name]): ?>
                <label class="choice"><input type="checkbox" name="profile_interests[]" value="<?= h($key) ?>"<?= in_array($key,$choices,true)?' checked':'' ?>>
                    <?= wfProfileIcon($key) ?><?= h($name) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <fieldset class="wf-profile-social">
            <legend>My social links</legend>
            <?php foreach (MemberProfiles::NETWORKS as $key=>[$name,$domains]): ?>
                <label><span><?= wfProfileIcon($key) ?><?= h($name) ?></span>
                    <input type="url" name="social_<?= h($key) ?>" maxlength="300" placeholder="<?= h('https://'.$domains[0].'/…') ?>"
                        value="<?= h($retry?inputText($_POST,'social_'.$key):($profileExtras['social'][$key] ?? '')) ?>">
                </label>
            <?php endforeach; ?>
        </fieldset>
        <fieldset class="wf-profile-sharing">
            <legend>Who can see my profile?</legend>
            <p>Keep everything private or share your bio, interests and social links. Your area stays private.</p>
            <?php foreach (['review'=>'Level 1 administrators, including my profile photo','connections'=>'Accepted connections only'] as $key=>$text): ?>
                <label class="choice"><input name="share_with_<?= $key ?>" type="checkbox" value="1"<?= ($retry?isChecked($_POST,'share_with_'.$key):$profileExtras[$key.'_visible'])?' checked':'' ?>><?= h($text) ?></label>
            <?php endforeach; ?>
            <a href="#profile-photos">Manage photo visibility and portfolio</a>
        </fieldset>
        <?php button('Save my profile'); ?>
    </details>
</section>
