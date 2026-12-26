<?php declare(strict_types=1);
// Shared by the member, sponsor and administrator. The media lookup enforces visibility.
try {
    $journalMedia = $club->experienceMedia($u, $e['id']);
} catch (ClubError $error) {
    // An expired term or a recently withdrawn listing cannot expose private venue data.
    if (!in_array($error->status, [403,404], true)) throw $error;
    echo '<p class="wf-event-full">Experience details are no longer available for this account.</p>';
    return;
}
$journalSlots = $journalMedia['slots'];
$journalAddress = $journalMedia['address'];
$journalPhoto = static fn(int $slot): string => '?view=experience-photo&id='.rawurlencode($e['id']).'&slot='.$slot;
?>
<div class="wf-journal wf-event-full">
    <?php if ($journalSlots): ?>
    <section data-wf-gallery aria-label="Experience photographs">
        <?php foreach ($journalSlots as $journalIndex=>$journalSlot):
            $journalLabel = $e['title'].' · Photo '.($journalIndex+1);
            if ($journalIndex===1): ?><div class="wf-journal-strip"><?php endif; ?>
            <a href="<?= h($journalPhoto($journalSlot)) ?>" class="<?= $journalIndex===0?'wf-journal-cover':'wf-journal-thumb' ?>" data-wf-photo="<?= h($journalLabel) ?>">
                <img src="<?= h($journalPhoto($journalSlot)) ?>" alt="<?= h($journalLabel) ?>" <?= $journalIndex?'loading="lazy"':'' ?>>
                <?php if (!$journalIndex && count($journalSlots)>1): ?><span>View gallery · <?= count($journalSlots) ?> photos</span><?php endif; ?>
            </a>
        <?php endforeach; if (count($journalSlots)>1): ?></div><?php endif; ?>
        <dialog class="wf-journal-lightbox" aria-label="Experience gallery">
            <figure>
                <button type="button" data-close aria-label="Close gallery" autofocus>×</button>
                <img alt="">
                <figcaption class="wf-journal-navigation">
                    <?php if (count($journalSlots)>1): ?><button type="button" data-slide="-1" aria-label="Previous photo">←</button><?php endif; ?>
                    <span aria-live="polite"></span>
                    <?php if (count($journalSlots)>1): ?><button type="button" data-slide="1" aria-label="Next photo">→</button><?php endif; ?>
                </figcaption>
            </figure>
        </dialog>
    </section>
    <?php endif; ?>
    <div class="wf-journal-info<?= $journalAddress!==''?' has-venue':'' ?>">
        <div class="wf-rich wf-club-event-description"><?= wfRich($e['description']) ?></div>
        <?php if ($journalAddress==='' && $u['role']==='admin' && !empty($e['host_organization'])): ?>
        <p>Venue provided without a map address. Check the location before publishing.</p>
        <?php elseif ($journalAddress!==''): ?>
        <aside class="wf-journal-venue" aria-label="Venue">
            <div class="wf-journal-address">
                <span><?= panelIcon('pin') ?></span>
                <div><strong><?= h($e['location']) ?></strong><address><?= h($journalAddress) ?></address>
                    <a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= rawurlencode($journalAddress) ?>" target="_blank" rel="noopener noreferrer">Get directions ↗</a>
                </div>
            </div>
            <button type="button" data-wf-map="<?= h($journalAddress) ?>" hidden>View map</button>
        </aside>
        <?php endif; ?>
    </div>
</div>
<?php unset($journalMedia,$journalSlots,$journalAddress,$journalPhoto,$journalLabel,$journalIndex,$journalSlot); ?>
