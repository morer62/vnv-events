<section class="wf-profile-card wf-profile-photos" id="profile-photos" aria-labelledby="wf-profile-photo-title">
    <h2 id="wf-profile-photo-title">Profile &amp; portfolio photos</h2>
    <p>Your cover and portfolio stay private. Choose whether your profile photo appears on eligible member cards below. You can also share it with Level 1 in your profile settings.</p>
    <?php if ($u['status']==='active'): startForm('profile-avatar-sharing'); ?>
    <label class="choice"><input type="checkbox" name="shared" value="1"<?= $profileExtras['shared']?' checked':'' ?>> Show my profile photo to eligible connections</label>
    <?php button('Save photo visibility'); endif; ?>
    <?php if ($profileSlots): ?>
        <ul class="wf-portrait-grid">
        <?php foreach ($profileSlots as $slot): ?>
            <li><img src="?view=profile-photo&amp;id=<?= h($u['id']) ?>&amp;slot=<?= $slot ?>" alt="<?= h(MemberProfiles::SLOTS[$slot]) ?>" loading="lazy">
                <?php startForm('profile-image-remove',['slot'=>$slot]); ?><button aria-label="Remove <?= h(strtolower(MemberProfiles::SLOTS[$slot])) ?>">Remove</button></form>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php startForm('profile-image-save',[],true); ?>
    <div class="wf-profile-photo-fields">
        <label>Photo slot <select name="slot" required><?php foreach (MemberProfiles::SLOTS as $slot=>$label): ?>
            <option value="<?= $slot ?>"><?= h($label) ?><?= in_array($slot,$profileSlots,true)?' (replace)':'' ?></option>
        <?php endforeach; ?></select></label>
        <label>JPEG, PNG or WebP <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
    </div>
    <?php button('Save photo'); ?>
</section>
