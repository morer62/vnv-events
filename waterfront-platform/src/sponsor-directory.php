<?php declare(strict_types=1);
$clubPreview=$view==='club-profile';
$sponsorId=$clubPreview ? $u['id'] : inputText($_GET,'person');
$directory=array_column($home['sponsor_directory'],null,'user_id');
if ($sponsorId!==''):
    $sponsor=$clubPreview ? $home['sponsor_profile'] : ($directory[$sponsorId] ?? null);
    $business=$sponsor ? $club->sponsors()->details($u,$sponsorId,$clubPreview) : null;
    ?>
    <p><a href="<?= $clubPreview?'?view=profile':'?view=sponsors' ?>"><?= $clubPreview?'← My profile':'← Club sponsors' ?></a></p>
    <?php if ($clubPreview): ?><p class="wf-space-status">Club profile preview. <?= $home['sponsor_active']?'Members can see the services and contact details you’ve chosen to share.':'Your organization will appear in the club after approval and activation.' ?></p><?php endif; ?>
    <?php if ($clubPreview && $home['sponsor_active']): ?><label class="wf-profile-url">Share this link with club members
        <input type="text" readonly value="<?= h(storefrontUrl().'/index.php?view=sponsors&person='.$sponsorId) ?>">
    </label><?php endif; ?>
    <?php if ($sponsor && $business): ?>
        <section class="wf-profile-card wf-business-profile<?= $business['photo']?' has-photo':'' ?>">
            <?php if ($business['photo']): ?><img class="wf-sponsor-photo" src="?view=sponsor-photo&amp;id=<?= h($sponsorId) ?>" alt=""><?php endif; ?>
            <div class="wf-business-intro">
            <h2><?= h($sponsor['organization']) ?></h2>
            <?php wfBusinessDetails($sponsor,$business); ?>
            <?php if (!$clubPreview && $sponsorId!==$u['id'] && MemberProfiles::enabled() && Community::connectionsEnabled()): ?>
                <?php if (empty($home['connections']['enabled'])): ?><a class="wf-row-action" href="?view=profile#private-connections">Allow private connections to chat</a>
                <?php else: $connected=array_column($home['connections']['accepted'],null,'id'); ?>
                    <?php if (isset($connected[$sponsorId])): ?><a class="wf-row-action" href="?view=messages&amp;member=<?= h($sponsorId) ?>">Message</a>
                    <?php elseif (in_array($sponsorId,array_column(array_merge($home['connections']['sponsors'],$home['connections']['incoming'],$home['connections']['outgoing']),'id'),true)): ?>
                    <a class="wf-row-action" href="?view=member-profile&amp;member=<?= h($sponsorId) ?>">Connect</a>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </section>
        <?php $serviceOwner=$sponsorId; require __DIR__.'/sponsor-services.php'; ?>
    <?php elseif ($sponsor): ?>
        <h2><?= h($sponsor['organization']) ?></h2><div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
        <?php if ($sponsor['website']): ?><a target="_blank" rel="noopener noreferrer" href="<?= h($sponsor['website']) ?>">Visit website ↗</a><?php endif; ?>
    <?php else: ?><p>Profile unavailable.</p><?php endif; ?>
    <?php if ($sponsor && $u['status']==='active' && $home['community_enabled'] && MemberProfiles::enabled()): $timelineOwner=$sponsorId; require __DIR__.'/club-timeline.php'; endif; ?>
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
