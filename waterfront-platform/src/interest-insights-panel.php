<?php
declare(strict_types=1);

$insights=$club->websiteRequests()->interestInsights($u,inputText($_GET,'period'),inputText($_GET,'county'));
$countyLabel=static fn(string $county): string=>match($county) {''=>'All counties','unassigned'=>'No configured county',default=>$county};
?>
<div class="wf-insights">
    <p>Compare what prospective members are looking for with the categories proposed by potential partners.</p>
    <form method="get" class="wf-insights-filters">
        <input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="interest-insights">
        <div class="wf-insights-field"><label for="wf-insights-period">Period</label><select name="period" id="wf-insights-period">
        <?php foreach (WebsiteRequests::INSIGHT_PERIODS as $key=>$label): ?>
            <option value="<?= h($key) ?>"<?= (string)$key===$insights['period']?' selected':'' ?>><?= h($label) ?></option>
        <?php endforeach; ?></select></div>
        <div class="wf-insights-field"><label for="wf-insights-county">County</label><select name="county" id="wf-insights-county">
        <?php foreach (['',...$insights['counties'],'unassigned'] as $county): ?>
            <option value="<?= h($county) ?>"<?= $county===$insights['county']?' selected':'' ?>><?= h($countyLabel($county)) ?></option>
        <?php endforeach; ?></select></div>
        <button type="submit">Apply filters</button>
    </form>
    <div class="wf-insights-panels">
        <?php foreach ($insights['groups'] as $key=>$group): $member=$key==='member'; ?>
        <section class="wf-block wf-insights-panel" aria-labelledby="wf-insights-<?= h($key) ?>">
            <p class="kicker"><?= $member?'Member intake':'Partner intake' ?></p>
            <h2 id="wf-insights-<?= h($key) ?>"><?= $member?'Member interests':'Partner proposal categories' ?></h2>
            <dl class="wf-insights-totals">
                <div><dt><?= $member?'Unique respondents':'Unique submitting contacts' ?></dt><dd><?= number_format($group['responses']) ?></dd></div>
                <div><dt><?= $member?'Selected interests':'Selected categories' ?></dt><dd><?= number_format($group['selections']) ?></dd></div>
            </dl>
            <?php if (!$group['answered']): ?>
            <p>No selections recorded for these filters.</p>
            <?php else: ?>
            <ul class="wf-insights-bars">
            <?php foreach ($group['counts'] as $interest=>$count):
                $share=100*$count/$group['responses'];
            ?>
                <li>
                    <div><span><?= h($group['labels'][$interest]) ?></span><strong><?= number_format($count) ?> · <?= number_format($share,1) ?>%</strong></div>
                    <meter aria-hidden="true" min="0" max="<?= $group['responses'] ?>" value="<?= $count ?>"><?= $count ?>/<?= $group['responses'] ?></meter>
                </li>
            <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php if ($missing=$group['responses']-$group['answered']): ?><p><?= number_format($missing) ?> without a selection.</p><?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div>
    <details class="wf-block wf-insights-counties">
        <summary>Compare response counts by county</summary>
        <p>County totals cover the selected period, before the county filter.</p>
        <?php if (!$insights['areas']): ?><p>No responses for this period.</p>
        <?php else: ?><div class="wf-table-wrap" role="region" aria-label="County response totals" tabindex="0">
        <table class="wf-user-table"><thead><tr><th scope="col">County</th><th scope="col">Member interest</th><th scope="col">Partner proposals</th></tr></thead><tbody>
        <?php foreach ($insights['areas'] as $county=>$totals): ?>
            <tr><th scope="row"><?= h($countyLabel($county)) ?></th><td><?= number_format($totals['member']) ?></td><td><?= number_format($totals['sponsor']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </details>
    <p class="wf-insights-method">Each group counts the latest non-archived website response per email in the selected period. A person can select more than one option, so percentages within a group can add up to more than 100%. Partner proposals are not confirmed experiences.</p>
</div>
