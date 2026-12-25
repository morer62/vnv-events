<?php
$portfolio=array_filter($profileSlots,static fn(int $slot):bool=>$slot>=2);
$freeSlots=array_diff(range(2,6),$portfolio);
$selectedSlot=$profileErrorAction==='profile-image-save' ? inputText($_POST,'slot') : (string)(reset($freeSlots) ?: 0);
?>
<section class="wf-profile-card wf-profile-photos" id="profile-photos" aria-labelledby="wf-profile-photo-title" data-wf-gallery>
    <div class="wf-space-head">
        <div><p class="kicker">Private collection</p><h2 id="wf-profile-photo-title">My portfolio</h2></div>
        <a class="wf-portfolio-add" href="#wf-edit-photos" data-wf-open="wf-edit-photos"><?= panelIcon('image') ?> <?= $freeSlots?'Add photos':'Manage photos' ?></a>
    </div>
    <?php if ($portfolio): ?>
        <div class="wf-portfolio-strip">
        <?php foreach ($portfolio as $slot): $url='?view=profile-photo&id='.rawurlencode($u['id']).'&slot='.$slot; ?>
            <a href="<?= h($url) ?>" data-wf-photo="<?= h(MemberProfiles::SLOTS[$slot]) ?>">
                <img src="<?= h($url) ?>" alt="<?= h(MemberProfiles::SLOTS[$slot]) ?>" loading="lazy">
            </a>
        <?php endforeach; ?>
        </div>
        <dialog class="wf-journal-lightbox" aria-label="Private portfolio">
            <figure>
                <button type="button" data-close aria-label="Close gallery" autofocus>×</button>
                <img alt="">
                <figcaption class="wf-journal-navigation">
                    <?php if (count($portfolio)>1): ?><button type="button" data-slide="-1" aria-label="Previous photo">←</button><?php endif; ?>
                    <span aria-live="polite"></span>
                    <?php if (count($portfolio)>1): ?><button type="button" data-slide="1" aria-label="Next photo">→</button><?php endif; ?>
                </figcaption>
            </figure>
        </dialog>
    <?php else: ?><p>Keep up to five favorite photos here, just for you.</p><?php endif; ?>
    <details id="wf-edit-photos" class="wf-profile-editor"<?= in_array($profileErrorAction,['profile-avatar-sharing','profile-image-save','profile-image-remove'],true)?' open':'' ?>>
    <summary>Profile &amp; portfolio photos</summary>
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
            <option value="<?= $slot ?>"<?= $selectedSlot===(string)$slot?' selected':'' ?>><?= h($label) ?><?= in_array($slot,$profileSlots,true)?' (replace)':'' ?></option>
        <?php endforeach; ?></select></label>
        <label>JPEG, PNG or WebP <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
    </div>
    <?php button('Save photo'); ?>
    </details>
</section>
