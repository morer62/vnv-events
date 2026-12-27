<?php declare(strict_types=1);
$periods=[];
$timezone=new DateTimeZone('America/New_York');
$previewLedger=$annualGate['sandbox'] && $u['status']==='pending';
$payments=$annualBilling->paymentHistory($u,$previewLedger);
foreach ($home['tickets'] ?? [] as $ticket) {
    $payments[]=['kind'=>'ticket','concept'=>$ticket['title'].' · '.$ticket['ticket_type'],
        'period'=>'','starts_at'=>null,'ends_at'=>null]+$ticket;
}
usort($payments,static fn($a,$b)=>(int)$b['verified_at']<=>(int)$a['verified_at']);
foreach ($payments as $payment) {
    $date=(new DateTimeImmutable('@'.$payment['verified_at']))->setTimezone($timezone);
    $month=$date->format('F Y');
    $periods[$month][]=$payment;
}
?>
<section class="wf-member-profile wf-atelier-page">
    <section class="wf-profile-card wf-annual-profile wf-payment-history" aria-labelledby="history-heading">
        <p class="kicker">The Waterfront Mom Club</p>
        <h1 id="history-heading">Payment History</h1>
        <p class="wf-billing-identity"><?= h($u['name']) ?> · <?= h(MembershipBilling::PROGRAMS[$onboarding['program']] ?? 'Membership') ?></p>
        <nav class="wf-billing-links" aria-label="Membership">
            <a href="<?= h(MembershipBilling::paymentUrl()) ?>">← My Membership</a>
            <a href="<?= h(MembershipBilling::paymentUrl()) ?>?section=cards">Payment Methods</a>
            <?php if (!empty($home['ticket_access'])): ?><a href="index.php?view=tickets">My Tickets</a><?php endif; ?>
        </nav>
        <?php if (!$periods): ?>
            <section class="wf-billing-card" aria-label="Payment status">
                <div><h3>No payments recorded</h3>
                    <p>Your confirmed membership payments will appear here, along with ticket purchases.</p>
                </div>
                <?php if ($annualDirect && !$annualDirect['verified_at'] && !$annualSandboxConfirmed): ?>
                    <a class="button" href="<?= h(MembershipBilling::paymentUrl()) ?>">Choose a plan and pay</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php foreach ($periods as $month=>$payments): ?>
            <details class="wf-statement" open>
                <summary><span><?= h($month) ?></span><strong><?= h(MembershipBilling::dollars((int)array_sum(array_column($payments,'amount_cents')))) ?> USD</strong></summary>
                <ul class="wf-billing-history">
                <?php foreach ($payments as $payment):
                    $concept=$payment['kind']==='ticket'?$payment['concept']:MembershipBilling::displayConcept($payment['concept']);
                    if ($payment['period']==='month') $concept=str_replace('annual','monthly',$concept);
                ?>
                    <li>
                        <div><strong><?php if ($payment['kind']==='ticket'): ?><a href="index.php?view=tickets#ticket-<?= h($payment['id']) ?>"><?= h($concept) ?></a><?php else: ?><?= h($concept) ?><?php endif; ?></strong></div>
                        <span class="wf-billing-history-amount"><?= h(MembershipBilling::dollars((int)$payment['amount_cents'])) ?></span>
                        <small><?= h(MembershipBilling::date((int)$payment['verified_at'])) ?> · <?= match($payment['kind']) {'ticket'=>'Club ticket','renewal'=>'Renewal',default=>'Initial payment'} ?></small>
                        <?php if ($payment['starts_at'] && $payment['ends_at']): ?>
                            <small>Membership period · <?= h(profileDate((int)$payment['starts_at'])) ?> – <?= h(profileDate((int)$payment['ends_at']-1)) ?></small>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    </section>
</section>
