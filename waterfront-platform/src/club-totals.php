<?php declare(strict_types=1);
$total=inputText($_GET,'total');
$selectedTotal=Club::TOTALS[$total] ?? null;
$link=static fn(string $key,int $page=1):string=>'?view=home&total='.$key.'&total_page='.$page.'#club-totals';
?>
<details class="wf-home-metrics" id="club-totals"<?= $selectedTotal?' open':'' ?>>
    <summary>Club totals</summary>
    <p>Choose a total to see its records. Member counts include sponsors. Reservations and arrivals count each guest per experience, including archived events.</p>
    <dl>
        <?php foreach (Club::TOTALS as $key=>$label): ?>
            <div><dt><a href="<?= h($link($key)) ?>" <?= $key===$total?'aria-current="page"':'' ?>>
                <?= h($label) ?> <strong><?= (int)$metrics[$label] ?></strong>
            </a></dt></div>
        <?php endforeach; ?>
    </dl>
    <?php if ($selectedTotal):
        $count=$metrics[$selectedTotal];
        $pages=max(1,(int)ceil($count/30));
        $page=min($pages,max(1,(int)inputText($_GET,'total_page')));
        $rows=$club->totalRecords($u,$total,$page);
        $reservation=in_array($total,['confirmed','arrivals'],true);
        $event=$reservation || $total==='upcoming';
    ?>
        <h3><?= h($selectedTotal) ?> · <?= $count ?></h3>
        <?php if (!$rows): ?><p>No records in this view.</p>
        <?php else: ?>
        <div class="wf-table-wrap wf-focus-table" role="region" aria-label="<?= h($selectedTotal) ?>" tabindex="0">
            <table class="wf-user-table"><thead><tr>
                <?php if ($total!=='upcoming'): ?><th scope="col"><?= $reservation?'Guest':'Account' ?></th><?php endif; ?>
                <?php if ($event): ?><th scope="col">Experience</th><th scope="col">Date</th><?php endif; ?>
                <th scope="col">Status</th>
                <?php if ($reservation): ?><th scope="col">Check-in</th><?php endif; ?>
            </tr></thead><tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php if ($total!=='upcoming'): ?>
                    <?php $personUrl=$total==='pending'
                        ? '?view=operations&section=membership&queue=applications&person='.$row['user_id'].'#membership-dossier'
                        : '?view=operations&section=users&tab=members&person='.$row['user_id'].'#account-details'; ?>
                    <td><a href="<?= h($personUrl) ?>"><?= h($row['name']) ?></a>
                        <?php if (!$event): ?><br><small><?= h($row['email']) ?> · <?= h(MembershipBilling::PROGRAMS[$row['program']??'']??'Profile type not selected') ?></small><?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <?php if ($event): ?>
                        <td><a href="<?= h(experienceUrl(['details'=>$row['experience_id'],'tab'=>$reservation?'guests':null],$reservation?'#roster-results':'#experience-'.$row['experience_id'])) ?>"><?= h($row['title']) ?></a>
                            <?php if ($row['archived_at']): ?><br><small>Archived</small><?php endif; ?>
                        </td>
                        <td><?= h(ExperienceCalendar::localDate($row['starts_at'])) ?></td>
                        <td><?= h(ucfirst($row['event_status'])) ?><?= $reservation?' · '.h(ucfirst($row['status'])):'' ?></td>
                        <?php if ($reservation): ?><td><?= $row['checked_in_at']?h(ExperienceCalendar::localDate($row['checked_in_at'])):'No arrival recorded' ?></td><?php endif; ?>
                    <?php else: ?><td><?= !$row['verified_at']?'Email unverified':h(ucfirst($row['access_status'])) ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endif; ?>
        <?php if ($pages>1): ?><nav class="wf-row-actions" aria-label="Total records pages">
            <?php if ($page>1): ?><a href="<?= h($link($total,$page-1)) ?>">Previous</a><?php endif; ?>
            <span><?= $page ?> / <?= $pages ?></span>
            <?php if ($page<$pages): ?><a href="<?= h($link($total,$page+1)) ?>">Next</a><?php endif; ?>
        </nav><?php endif; ?>
    <?php endif; ?>
</details>
