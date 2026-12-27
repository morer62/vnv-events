<?php declare(strict_types=1);
$calendar=ExperienceCalendar::week(inputText($_GET,'calendar'));
$days=ExperienceCalendar::group($calendar,$map['events']);
$plans=array_column(ExperienceCalendar::upcomingPlans($home,$dashboardNow),null,'experience_id');
$weekUrl=static fn(string $date):string=>'?view=home&calendar='.$date.'#my-calendar';
$next=null;
foreach ($map['events'] as $event) {
    if ((int)$event['starts_at'] >= $calendar['until']) {
        $next=$event;
        break;
    }
}
$hasEvents=false;
?>
<section class="wf-home-calendar" id="my-calendar" aria-labelledby="wf-calendar-title">
    <header>
        <div>
            <p class="kicker">Miami time</p>
            <h2 id="wf-calendar-title">Your calendar</h2>
        </div>
        <a class="wf-lounge-text-link" href="<?= $memberActive?'?view=mine':'?view=experiences' ?>"><?= $memberActive?'My events':'Discover' ?> <?= panelIcon('arrow') ?></a>
    </header>
    <nav aria-label="Calendar week">
        <a href="<?= h($weekUrl($calendar['previous'])) ?>" aria-label="Previous week">←</a>
        <strong><?= h($calendar['label']) ?></strong>
        <a href="<?= h($weekUrl($calendar['next'])) ?>" aria-label="Next week">→</a>
    </nav>
    <div class="wf-calendar-strip">
        <?php foreach ($days as $day):
            $number=(int)substr($day['date'],-2);
            $count=count($day['events']);
            $label=$day['label'].' · '.$count.($count===1?' experience':' experiences');
        ?>
            <?php if ($count): ?>
                <a <?= $day['today']?'aria-current="date"':'' ?> href="#day-<?= h($day['date']) ?>" aria-label="<?= h($label) ?>">
            <?php else: ?>
                <span <?= $day['today']?'aria-current="date"':'' ?> aria-label="<?= h($label) ?>">
            <?php endif; ?>
                <small><?= h(substr($day['label'],0,3)) ?></small>
                <strong><?= $number ?></strong>
                <?php if ($day['events']): ?><i aria-hidden="true"></i><?php endif; ?>
            <?php if ($count): ?></a><?php else: ?></span><?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php foreach ($days as $day):
        if (!$day['events']) continue;
        $hasEvents=true; ?>
        <div class="wf-home-day" id="day-<?= h($day['date']) ?>">
            <h3><?= h($day['label']) ?></h3>
            <?php foreach ($day['events'] as $event):
                $plan=$plans[$event['id']]??null;
                $state=match($plan['status']??'') {
                    'confirmed'=>'Confirmed', 'personal'=>'My plan', 'requested'=>'Awaiting confirmation',
                    'invited'=>'Invited', 'waitlist'=>'Waitlist', default=>!empty($event['own_host'])?'Hosting':Club::CATEGORIES[$event['category']],
                }; ?>
                <a href="<?= h($eventHref($event['id'])) ?>" class="wf-home-event">
                    <time datetime="<?= h(gmdate(DATE_ATOM,(int)$event['starts_at'])) ?>"><?= h((new DateTimeImmutable('@'.$event['starts_at']))->setTimezone(new DateTimeZone('America/New_York'))->format('g:i A')) ?></time>
                    <strong><?= h($event['title']) ?></strong>
                    <span><?= h($state) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$hasEvents): ?>
        <p>No upcoming experiences this week.</p>
        <?php if ($next): $nextDay=ExperienceCalendar::week('',new DateTimeImmutable('@'.$next['starts_at'])); ?>
            <a class="wf-home-event" href="<?= h($weekUrl($nextDay['date'])) ?>">
                <span>Next experience</span><strong><?= h($next['title']) ?></strong>
                <time><?= h(ExperienceCalendar::localDate($next['starts_at'])) ?></time>
            </a>
        <?php endif; ?>
    <?php endif; ?>
    <footer>
        <?php if ($calendar['today']<$calendar['date'] || $calendar['today']>=$calendar['next']): ?><a href="?view=home#my-calendar">Back to this week</a><?php endif; ?>
        <?php if ($memberActive): ?><a href="?view=week&amp;offset=<?= ExperienceCalendar::offsetFor($calendar['first']) ?>">Open weekly agenda <?= panelIcon('arrow') ?></a><?php endif; ?>
    </footer>
</section>
