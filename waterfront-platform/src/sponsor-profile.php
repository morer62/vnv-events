<?php declare(strict_types=1);
// The caller supplies the business details allowed for the current audience.
$reviewing=$u['role']==='admin';
$visitor=!$clubPreview && $sponsorId!==$u['id'];
$upcoming=$visible ? $club->experiences(true,$u['id'],$sponsorId) : [];
$serviceOwner=$sponsorId;
$reviewPage=$reviewing;
$roleLabel='The Waterfront Mom Club · Sponsor';
$photo=!empty($business['photo'])?'?view=sponsor-photo&id='.$sponsorId:'';
$actions=$reviewPage?[['?view=operations&section=users&tab=members&person='.$sponsorId.'#account-details','Edit profile','user','']]:[];
$subtitle=$reviewPage?'Hosted by '.$applicant['name']:'';
$eventUrl=static fn(string $id):string => $reviewing
    ? '?view=operations&section=events&details='.$id
    : ($clubPreview ? '?view=hosted-experiences&details='.$id : '?view=experiences&details='.$id.'#discover-details');
?>
<div class="wf-sponsor-page">
    <?php if ($clubPreview && !$reviewPage): ?>
        <div class="wf-sponsor-preview">
            <span><?= $visible?'Visible to club members':'Application preview · Only you and Level 1 can see these details.' ?></span>
            <?php if ($visible): ?><label>Share with club members
                <input type="text" readonly value="<?= h(storefrontUrl().'/index.php'.MemberProfiles::url($sponsorId)) ?>">
            </label><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php wfProfileHeader($sponsor['organization']??'Organization details pending',$roleLabel,$photo,$subtitle,$actions); ?>
    <?php if ($visitor): ?>
                <div id="sponsor-actions" class="wf-sponsor-actions">
                    <?php if (empty($home['discovery_preview'])): startForm('sponsor-follow',['sponsor'=>$sponsorId,'enabled'=>$sponsor['following']?'0':'1']);
                    button($sponsor['following']?'Unfollow':'Follow for event updates'); endif; ?>
                    <?php if (MemberProfiles::enabled() && Community::connectionsEnabled()):
                        $connections=$home['connections'];
                        if (empty($connections['enabled'])): ?><a href="?view=profile#private-connections">Enable private chat</a>
                        <?php elseif (in_array($sponsorId,array_column($connections['accepted'],'id'),true)): ?>
                            <a href="?view=messages&amp;member=<?= h($sponsorId) ?>"><?= panelIcon('chat') ?> Message</a>
                        <?php elseif (in_array($sponsorId,array_column($connections['incoming'],'id'),true)):
                            startForm('connection-response',['member'=>$sponsorId,'accept'=>'1']); button('Accept connection');
                            startForm('connection-response',['member'=>$sponsorId]); button('Decline');
                        elseif (in_array($sponsorId,array_column($connections['outgoing'],'id'),true)):
                            startForm('connection-remove',['member'=>$sponsorId]); button('Cancel request');
                        elseif (in_array($sponsorId,array_column($connections['sponsors'],'id'),true)
                            || (!empty($home['discovery_preview']) && $upcoming && $club->experienceHostPeer($u,$upcoming[0]['id']))):
                            startForm('connection-request',['member'=>$sponsorId]); button('Connect');
                        endif; ?>
                    <?php endif; ?>
                </div>
    <?php endif; ?>
    <nav class="wf-sponsor-nav" aria-label="Sponsor profile sections">
        <a href="#sponsor-about">About</a>
        <?php if ($business): ?><a href="#sponsor-services">Services</a><?php endif; ?>
        <?php if ($reviewPage): ?><a href="#membership-review">Membership</a>
        <a href="?view=operations&amp;section=sponsors&amp;person=<?= h($sponsorId) ?>&amp;listing_editor=1#partner-editor">Manage listing</a><?php endif; ?>
        <?php if ($clubPreview && !$reviewPage && (!empty($home['sponsor_review']) || !empty($home['sponsor_active']))): ?>
            <a href="?view=hosted-experiences">Hosted Experiences</a>
            <?php if ($home['host_crm']): ?><a href="?view=guest-crm">Guest CRM</a><?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($proposals) || !empty($drafts)): ?><a href="#experience-proposals">Proposals</a><?php endif; ?>
        <?php if ($visible): ?><a href="#sponsor-experiences">Experiences</a>
        <a href="#club-timeline">Updates</a><?php endif; ?>
    </nav>
    <div class="wf-sponsor-sections">
        <section id="sponsor-about" class="wf-profile-card">
            <h2>About</h2>
            <?php if ($business && $sponsor): wfBusinessDetails($sponsor,$business,true);
            elseif ($sponsor): ?><div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
                <?php if ($sponsor['website']): ?><a target="_blank" rel="noopener noreferrer" href="<?= h($sponsor['website']) ?>">Visit website ↗</a><?php endif; ?>
            <?php endif; ?>
        </section>
        <?php if ($business) require __DIR__.'/sponsor-services.php'; ?>
    </div>
    <?php if ($visible): ?>
    <section class="wf-profile-card" id="sponsor-experiences">
        <h2>Upcoming experiences</h2>
        <?php if (!$upcoming): ?><p>No upcoming experiences yet.</p>
        <?php else: ?><div class="wf-sponsor-events">
            <?php foreach ($upcoming as $event): ?>
                <article>
                    <?php if ($event['has_cover']): ?>
                    <a href="<?= h($eventUrl($event['id'])) ?>" aria-label="<?= h('Open '.$event['title']) ?>">
                        <img loading="lazy" src="?view=experience-photo&amp;id=<?= h($event['id']) ?>&amp;slot=0" alt="">
                    </a>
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
    endif;
    ?>
</div>
