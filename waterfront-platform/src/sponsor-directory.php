<?php declare(strict_types=1);
$clubPreview=$view==='club-profile';
$sponsorId=$clubPreview ? $u['id'] : inputText($_GET,'person');
$directory=array_column($home['sponsor_directory'],null,'user_id');
if ($sponsorId!==''):
    $sponsor=$clubPreview ? $home['sponsor_profile'] : ($directory[$sponsorId] ?? null);
    $business=$sponsor ? $club->sponsors()->details($u,$sponsorId,$clubPreview) : null;
    ?>
    <p><a href="<?= $clubPreview?'?view=profile':'?view=sponsors' ?>"><?= $clubPreview?'← My profile':'← Club sponsors' ?></a></p>
    <?php if ($sponsor):
        $visible=!$clubPreview || $home['sponsor_active'] || !empty($publishedSponsor);
        require __DIR__.'/sponsor-profile.php';
    else: ?><p>Profile unavailable.</p><?php endif; ?>
<?php else: ?>
    <div class="activity-grid">
        <?php foreach ($directory as $sponsor): ?>
        <article class="wf-block">
            <h2><?= h($sponsor['organization']) ?></h2>
            <div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
            <a class="wf-row-action" href="?view=sponsors&amp;person=<?= h($sponsor['user_id']) ?>">View profile &amp; services</a>
            <?php if ($sponsor['website']): ?><a href="<?= h($sponsor['website']) ?>" target="_blank" rel="nofollow noopener noreferrer">Visit website ↗</a><?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
