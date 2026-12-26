<?php
$portfolio=array_filter($profileSlots,static fn(int $slot):bool=>$slot>=2);
$freeSlots=array_diff(range(2,6),$portfolio);
$defaultSlot = (string)(reset($freeSlots) ?: 0);
$selectedSlot = $profileErrorAction==='profile-image-save' ? inputText($_POST,'slot') : $defaultSlot;
?>
<section class="wf-profile-card wf-profile-photos" id="profile-photos" aria-labelledby="wf-profile-photo-title" data-wf-gallery>
    <div class="wf-space-head">
        <div><p class="kicker">Private collection</p><h2 id="wf-profile-photo-title">My portfolio</h2></div>
        <a class="wf-portfolio-add" href="#wf-edit-photos" data-wf-open="wf-edit-photos" data-wf-slot="<?= h($defaultSlot) ?>"><?= panelIcon('image') ?> <?= $freeSlots?'Add photos':'Manage photos' ?></a>
    </div>
    <?php if ($profileSlots): ?>
        <ul class="wf-portfolio-strip">
        <?php foreach ($profileSlots as $slot):
            $label = MemberProfiles::SLOTS[$slot];
            $url = '?view=profile-photo&id='.rawurlencode($u['id']).'&slot='.$slot;
        ?>
            <li>
                <?php if ($slot >= 2): ?><a href="<?= h($url) ?>" data-wf-photo="<?= h($label) ?>"><?php endif; ?>
                <img src="<?= h($url) ?>" alt="<?= h($label) ?>" loading="lazy">
                <?php if ($slot >= 2): ?></a><?php endif; ?>
                <div class="wf-photo-caption">
                    <span><?= h($label) ?></span>
                    <?php startForm('profile-image-remove',['slot'=>$slot]); ?>
                        <button type="submit" data-wf-remove-photo="<?= h($label) ?>" aria-label="Remove <?= h(strtolower($label)) ?>">Remove</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php else: ?><p>Keep up to five favorite photos here, just for you.</p><?php endif; ?>
    <?php if ($portfolio): ?>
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
    <?php endif; ?>
    <details id="wf-edit-photos" class="wf-profile-editor"<?= in_array($profileErrorAction,['profile-avatar-sharing','profile-image-save','profile-image-remove'],true)?' open':'' ?>>
    <summary>Profile &amp; portfolio photos</summary>
    <?php if (!empty($business)): ?>
    <p>Your cover and personal photos stay private. Manage your organization photo in <a href="<?= $u['status']==='active'?'?view=organization#wf-edit-organization':'?view=profile&amp;application=continue#membership-billing' ?>">your business profile</a>.</p>
    <?php else: ?><p>Your cover and portfolio stay private. Choose whether your profile photo appears on eligible member cards below. You can also share it with Level 1 in your profile settings.</p><?php endif; ?>
    <?php if ($u['status']==='active'): startForm('profile-avatar-sharing'); ?>
    <label class="choice"><input type="checkbox" name="shared" value="1"<?= $profileExtras['shared']?' checked':'' ?>> Show my profile photo to eligible connections</label>
    <?php button('Save photo visibility'); endif; ?>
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
