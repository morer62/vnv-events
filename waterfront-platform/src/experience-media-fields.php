<?php declare(strict_types=1);
$listingId=$draftExperience['id'] ?? '';
$listing=$listingId ? $club->experienceMedia($u,$listingId) : ['slots'=>[],'address'=>''];
if (!$listingId && !empty($repeatSource)) $listing['address']=$club->experienceMedia($u,$repeatSource['id'])['address'];
$listingCount=count(array_diff($listing['slots'],[0]));
$listingPostLimit=ini_parse_quantity((string)ini_get('post_max_size'));
$listingFileLimit=ini_parse_quantity((string)ini_get('upload_max_filesize'));
$listingBatchLimit=min(6*1024*1024,$listingPostLimit>0?max(1,$listingPostLimit-65536):PHP_INT_MAX);
$listingFileLimit=$listingFileLimit>0?min($listingFileLimit,$listingBatchLimit):$listingBatchLimit;
?>
<label class="wf-experience-address">Venue address (optional)
    <input name="street_address" type="text" maxlength="240" data-wf-address autocomplete="off" placeholder="Search for a place or address"
           value="<?= h($draftValue('street_address',$listing['address'])) ?>">
    <small>Choose a place from Google Maps or type the address. Members will see it on the map after publication.</small>
</label>
<?php if ($listingId): ?><input type="hidden" name="media_revision" value="<?= h($listing['revision']) ?>"><?php endif; ?>
<fieldset class="wf-listing-media" data-batch-limit="<?= $listingBatchLimit ?>" data-file-limit="<?= $listingFileLimit ?>"
          data-remaining="<?= Club::GALLERY_LIMIT-$listingCount ?>">
    <legend>Experience photos</legend>
    <p>Choose a cover and up to <?= Club::GALLERY_LIMIT ?> gallery photos. JPEG, PNG or WebP, up to <?= round($listingBatchLimit/1048576,1) ?> MB per save<?php if ($listingFileLimit<$listingBatchLimit): ?> (<?= round($listingFileLimit/1048576,1) ?> MB per photo)<?php endif; ?>. You can add more after saving.</p>
    <div class="wf-listing-upload">
        <label><?= in_array(0,$listing['slots'],true)?'Replace cover':'Cover photo' ?>
            <input type="file" name="experience_cover" accept="image/jpeg,image/png,image/webp">
        </label>
        <label>Gallery · <?= $listingCount ?> of <?= Club::GALLERY_LIMIT ?>
            <input type="file" name="experience_gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
    </div>
    <p role="status" class="wf-media-warning" hidden></p>
    <?php if ($listing['slots']): ?>
    <div class="wf-listing-previews" data-wf-gallery aria-label="Experience photos">
        <?php foreach ($listing['slots'] as $slot): ?>
        <div>
            <img loading="lazy" src="?view=experience-photo&amp;id=<?= h($listingId) ?>&amp;slot=<?= $slot ?>"
                 alt="<?= $slot===0?'Current cover':'Gallery photo '.$slot ?>">
            <label><input name="remove_experience_photo[]" type="checkbox" value="<?= $slot ?>"> Remove <?= $slot===0?'cover':'photo '.$slot ?></label>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</fieldset>
