<?php
declare(strict_types=1);
$showArchive=$admin && inputText($_GET,'archived')==='1';
$mode=$showArchive || inputText($_GET,'mode')==='list'?'list':'calendar';
$week=ExperienceCalendar::week(inputText($_GET,'week'));
$weekOnly=$mode==='calendar' || inputText($_GET,'range')==='week';
$hosts=[''=>'All hosts','waterfront'=>'Waterfront','sponsors'=>'All sponsors'];
if ($admin) foreach ($club->experienceHosts($u) as $host) $hosts[$host['user_id']]=$host['organization'];
$host=inputText($_GET,'host');
if (!$admin || !isset($hosts[$host])) $host='';
$status=inputText($_GET,'status');
if (!isset(ExperienceCalendar::STATUSES[$status]) || (!$admin && $status==='proposals')) $status='';
$reviewQueue=$mode==='list' && !$showArchive && $status==='review';
$proposals=$mode==='list' && !$showArchive && $status==='proposals';
if ($proposals) {
    $weekOnly=false;
    if ($host==='waterfront' || $host==='') $host='sponsors';
}
$scheduleFilterCount=(int)($host!=='')+(int)($status!=='')+(int)($mode==='list' && $weekOnly);
$schedule=$club->workspaceEvents($u,$showArchive,$host,$status,$weekOnly?$week:null,(int)inputText($_GET,'page'));
$events=$schedule['items'];
$calendarLink=static fn(array $params=[])=>experienceUrl($params+['mode'=>$mode,'week'=>$week['date'],'host'=>$host,'status'=>$status,'page'=>null]);
$selectionLink=static fn(string $id)=>experienceUrl(['details'=>$id,'mode'=>$mode,'week'=>$week['date'],'host'=>$host,'status'=>$status],'#experience-'.$id);
?>
<nav class="wf-user-tabs" aria-label="Experience views">
    <a href="<?= h($calendarLink(['mode'=>'calendar','archived'=>null,'range'=>'week','status'=>$reviewQueue||$proposals?null:$status])) ?>"<?= $mode==='calendar'?' aria-current="page"':'' ?>><?= panelIcon('calendar') ?> Calendar</a>
    <a href="<?= h($calendarLink(['mode'=>'list','archived'=>null,'range'=>'all','status'=>$reviewQueue||$proposals?null:$status])) ?>"<?= $mode==='list'&&!$showArchive&&!$reviewQueue&&!$proposals?' aria-current="page"':'' ?>>List</a>
    <?php if ($admin): $counts=$club->proposalCounts($u); ?>
    <a href="<?= h($calendarLink(['mode'=>'list','archived'=>null,'range'=>'all','status'=>'proposals','host'=>'sponsors'])) ?>"<?= $proposals?' aria-current="page"':'' ?>>Sponsor proposals <span class="wf-user-badge"><?= array_sum($counts) ?></span></a>
    <?php endif; ?>
    <?php if ($admin): ?><a href="<?= h($calendarLink(['mode'=>'list','archived'=>null,'range'=>'all','status'=>'review','host'=>'sponsors'])) ?>"<?= $reviewQueue?' aria-current="page"':'' ?>>Proposals awaiting review <span class="wf-user-badge"><?= $counts['submitted'] ?></span></a><?php endif; ?>
    <?php if ($admin): ?><a href="<?= h($calendarLink(['mode'=>'list','archived'=>'1','range'=>'all','status'=>null])) ?>"<?= $showArchive?' aria-current="page"':'' ?>>Archived</a><?php endif; ?>
</nav>
<div class="wf-calendar-controls">
    <?php if ($proposals): ?><div class="wf-calendar-heading"><h2>Sponsor proposals</h2>
        <span>Drafts include experiences saved during signup. Review the first experience in the membership application. Hosts can submit other drafts after activation.</span></div>
    <?php elseif ($reviewQueue): ?><div class="wf-calendar-heading"><h2>Sponsor proposals</h2><span>Open a proposal to edit it, request changes, or approve it by publishing.</span></div>
    <?php elseif ($weekOnly): ?><div class="wf-calendar-heading"><h2><?= h($week['label']) ?></h2><span>Miami time</span></div>
    <?php endif; if ($weekOnly): ?>
    <nav class="wf-row-actions" aria-label="Experience week">
        <a class="wf-row-action" href="<?= h($calendarLink(['week'=>$week['previous']])) ?>">← Previous week</a>
        <a class="wf-row-action" href="<?= h($calendarLink(['week'=>$week['today']])) ?>">Today</a>
        <a class="wf-row-action" href="<?= h($calendarLink(['week'=>$week['next']])) ?>">Next week →</a>
    </nav><?php elseif (!$reviewQueue): ?><div class="wf-calendar-heading"><h2><?= $showArchive?'Archived experiences':'All dates' ?></h2><span>Miami time</span></div><?php endif; ?>
    <details class="wf-list-filters">
    <summary><span><?= panelIcon('settings') ?> Experience filters</span><?php if ($scheduleFilterCount): ?><small><?= $scheduleFilterCount ?> active</small><?php endif; ?></summary>
    <form class="wf-calendar-filter" method="get">
        <input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="events">
        <input type="hidden" name="mode" value="<?= h($mode) ?>">
        <?php if ($showArchive): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
        <?php if ($mode==='list'): ?><label>Date range<select name="range"><option value="all"<?= !$weekOnly?' selected':'' ?>>All dates</option><option value="week"<?= $weekOnly?' selected':'' ?>>Selected week</option></select></label><?php endif; ?>
        <label>Week of <input type="date" name="week" value="<?= h($week['date']) ?>"></label>
        <?php if ($admin): ?><label for="wf-experience-host"><span id="wf-experience-host-title">Hosted by</span><select name="host" id="wf-experience-host" aria-labelledby="wf-experience-host-title">
            <?php foreach ($hosts as $key=>$label): ?><option value="<?= h($key) ?>"<?= $host===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label><?php endif; ?>
        <label>Status<select name="status"><option value="">All statuses</option>
            <?php foreach (ExperienceCalendar::STATUSES as $key=>$label): ?><option value="<?= h($key) ?>"<?= $status===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label><div class="wf-filter-actions"><button>Filter experiences</button><?php if ($scheduleFilterCount): ?><a class="wf-row-action" href="<?= h($calendarLink(['host'=>null,'status'=>null,'range'=>$mode==='calendar'?'week':'all'])) ?>">Clear filters</a><?php endif; ?></div>
    </form>
    </details>
