<?php
declare(strict_types=1);

$dashboardNow = time();
$sponsorHome = !$staff && !empty($home['sponsor_active']);
$memberActive = !$staff && $u['status']==='active';
$sponsorApplication = !$staff && ($home['onboarding_program'] ?? '')==='sponsor';
$dashboardLabel = match (true) {
    $admin => 'Club administration',
    $staff => 'Event team',
    $sponsorHome || $sponsorApplication => 'Vendor / Sponsor',
    default => 'The Waterfront Mom Club',
};
$nextEvent = static function (array $events): ?array {
    usort($events, static fn(array $a, array $b): int => (int)$a['starts_at'] <=> (int)$b['starts_at']);
    return $events[0] ?? null;
};
?>
<section class="wf-home" aria-labelledby="wf-home-title">
    <header class="wf-home-intro">
        <span class="wf-home-seal" aria-hidden="true">WM</span>
        <div><p class="kicker"><?= h($dashboardLabel) ?></p>
        <h1 id="wf-home-title"><?= h(match (true) {
            $admin => 'Your club, at a glance.',
            $staff => 'Your event workspace',
            $sponsorHome => 'Your sponsor workspace',
            default => 'Welcome, '.$u['name'],
        }) ?></h1></div>
    </header>

    <?php if ($admin): ?>
    <nav class="wf-home-queues" aria-label="Review queues">
        <?php foreach ([
            ['Website requests', $websiteRequests['counts']['new'] ?? null, 'mail', '?view=home&requests=new#website-requests', 'Pending review'],
            ['Member accounts', $metrics['Pending approval'], 'users', '?view=operations&section=membership&queue=applications', 'Verified · Pending approval'],
            ['Sponsor proposals', $experienceReviewCount, 'calendar', '?view=operations&section=events&mode=list&range=all&status=review&host=sponsors', 'Awaiting review'],
        ] as [$title,$count,$icon,$href,$status]): ?>
        <a class="wf-home-queue" href="<?= h($href) ?>">
            <span class="wf-home-queue-count"><?= h($count ?? '—') ?></span>
            <span><strong><?= h($title) ?></strong><small><?= h($count === null ? 'Temporarily unavailable' : $status) ?></small></span>
            <?= panelIcon($icon) ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="wf-home-actions">
        <a class="button" href="?view=operations&amp;section=events"><?= panelIcon('calendar') ?> Manage experiences</a>
        <a class="button wf-secondary" href="?view=operations&amp;section=events&amp;mode=list">Experience list</a>
        <a class="button wf-secondary" href="?view=operations&amp;section=interest-insights"><?= panelIcon('chart') ?> Interest Insights</a>
    </div>
    <?php require __DIR__.'/website-request-board.php'; ?>
    <details class="wf-home-metrics"><summary>Club totals</summary>
        <dl><?php foreach ($metrics as $label=>$value): ?><div><dt><?= h($label) ?></dt><dd><?= h($value) ?></dd></div><?php endforeach; ?></dl>
    </details>

    <?php elseif ($staff):
        $assignment = $nextEvent(array_filter($staffEvents, static fn(array $e): bool => $e['status']==='published' && (int)$e['ends_at']>$dashboardNow));
    ?>
    <section class="wf-home-card" aria-labelledby="wf-home-assignment">
        <p class="kicker">Assigned experiences</p>
        <h2 id="wf-home-assignment"><?= h($assignment['title'] ?? 'No upcoming assignments') ?></h2>
        <?php if ($assignment): ?>
        <p><time datetime="<?= h(gmdate(DATE_ATOM,(int)$assignment['starts_at'])) ?>"><?= h(eastern($assignment['starts_at'])) ?></time> · <?= h($assignment['location']) ?></p>
        <?php else: ?><p>New assignments will appear here when they are ready.</p><?php endif; ?>
        <div class="wf-home-actions">
            <?php if ($assignment): ?><a class="button" href="<?= h(experienceUrl(['details'=>$assignment['id'],'tab'=>'guests'],'#roster-results')) ?>"><?= panelIcon('users') ?> Guest list &amp; check-in</a><?php endif; ?>
            <a class="button<?= $assignment ? ' wf-secondary' : '' ?>" href="?view=operations&amp;section=events"><?= panelIcon('calendar') ?> View assignments</a>
            <a class="button wf-secondary" href="?view=operations&amp;section=events&amp;mode=list">Experience list</a>
        </div>
    </section>

    <?php elseif (!$memberActive): ?>
    <section class="wf-home-card wf-onboarding-home" aria-labelledby="wf-home-application">
        <p class="kicker">Your next step</p>
        <?php if ($u['status'] === 'expired'): ?>
        <h2 id="wf-home-application">Membership expired</h2>
        <p>Review your membership and request a renewal to regain club access.</p>
        <div class="wf-home-actions"><a class="button" href="?view=profile#membership-billing">View renewal options</a></div>
        <?php else: ?>
        <h2 id="wf-home-application"><?= h($onboarding['label'] ?? 'Profile & membership') ?></h2>
        <?php if ($onboarding): ?><p><?= h($onboarding['next']) ?></p><?php endif; ?>
        <?php if ($onboarding && $annualDirect && empty($annualDirect['verified_at'])) require __DIR__.'/annual-payment-status.php'; ?>
        <div class="wf-home-actions"><a class="button" href="?view=profile<?= $onboarding ? '#membership-billing' : '' ?>"><?= h($onboarding['cta'] ?? 'Profile & membership') ?></a></div>
        <?php endif; ?>
    </section>

    <?php elseif ($sponsorHome):
        $hosted = array_filter($hostEvents, static fn(array $e): bool => !$e['archived_at']);
        $nextHosted = $nextEvent(array_filter($hosted, static fn(array $e): bool => $e['status']==='published' && (int)$e['ends_at']>$dashboardNow));
        $proposals = array_filter($hosted, static fn(array $e): bool => $e['status']==='draft');
        $proposalPriority = ['changes'=>0,'submitted'=>1,'draft'=>2];
        usort($proposals, static fn(array $a,array $b): int => ($proposalPriority[$a['review_state']] ?? 3) <=> ($proposalPriority[$b['review_state']] ?? 3));
        $proposal = $proposals[0] ?? null;
        $proposalHref = $proposal ? '?view=hosted-experiences&details='.rawurlencode($proposal['id']).'#host-'.rawurlencode($proposal['id']) : '';
    ?>
    <section class="wf-home-card" aria-labelledby="wf-home-hosted">
        <p class="kicker"><?= $nextHosted ? 'Next hosted experience' : 'Your experience proposals' ?></p>
        <h2 id="wf-home-hosted"><?= h($nextHosted['title'] ?? $proposal['title'] ?? 'Ready for your first experience?') ?></h2>
        <?php if ($nextHosted): ?>
        <p><time datetime="<?= h(gmdate(DATE_ATOM,(int)$nextHosted['starts_at'])) ?>"><?= h(eastern($nextHosted['starts_at'])) ?></time> · <?= h($nextHosted['location']) ?></p>
        <?php elseif (!$proposal): ?><p>Share an idea with Waterfront before inviting guests.</p><?php endif; ?>
        <?php if ($proposal): ?><p class="wf-home-proposal"><span class="wf-user-badge"><?= h(match($proposal['review_state']) {
            'changes'=>'Changes requested', 'submitted'=>'In Waterfront review', default=>'Draft',
        }) ?></span><?php if ($nextHosted): ?> <a href="<?= h($proposalHref) ?>"><?= h($proposal['title']) ?></a><?php endif; ?></p><?php endif; ?>
        <div class="wf-home-actions">
            <?php if ($nextHosted): ?><a class="button" href="?view=hosted-experiences&amp;event=<?= h($nextHosted['id']) ?>#roster-results"><?= panelIcon('users') ?> Guest list &amp; check-in</a>
            <?php elseif ($proposal): ?><a class="button" href="<?= h($proposalHref) ?>">View proposal</a>
            <?php else: ?><a class="button" href="?view=hosted-experiences&amp;draft=new#new-host-experience">Propose an experience</a><?php endif; ?>
            <a class="button wf-secondary" href="?view=hosted-experiences">Hosted Experiences</a>
            <a class="button wf-secondary" href="?view=experiences">Discover Events</a>
        </div>
    </section>
    <div class="wf-home-membership"><strong>Sponsor membership active</strong>
        <a class="wf-row-action" href="?view=profile#membership-billing">Membership &amp; payments</a></div>

    <?php else:
        $reservation = $nextEvent(array_filter($home['reservations'], static fn(array $r): bool => (int)$r['ends_at']>$dashboardNow && $r['experience_status']==='published' && $r['status']!=='cancelled'));
        $featured = $reservation ?? ($home['experiences'][0] ?? null);
    ?>
    <section class="wf-home-card wf-home-member" aria-labelledby="wf-home-next">
        <div class="wf-home-member-copy">
            <p class="kicker"><?= $reservation ? 'Your next reservation' : 'Next at Waterfront' ?></p>
            <h2 id="wf-home-next"><?= h($featured['title'] ?? 'Your next club moment') ?></h2>
            <?php if ($featured): ?><p><time datetime="<?= h(gmdate(DATE_ATOM,(int)$featured['starts_at'])) ?>"><?= h(eastern($featured['starts_at'])) ?></time> · <?= h($featured['location']) ?></p>
            <?php else: ?><p>New experiences will appear here when they’re announced.</p><?php endif; ?>
            <?php if ($reservation): ?><p><span class="wf-user-badge<?= $reservation['status']==='confirmed'?' is-active':'' ?>"><?= h(match($reservation['status']) {
                'invited'=>'Invitation', 'waitlist'=>'Waiting list', 'requested'=>'Awaiting organizer confirmation', default=>ucfirst($reservation['status']),
            }) ?></span></p><?php endif; ?>
            <div class="wf-home-actions">
                <?php if ($reservation): ?><a class="button" href="?view=mine"><?= panelIcon('ticket') ?> Open My Events</a>
                <?php elseif ($featured): ?><a class="button" href="?view=experiences&amp;details=<?= h($featured['id']) ?>#discover-details">View experience</a><?php endif; ?>
                <a class="button<?= $featured ? ' wf-secondary' : '' ?>" href="?view=experiences">Discover Events</a>
                <?php if (!$reservation): ?><a class="button wf-secondary" href="?view=mine">My Events</a><?php endif; ?>
            </div>
            <div class="wf-home-membership"><div><strong>Membership active</strong>
                <?php if (($home['access_term']['state'] ?? '')==='active'): ?><small>Valid through <?= h(profileDate($home['access_term']['ends_at']-1)) ?></small><?php endif; ?></div>
                <a class="wf-row-action" href="?view=profile#membership-billing">Membership &amp; payments</a></div>
        </div>
        <figure class="wf-home-photo">
            <img src="https://waterfront.vnvevents.com/media/mimosa-cruise.webp" width="1400" height="1100" alt="Illustration of a brunch on a yacht" decoding="async">
            <figcaption>Club concept imagery</figcaption>
        </figure>
    </section>
    <?php if ($home['galleries']): ?><div class="wf-home-actions"><a class="button wf-secondary" href="?view=memories"><?= panelIcon('image') ?> Recent memories</a></div><?php endif; ?>
    <?php endif; ?>
</section>
