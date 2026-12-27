<?php
$offset = max(-52,min(52,(int)inputText($_GET,'offset')));
$monday = (new DateTimeImmutable('monday this week', new DateTimeZone('America/New_York')))
    ->setTime(0,0)->modify($offset.' weeks');
$next = $monday->modify('+1 week');
$items = $home['discovery_preview'] ? array_filter($home['experiences'],static fn(array $event):bool =>
    $event['starts_at'] >= $monday->getTimestamp() && $event['starts_at'] < $next->getTimestamp())
    : $club->week($u,$monday->getTimestamp(),$next->getTimestamp());
$states = ['confirmed'=>'Confirmed','requested'=>'Awaiting organizer confirmation',
    'invited'=>'Invitation','waitlist'=>'Waiting list'];
$counts = ['My plans'=>0,'Interested'=>0,'Explore'=>0];
$reservedByEvent=array_column($home['reservations'],null,'experience_id');
foreach ($items as &$item) {
    if ($item['method']==='paid' && isset($reservedByEvent[$item['id']])) $item['status']='confirmed';
    $item['status'] ??= '';
    $item['checked_in_at'] ??= null;
    $item['saved'] = in_array($item['id'],$interests??[],true);
    $item['planned'] = in_array($item['id'],$home['calendar_plans'],true);
    $item['ticket_note'] = $item['method']==='organizer' && in_array($item['id'],$home['external_tickets'],true);
    $item['group'] = isset($states[$item['status']]) || $item['ticket_note'] || $item['planned'] ? 'My plans' : ($item['saved'] ? 'Interested' : 'Explore');
    $counts[$item['group']]++;
}
unset($item);
?>
<section class="wf-club-events wf-week">
<?php panelPageIntro('The Waterfront Mom Club','This Week','calendar',
    $monday->format('M j').' – '.$next->modify('-1 day')->format('M j, Y').' · Miami time',
    ['url'=>'?view=mine','label'=>'My Events']); ?>
<nav class="wf-club-event-filters" aria-label="Choose a week">
    <?php if ($offset > -52): ?><a href="?view=week&amp;offset=<?= $offset-1 ?>">Previous week</a><?php endif; ?>
    <a href="?view=week"<?= $offset===0?' aria-current="page"':'' ?>>This week</a>
    <?php if ($offset < 52): ?><a href="?view=week&amp;offset=<?= $offset+1 ?>">Next week</a><?php endif; ?>
</nav>
<div class="wf-week-counts">
    <?php foreach ($counts as $label=>$count): ?><span><?= h($label) ?> <strong><?= $count ?></strong></span><?php endforeach; ?>
</div>
<?php if (!$items): ?><p>No club experiences this week. <a href="?view=experiences">Browse upcoming experiences</a></p><?php endif; ?>
<?php $highlighted=array_filter($items,static fn($event)=>$event['club_event'] && $event['ends_at']>time());
if ($highlighted): ?>
    <div class="wf-club-featured"><p class="kicker">Club highlights</p>
    <?php foreach ($highlighted as $featured): ?>
        <a class="wf-home-event wf-club-pick" href="?view=experiences&amp;details=<?= h($featured['id']) ?>#discover-details">
            <time><?= h(eastern($featured['starts_at'])) ?></time><strong><?= h($featured['title']) ?></strong>
        </a>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php $day=''; foreach ($items as $item):
    $date = $monday->setTimestamp((int)$item['starts_at']);
    $label = $date->format('l, M j');
    if ($day!==$label): $day=$label; ?><h2><?= h($day) ?></h2><?php endif;
    $planned = $item['group']==='My plans';
    $badge = $item['checked_in_at'] ? 'Arrival recorded' : ($states[$item['status']] ?? ($item['ticket_note']?'My plans · ticket noted':$item['group']));
    if ($item['status']==='requested' && $item['reported_at']) $badge='Payment reported · awaiting verification';
    if ($item['status']==='confirmed' && $item['method']==='organizer' && !$item['checked_in_at']) $badge=$item['verified_at']?'Payment verified by organizer':'Confirmed by organizer';
    ?>
    <article class="wf-club-event-card wf-week-item<?= $item['club_event']?' wf-club-pick':'' ?>" data-event="<?= h($item['id']) ?>" id="week-<?= h($item['id']) ?>">
        <time datetime="<?= h($date->format(DATE_ATOM)) ?>"><?= h($date->format('g:i A')) ?></time>
        <div><span class="wf-user-badge<?= $item['status']==='confirmed'?' is-active':'' ?>"><?= h($badge) ?></span>
            <h3><?= h($item['title']) ?></h3><p><?= h($item['location']) ?></p>
        </div>
        <div class="wf-club-event-actions">
            <?php if ((int)$item['ends_at']>time()): ?>
                <a class="wf-row-action" href="?view=experiences&amp;details=<?= h($item['id']) ?>#discover-details">View experience</a>
                <?php if ((!$planned || $item['planned']) && !$home['discovery_preview']): startForm('experience-interest',['experience'=>$item['id'],'checked'=>$item['saved']?'0':'1']);
                    button($item['saved']?'Remove from interests':'I’m interested'); endif; ?>
            <?php elseif ($planned && !$item['ticket_note']): ?><a class="wf-row-action" href="?view=mine&amp;tab=history">View history</a><?php endif; ?>
        </div>
        <?php $ticketEvent=$item; $ticketView='week'; $ticketStatus=$item['status'] ?? '';
        require __DIR__.'/member-ticket-actions.php'; ?>
    </article>
<?php endforeach; ?>
<?php if (!$home['discovery_preview'] && $home['activities']): ?>
<section id="ideas"><h2>Ideas for you</h2><p>On your own schedule. No reservation needed.</p>
    <div class="wf-club-events-grid">
    <?php foreach ($home['activities'] as $item): ?>
        <article class="wf-club-event-card">
            <p class="kicker"><?= h($home['categories'][$item['category']]) ?> · <?= h($item['area']) ?></p>
            <h3><?= h($item['title']) ?></h3><p><?= h($item['body']) ?></p>
            <?php $saved = in_array($item['id'],$home['marks'],true);
            startForm('mark',['item'=>$item['id'],'checked'=>$saved?'0':'1']); button($saved?'Remove saved idea':'Save for later'); ?>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
</section>
