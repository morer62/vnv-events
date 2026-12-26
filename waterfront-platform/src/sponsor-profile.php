<?php declare(strict_types=1);
// The member view, the owner's preview and Level 1 use the same visibility-filtered business details.
$reviewing=$u['role']==='admin';
$visitor=!$clubPreview && $sponsorId!==$u['id'];
$upcoming=$visible ? $club->experiences(true,$u['id'],$sponsorId) : [];
$serviceOwner=$sponsorId;
$eventUrl=static fn(string $id):string => $reviewing
    ? '?view=operations&section=events&details='.$id
    : '?view=experiences&details='.$id.'#discover-details';
?>
<div class="wf-sponsor-page">
    <?php if ($clubPreview): ?>
        <div class="wf-sponsor-preview">
            <span><?= $visible?'Visible to club members':'Preview · Awaiting publication' ?></span>
            <?php if ($reviewing): ?><a href="#sponsor-management">Review application ↓</a>
            <?php elseif ($visible): ?><label>Share with club members
                <input type="text" readonly value="<?= h(storefrontUrl().'/index.php?view=sponsors&person='.$sponsorId) ?>">
            </label><?php endif; ?>
        </div>
    <?php endif; ?>
    <header class="wf-business-profile wf-sponsor-heading">
        <?php if ($business['photo'] ?? false): ?>
            <img class="wf-sponsor-photo" src="?view=sponsor-photo&amp;id=<?= h($sponsorId) ?>" alt="<?= h($sponsor['organization']) ?>">
        <?php else: ?><span class="wf-sponsor-monogram" aria-hidden="true"><?= h(memberInitials($sponsor['organization'])) ?></span><?php endif; ?>
        <div class="wf-business-intro">
            <p class="kicker">The Waterfront Mom Club · <?= !empty($business['vendor'])?'Experience host':'Sponsor' ?></p>
            <h2><?= h($sponsor['organization']) ?></h2>
            <?php if ($visitor): ?>
                <div class="wf-sponsor-actions">
                    <?php startForm('sponsor-follow',['sponsor'=>$sponsorId,'enabled'=>$sponsor['following']?'0':'1']);
                    button($sponsor['following']?'Unfollow':'Follow for event updates'); ?>
                    <?php if (MemberProfiles::enabled() && Community::connectionsEnabled()):
                        $connections=$home['connections'];
                        if (empty($connections['enabled'])): ?><a href="?view=profile#private-connections">Enable private chat</a>
                        <?php elseif (in_array($sponsorId,array_column($connections['accepted'],'id'),true)): ?>
                            <a href="?view=messages&amp;member=<?= h($sponsorId) ?>"><?= panelIcon('chat') ?> Message</a>
                        <?php elseif (in_array($sponsorId,array_column(array_merge($connections['sponsors'],$connections['incoming'],$connections['outgoing']),'id'),true)): ?>
                            <a href="?view=member-profile&amp;member=<?= h($sponsorId) ?>">Connect</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <nav class="wf-sponsor-nav" aria-label="Sponsor profile sections">
        <a href="#sponsor-about">About</a>
        <?php if ($business): ?><a href="#sponsor-services">Services</a><?php endif; ?>
        <a href="#sponsor-experiences">Experiences</a>
        <a href="#club-timeline">Updates</a>
    </nav>
    <div class="wf-sponsor-sections">
        <section id="sponsor-about" class="wf-profile-card">
            <h2>About</h2>
            <?php if ($business): wfBusinessDetails($sponsor,$business,true);
            else: ?><div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
                <?php if ($sponsor['website']): ?><a target="_blank" rel="noopener noreferrer" href="<?= h($sponsor['website']) ?>">Visit website ↗</a><?php endif; ?>
            <?php endif; ?>
        </section>
        <?php if ($business) require __DIR__.'/sponsor-services.php'; ?>
    </div>
    <section class="wf-profile-card" id="sponsor-experiences">
        <h2>Upcoming experiences</h2>
        <?php if (!$upcoming): ?><p>No upcoming experiences yet.</p>
        <?php else: ?><div class="wf-sponsor-events">
            <?php foreach ($upcoming as $event): ?>
                <article>
                    <?php if ($event['has_cover']): ?>
                    <img loading="lazy" src="?view=experience-photo&amp;id=<?= h($event['id']) ?>&amp;slot=0" alt="<?= h($event['title']) ?>">
                    <?php endif; ?>
                    <div>
                        <time datetime="<?= h(gmdate(DATE_ATOM,(int)$event['starts_at'])) ?>"><?= h(ExperienceCalendar::localDate($event['starts_at'])) ?></time>
                        <h3><?= h($event['title']) ?></h3>
                        <p><?= h($event['location']) ?></p>
                        <a class="wf-row-action" href="<?= h($eventUrl($event['id'])) ?>">View experience ↗</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div><?php endif; ?>
    </section>
    <?php
    $timelineOwner=$sponsorId;
    $sponsorActivity=true;
    require __DIR__.'/club-timeline.php';
    ?>
</div>
