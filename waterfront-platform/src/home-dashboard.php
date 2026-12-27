<?php
declare(strict_types=1);

$dashboardNow = time();
$nextEvent = static function (array $events): ?array {
    usort($events, static fn(array $a, array $b): int => (int)$a['starts_at'] <=> (int)$b['starts_at']);
    return $events[0] ?? null;
};
if (!$staff) {
    require __DIR__.'/member-home.php';
    return;
}
?>
<section class="wf-home" aria-labelledby="wf-home-title">
    <header class="wf-home-intro">
        <span class="wf-home-seal" aria-hidden="true">WM</span>
        <div><p class="kicker"><?= $admin ? 'Club administration' : 'Event team' ?></p>
        <h1 id="wf-home-title"><?= $admin ? 'Your club, at a glance.' : 'Your event workspace' ?></h1></div>
    </header>

    <?php if ($admin): ?>
    <nav class="wf-home-queues" aria-label="Review queues">
        <?php foreach ([
            ['Website requests', $websiteRequests['counts']['new'] ?? null, 'mail', '?view=home&requests=new#website-requests', 'Pending review'],
            ['Memberships', $metrics['Pending approval'], 'users', '?view=operations&section=membership&queue=applications', 'Members & sponsors · Pending'],
            ['Sponsor proposals', array_sum($proposalCounts), 'calendar', '?view=operations&section=events&mode=list&range=all&status=proposals&host=sponsors',
                $proposalCounts['submitted'].' awaiting review · '.$proposalCounts['draft'].' drafts'.($proposalCounts['changes']?' · '.$proposalCounts['changes'].' returned':'')],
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
        <a class="button wf-secondary" href="?view=operations&amp;section=reports<?= $openExperienceCases?'&amp;state=open':'' ?>">
            <?= panelIcon('chat') ?> Experience reports<?= $openExperienceCases?' · '.$openExperienceCases.' open':'' ?>
        </a>
        <?php if ($home['club_chat']): ?><a class="button wf-secondary" href="?view=club-chat"><?= panelIcon('chat') ?> Club messages</a><?php endif; ?>
        <a class="button wf-secondary" href="?view=operations&amp;section=interest-insights"><?= panelIcon('chart') ?> Interest Insights</a>
    </div>
    <?php require __DIR__.'/website-request-board.php'; ?>
    <?php require __DIR__.'/club-totals.php'; ?>

    <?php else:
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

    <?php endif; ?>
</section>
