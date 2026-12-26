<?php declare(strict_types=1);
$sponsorId=inputText($_GET,'person');
$directory=array_column($home['sponsor_directory'],null,'user_id');
if ($sponsorId!==''):
    $sponsor=$directory[$sponsorId] ?? null;
    $business=$sponsor ? $club->sponsors()->details($u,$sponsorId) : null;
    ?>
    <p><a href="?view=sponsors">← Club sponsors</a></p>
    <?php if ($sponsor && $business): ?>
        <section class="wf-profile-card wf-business-profile">
            <?php if ($business['photo']): ?><img class="wf-sponsor-photo" src="?view=sponsor-photo&amp;id=<?= h($sponsorId) ?>" alt=""><?php endif; ?>
            <h2><?= h($sponsor['organization']) ?></h2>
            <?php wfBusinessDetails($sponsor,$business); ?>
        </section>
        <?php $serviceOwner=$sponsorId; require __DIR__.'/sponsor-services.php'; ?>
    <?php elseif ($sponsor): ?>
        <h2><?= h($sponsor['organization']) ?></h2><div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
        <?php if ($sponsor['website']): ?><a target="_blank" rel="noopener noreferrer" href="<?= h($sponsor['website']) ?>">Visit website ↗</a><?php endif; ?>
    <?php else: ?><p>Profile unavailable.</p><?php endif; ?>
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
