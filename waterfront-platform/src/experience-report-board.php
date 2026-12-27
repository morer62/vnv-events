<?php
declare(strict_types=1);

$reportUrl = static function (array $changes = []) use ($admin,$reportScope,$reportState): string {
    $params = $admin ? ['view'=>'operations','section'=>'reports','state'=>$reportState] : ['view'=>'reports'];
    $params['experience'] = $reportScope;
    return '?'.http_build_query(array_filter(array_replace($params,$changes)),'','&',PHP_QUERY_RFC3986);
};
?>
<section class="wf-block wf-report-board" aria-label="Private experience reports">
    <?php if ($reportScope!==''): ?>
        <a class="wf-row-action" href="<?= h($reportUrl(['experience'=>'','state'=>''])) ?>">← All experiences</a>
    <?php endif; ?>
    <?php if ($admin): ?>
        <p>Review private feedback from guests. Open a case when a concern needs follow-up, then close it once you’ve addressed it.</p>
        <nav class="wf-request-tabs" aria-label="Report status">
            <?php foreach ([''=>'All reports'] + Club::REPORT_STATES as $state=>$label): ?>
                <a href="<?= h($reportUrl(['state'=>$state])) ?>"<?= $reportState===$state?' aria-current="page"':'' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php else: ?>
        <?php foreach ($reportable as $event): ?>
            <?php if ($event['incident_id']): continue; endif; ?>
            <div class="wf-report-invite">
                <div><strong><?= h($event['title']) ?></strong><small><?= h(eastern($event['starts_at'])) ?></small></div>
                <a class="button wf-secondary" href="<?= h($reportUrl(['experience'=>$event['id'],'write'=>1])) ?>">
                    <?= $event['feedback_id']?'Report an incident':'Share feedback' ?>
                </a>
            </div>
        <?php endforeach; ?>
        <h2>Sent to Waterfront</h2>
    <?php endif; ?>
    <?php if (!$reportBoard['items']): ?>
        <p><?= $admin?'No reports in this view.':'You haven’t sent any reports here yet.' ?></p>
    <?php endif; ?>
    <ul class="wf-request-list">
        <?php foreach ($reportBoard['items'] as $report):
            $status = $report['status'];
            $incident = $report['kind']==='incident';
            $label = $incident ? 'Incident' : Club::EXPERIENCE_RATINGS[$report['rating']];
        ?>
        <li id="report-<?= h($report['id']) ?>" class="wf-report-card">
            <div class="wf-report-invite">
                <div>
                    <p class="kicker"><?= h($report['organization'] ?? 'The Waterfront Mom Club') ?></p>
                    <h3><?= h($report['title']) ?></h3>
                    <small><?= h(eastern($report['starts_at'])) ?></small>
                </div>
                <span class="wf-request-role <?= $status==='open'?'is-sponsor':'is-member' ?>">
                    <?= h($status==='received'?'Received':Club::REPORT_STATES[$status].' case') ?>
                </span>
            </div>
            <p><strong><?= h($label) ?></strong> · Sent <?= h(eastern($report['created_at'])) ?></p>
            <?php if ($report['message']!==''): ?><p class="wf-report-message"><?= h($report['message']) ?></p><?php endif; ?>
            <?php if ($report['reviewed_at']): ?><small>Case <?= h($status) ?> · <?= h(eastern($report['reviewed_at'])) ?></small><?php endif; ?>
            <?php if ($admin): ?>
                <div class="wf-report-invite">
                    <div><small>Reported by</small><strong><?= h($report['reporter']) ?></strong>
                        <a href="mailto:<?= h($report['contact']) ?>"><?= h($report['contact']) ?></a>
                    </div>
                    <div class="wf-request-actions">
                        <?php if ($report['host_id']): ?>
                            <a class="button wf-secondary" href="?view=operations&amp;section=users&amp;tab=members&amp;person=<?= h($report['host_id']) ?>">Review sponsor</a>
                        <?php endif; ?>
                        <?php startForm('experience-case',['report'=>$report['id'],'from'=>$status,'to'=>$status==='open'?'closed':'open']); ?>
                        <?php button(match($status) {'open'=>'Close case','closed'=>'Reopen case',default=>'Open case'}); ?>
                    </div>
                </div>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($reportBoard['pages']>1): ?>
        <nav class="wf-request-tabs" aria-label="Report pages">
            <?php if ($reportBoard['page']>1): ?><a href="<?= h($reportUrl(['page'=>$reportBoard['page']-1])) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= $reportBoard['page'] ?> of <?= $reportBoard['pages'] ?></span>
            <?php if ($reportBoard['page']<$reportBoard['pages']): ?><a href="<?= h($reportUrl(['page'=>$reportBoard['page']+1])) ?>">Next →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
