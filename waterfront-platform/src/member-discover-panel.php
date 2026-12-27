<?php
$categories=array_intersect_key($home['categories'],array_flip(array_column($home['experiences'],'category')));
$visible=$category===''?$home['experiences']:array_filter($home['experiences'],static fn(array $event):bool=>$event['category']===$category);
$clubOnly=inputText($_GET,'club')==='1';
if ($clubOnly) $visible=array_filter($visible,static fn($event)=>$event['club_event']);
usort($visible,static fn($a,$b)=>(int)$b['club_event']<=>(int)$a['club_event']);
?>
<?php if ($categories): ?><nav class="wf-club-event-filters" aria-label="Experience categories">
    <a href="?view=experiences&amp;club=1"<?= $clubOnly?' aria-current="page"':'' ?>>Club events</a>
    <a href="?view=experiences"<?= !$clubOnly && $category===''?' aria-current="page"':'' ?>>All experiences</a>
    <?php foreach ($categories as $key=>$label): ?>
        <a href="?view=experiences&amp;category=<?= h($key) ?>"<?= $category===$key?' aria-current="page"':'' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
</nav><?php endif; ?>
<div class="wf-club-events-grid" id="discover-table" role="region" aria-label="Upcoming club experiences">
<?php if (!$visible): ?><article class="wf-club-event-card wf-club-event-empty"><h2>No upcoming experiences</h2>
<p><?= $category!==''?'There are no published experiences in this category.':'New experiences will appear here once they’re published.' ?></p>
<?php if ($category!==''): ?><a class="wf-row-action" href="?view=experiences">View all experiences</a><?php endif; ?></article><?php endif; ?>
<?php foreach ($visible as $item):
    $date=(new DateTimeImmutable('@'.(int)$item['starts_at']))->setTimezone(new DateTimeZone('America/New_York'));
    $status=$reservationsPerEvent[$item['id']]['status'] ?? '';
    $kind=match($item['method']) {'paid'=>'Tickets available','free'=>'Free RSVP','organizer'=>'Organizer registration','manual'=>'Complimentary tickets',default=>'Registration details'};
?>
<article class="wf-club-event-card<?= $item['club_event']?' wf-club-pick':'' ?>">
    <?php if (!empty($item['has_cover'])): ?>
        <a href="<?= h($discoveryUrl.'&details='.$item['id']) ?>#discover-details" aria-label="<?= h('Open '.$item['title']) ?>">
            <img class="wf-event-thumb" src="?view=experience-photo&amp;id=<?= h($item['id']) ?>&amp;slot=0" alt="" loading="lazy">
        </a>
    <?php endif; ?>
    <div class="wf-club-event-card-top">
        <span class="wf-club-event-date" aria-hidden="true"><span><?= h($date->format('M')) ?></span><strong><?= h($date->format('j')) ?></strong></span>
        <span class="wf-club-event-category"><?= $item['club_event']?'Club event · ':'' ?><?= h($home['categories'][$item['category']] ?? '') ?></span>
    </div>
    <h2><?= h($item['title']) ?></h2>
    <?php if (!empty($item['host_organization'])): ?><p><?= h($item['host_organization']) ?></p><?php endif; ?>
    <div class="wf-club-event-facts"><p><?= panelIcon('calendar') ?><time datetime="<?= h($date->format(DATE_ATOM)) ?>"><?= h(eastern($item['starts_at'])) ?></time></p>
        <p><?= panelIcon('pin') ?><?= h($item['location']) ?></p></div>
    <?php $ticketEvent=$item; $ticketView='discover'; $ticketStatus=$status;
    require __DIR__.'/member-ticket-actions.php'; ?>
    <div class="wf-club-event-actions">
        <span class="wf-user-badge<?= $status==='confirmed'?' is-active':'' ?>"><?= h(match($status) {
            'confirmed'=>!empty($reservationsPerEvent[$item['id']]['verified_at'])?'Payment verified':'Confirmed',
            'waitlist'=>'Waitlisted','invited'=>'Invited',
            'requested'=>!empty($reservationsPerEvent[$item['id']]['reported_at'])?'Payment reported':'Awaiting confirmation',
            default=>$ticketSaved || in_array($item['id'],$home['calendar_plans'],true)?'My plans':(in_array($item['id'],$interests??[],true)?'Interested':$kind),
        }) ?></span>
        <a class="wf-row-action" href="<?= h($discoveryUrl.'&details='.$item['id']) ?>#discover-details" aria-label="<?= h('View experience: '.$item['title']) ?>">View experience <span aria-hidden="true">↗</span></a>
    </div>
</article>
<?php endforeach; ?>
</div>
