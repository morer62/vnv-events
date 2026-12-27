<?php declare(strict_types=1);
$clubPreview=($peerProfile['relation']??'')==='self';
$sponsorId=$peerProfile['id']??inputText($_GET,'person');
$directory=array_column($home['sponsor_directory'],null,'user_id');
if (!empty($home['discovery_preview']) && !$clubPreview && isset($sponsorProfile)) $directory[$sponsorId]=$sponsorProfile;
if ($sponsorId!==''):
    $sponsor=$clubPreview ? $home['sponsor_profile'] : ($directory[$sponsorId] ?? null);
    $business=$sponsor ? $club->sponsors()->details($u,$sponsorId,$clubPreview) : null;
    ?>
    <p><a href="<?= $clubPreview?'?view=profile':'?view=sponsors' ?>"><?= $clubPreview?'← My profile':'← Club sponsors' ?></a></p>
    <?php if ($sponsor):
        $visible=!$clubPreview || $home['sponsor_active'] || !empty($publishedSponsor);
        $applicationPreview=$clubPreview && $u['status']==='pending' && !$visible;
        if ($applicationPreview) $business=$club->sponsors()->details($u,$sponsorId);
        $drafts=$clubPreview && (!empty($home['sponsor_drafts']) || !empty($home['sponsor_review']) || !empty($home['sponsor_active']))
            ? array_filter($club->hostedExperiences($u),static fn(array $event):bool=>$event['status']==='draft' && !$event['archived_at']) : [];
        require __DIR__.'/sponsor-profile.php';
        if ($drafts): ?>
            <section class="wf-profile-card wf-review-proposals" id="experience-proposals">
                <h2>Experience proposals</h2>
                <ul class="wf-sponsor-review-list">
                <?php foreach ($drafts as $draft): ?>
                    <li><a href="?view=hosted-experiences&amp;details=<?= h($draft['id']) ?>"><?= h($draft['title']) ?></a>
                        <span><?= h(ExperienceCalendar::localDate($draft['starts_at'])) ?> · <?= $draft['id']===($business['first_experience_id']??null)?'First experience · ':'' ?><?= h(match($draft['review_state']) {
                            'submitted'=>'Awaiting review','changes'=>'Changes requested',default=>'Draft'
                        }) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            </section>
        <?php endif;
    else: ?><p>Profile unavailable.</p><?php endif; ?>
<?php else: ?>
    <div class="activity-grid">
        <?php foreach ($directory as $sponsor): ?>
        <article class="wf-block">
            <h2><?= h($sponsor['organization']) ?></h2>
            <div class="wf-profile-bio"><?= wfRich($sponsor['description']) ?></div>
            <a class="wf-row-action" href="<?= h(MemberProfiles::url($sponsor['user_id'])) ?>">View profile</a>
            <?php if ($sponsor['website']): ?><a href="<?= h($sponsor['website']) ?>" target="_blank" rel="nofollow noopener noreferrer">Visit website ↗</a><?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
