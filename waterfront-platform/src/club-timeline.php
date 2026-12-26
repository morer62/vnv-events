<?php declare(strict_types=1);
$timelineOwner=$timelineOwner ?? '';
$postId=$view==='memories' ? inputText($_GET,'post') : '';
$posts=$club->community()->timeline($u,$timelineOwner,$postId);
$friends=array_column($home['connections']['accepted'] ?? [],null,'id');
?>
<section class="wf-profile-card wf-club-timeline" id="club-timeline">
    <div class="wf-space-head">
        <div><p class="kicker">Inside the club</p><h2><?= $timelineOwner?'Event posts':'Club timeline' ?></h2></div>
        <?php if ($timelineOwner===$u['id'] || $timelineOwner===''): ?>
        <a class="wf-row-action" href="?view=memories">Share from an album</a>
        <?php endif; ?>
    </div>
    <?php if (!$posts): ?>
        <p><?= $postId?'This post is unavailable.':($timelineOwner?'No club posts yet.':'Photos shared with the club will appear here after review.') ?></p>
    <?php else: ?>
    <div class="wf-post-grid" data-wf-gallery aria-label="Club photos">
        <?php foreach ($posts as $post):
            $authorId=$post['uploader_id'];
            $ownPost=$authorId===$u['id'];
            $profileLink=$ownPost?'?view=club-profile':($post['sponsor']?'?view=sponsors&person=':'?view=member-profile&member=').$authorId;
            $state=['photo_id'=>$post['id'],'experience'=>$post['experience_id'],'timeline'=>'1'];
        ?>
        <article class="wf-club-post" id="event-photo-<?= h($post['id']) ?>">
            <header>
                <a href="<?= h($profileLink) ?>"><?= h($post['author']) ?></a>
                <time datetime="<?= h(gmdate(DATE_ATOM,(int)$post['created_at'])) ?>"><?= h(ExperienceCalendar::localDate($post['created_at'])) ?></time>
            </header>
            <a class="wf-post-image" href="?view=photo&amp;photo_id=<?= h($post['id']) ?>" data-wf-photo="<?= h($post['title']) ?>" aria-label="Open photo from <?= h($post['title']) ?>">
                <img loading="lazy" src="?view=photo&amp;photo_id=<?= h($post['id']) ?>" alt="<?= h($post['title']) ?>">
            </a>
            <div class="wf-post-copy">
                <h3><?= h($post['title']) ?></h3>
                <?php if ($post['caption']!==''): ?><p><?= nl2br(h($post['caption'])) ?></p><?php endif; ?>
                <?php if ($ownPost): ?>
                    <a class="wf-row-action" href="?view=memories&amp;experience=<?= h($post['experience_id']) ?>#event-photo-<?= h($post['id']) ?>">Manage photo</a>
                <?php elseif (isset($friends[$authorId])): ?>
                    <a class="wf-row-action" href="?view=messages&amp;member=<?= h($authorId) ?>&amp;photo_id=<?= h($post['id']) ?>"><?= panelIcon('chat') ?> Reply privately</a>
                <?php elseif (!$timelineOwner): ?>
                    <a class="wf-row-action" href="<?= h($profileLink) ?>">View profile</a>
                <?php endif; ?>
                <?php if (!$ownPost): ?>
                <details><summary>Report or block</summary>
                    <?php startForm('photo-report',$state); ?>
                    <label>Reason <select name="reason" required><option value="">Choose a reason</option>
                        <?php foreach (Community::REASONS as $reason=>$label): ?><option value="<?= h($reason) ?>"><?= h($label) ?></option><?php endforeach; ?>
                    </select></label><?php button('Report photo'); ?>
                    <?php startForm('photo-block',$state); button('Block uploader'); ?>
                </details>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php unset($timelineOwner); ?>
