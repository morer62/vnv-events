<?php declare(strict_types=1);
$club->ticketSales()->releaseExpired($e['id']);
$ticketOptions=$club->ticketSales()->options($u,$e);
$existingTicket=array_column($home['tickets'],null,'experience_id')[$e['id']] ?? $ticketOptions['sale'];
?>
<section class="wf-club-tiers" aria-label="Club tickets">
    <h3>Tickets</h3>
    <?php if (($existingTicket['status'] ?? '')==='paid'): ?>
        <a class="button" href="?view=tickets#ticket-<?= h($existingTicket['id']) ?>">View my ticket<?= isset($existingTicket['ticket_type'])?' · '.h($existingTicket['ticket_type']):'' ?></a>
    <?php else: ?>
        <div class="wf-ticket-grid">
        <?php foreach ($ticketOptions['rows'] as $tier): ?>
            <article class="wf-ticket-card">
                <p class="kicker"><?= h(ucfirst($tier['category']).' · '.$tier['stage']) ?></p>
                <h4><?= h($tier['name']) ?></h4>
                <strong><?= h(MembershipBilling::dollars($tier['amount_cents'])) ?> USD</strong>
                <?php if ($tier['description']!==''): ?><p><?= h($tier['description']) ?></p><?php endif; ?>
                <?php if ($tier['open'] && $ticketOptions['config']): ?>
                    <a class="button" href="?view=tickets&amp;experience=<?= h($e['id']) ?>&amp;ticket_type=<?= h($tier['ticket_type_id']) ?>&amp;stage=<?= h($tier['stage_id']) ?>">
                        <?= $tier['held']?'Continue payment':'Buy ticket' ?>
                    </a>
                <?php elseif ($existingTicket): ?><p>Complete your current checkout first.</p>
                <?php elseif (time()>=$tier['close_at']): ?><p>Sales ended</p>
                <?php elseif (time()<$tier['starts_at']): ?><p>On sale <?= h(eastern($tier['starts_at'])) ?></p>
                <?php elseif ($tier['available']<1): ?><p>Sold out</p>
                <?php elseif (!$ticketOptions['config']): ?><p>Contact the club for availability.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