</div>
<?php if ($mode==='calendar'): ?>
<?php if (!$events): ?><p role="status">No experiences in this week. <a href="<?= h($calendarLink(['mode'=>'list','range'=>'all'])) ?>">View all dates</a></p><?php endif; ?>
<div class="wf-calendar-scroll" id="experience-calendar" role="region" aria-label="Weekly experience calendar" tabindex="0" data-wf-horizontal>
<div class="wf-calendar-grid">
    <?php foreach (ExperienceCalendar::group($week,$events) as $day): ?>
    <section class="wf-calendar-day" aria-labelledby="day-<?= h($day['date']) ?>">
        <h3 id="day-<?= h($day['date']) ?>"><time datetime="<?= h($day['date']) ?>"<?= $day['today']?' aria-current="date"':'' ?>><?= h($day['label']) ?></time></h3>
        <?php foreach ($day['events'] as $item): ?>
        <a class="wf-calendar-event" href="<?= h($selectionLink($item['id'])) ?>">
            <time datetime="<?= h(gmdate(DATE_ATOM,(int)$item['starts_at'])) ?>"><?= h((new DateTimeImmutable('@'.(int)$item['starts_at']))->setTimezone(new DateTimeZone('America/New_York'))->format('g:i A')) ?></time>
            <strong><?= h($item['title']) ?></strong>
            <small><?= h($item['location']) ?><?php if ($admin): ?> · <?= h($item['host_organization'] ?? 'Waterfront') ?><?php endif; ?></small>
            <span class="wf-user-badge<?= $item['status']==='published'?' is-active':'' ?>"><?= h($experienceStatus($item)) ?></span>
        </a>
        <?php endforeach; if (!$day['events']): ?><p>No experiences</p><?php endif; ?>
    </section>
    <?php endforeach; ?>
</div></div>
<?php else: ?>
<div id="experiences-table" class="wf-table-wrap wf-focus-table" role="region" aria-label="Experiences" tabindex="0">
<table class="wf-user-table wf-list-wide"><thead><tr><th scope="col">Experience</th><th scope="col"<?= $reviewQueue?'':' aria-sort="ascending"' ?>>When (ET)</th>
<th scope="col">Category</th><?php if ($admin): ?><th scope="col">Hosted by</th><?php endif; ?>
<?php if ($reviewQueue): ?><th scope="col" aria-sort="ascending">Submitted (ET)</th><?php endif; ?>
<th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($events as $item): ?>
<tr><td><strong><?= h($item['title']) ?></strong><br><small><?= h($item['location']) ?></small></td><td><?= h(eastern($item['starts_at'])) ?></td>
<td><?= h(Club::CATEGORIES[$item['category']] ?? '') ?></td><?php if ($admin): ?><td><?= h($item['host_organization'] ?? 'Waterfront') ?></td><?php endif; ?>
<?php if ($reviewQueue): ?><td><?= empty($item['host_submitted_at']) ? '—' : h(eastern($item['host_submitted_at'])) ?></td><?php endif; ?>
<td><span class="wf-user-badge<?= $item['status']==='published'?' is-active':'' ?>"><?= h($experienceStatus($item)) ?></span></td>
<td><a class="wf-row-action" href="<?= h($selectionLink($item['id'])) ?>">Open details</a>
    <?php if ($proposals && $item['host_user_id'] && $item['host_review_state']==='draft'): ?>
        <a class="wf-row-action" href="?view=operations&amp;section=membership&amp;queue=<?= $item['host_account_status']==='pending'?'applications':'history' ?>&amp;person=<?= h($item['host_user_id']) ?>#membership-dossier">View membership</a>
    <?php endif; ?>
</td></tr>
<?php endforeach; if (!$events): ?><tr><td colspan="<?= ($admin?6:5)+(int)$reviewQueue ?>"><?= $reviewQueue?'No proposals match your filters.':'No experiences to display.' ?></td></tr><?php endif; ?>
</tbody></table></div>
<?php if (!$weekOnly && ($schedule['page']>1 || $schedule['more'])): ?>
<nav class="wf-row-actions wf-calendar-pagination" aria-label="Experience pages">
<?php if ($schedule['page']>1): ?><a class="wf-row-action" href="<?= h($calendarLink(['page'=>$schedule['page']-1])) ?>">Previous page</a><?php endif; ?>
<span>Page <?= h($schedule['page']) ?></span>
<?php if ($schedule['more']): ?><a class="wf-row-action" href="<?= h($calendarLink(['page'=>$schedule['page']+1])) ?>">Next page</a><?php endif; ?>
</nav><?php endif; endif; ?>
