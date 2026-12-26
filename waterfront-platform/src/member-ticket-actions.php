<?php
// A purchase is reported by a member, never inferred from opening the organizer's link.
$ticketSaved=in_array($ticketEvent['id'],$home['external_tickets'],true);
$ticketOpen=time()<min((int)$ticketEvent['deadline'],(int)$ticketEvent['starts_at']);
$ticketConfirmed=$ticketStatus==='confirmed';
if ($ticketEvent['method']==='organizer' && empty($ticketEvent['own_host']) && (int)$ticketEvent['ends_at']>time()
    && (!empty($ticketEvent['checkout_url']) || $ticketSaved)): ?>
<div class="wf-ticket-options">
    <?php if ($ticketSaved && !$ticketConfirmed): ?>
        <p class="wf-ticket-note">Ticket purchased · marked by you. Keep the organizer’s ticket for entry.</p>
    <?php elseif (!$ticketConfirmed && $ticketOpen && !empty($ticketEvent['checkout_url'])): ?>
        <p class="wf-ticket-note">A separate ticket is required. Buy it directly from the organizer.</p>
    <?php endif; ?>
    <div class="wf-ticket-links">
        <?php if (!empty($ticketEvent['checkout_url'])): ?>
        <a class="wf-row-action" href="<?= h($ticketEvent['checkout_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $ticketOpen && !$ticketSaved && !$ticketConfirmed && $ticketStatus!=='requested' ? 'Buy with the organizer' : 'Organizer ticket page' ?> <span aria-hidden="true">↗</span></a>
        <?php endif; ?>
        <?php if (in_array($ticketView,['details','mine'],true) && $ticketOpen && !$ticketConfirmed && !empty($ticketEvent['checkout_url']) && empty($ticketEvent['reported_at'])):
            startForm('report-external-payment',['experience'=>$ticketEvent['id']]);
            button('I paid the organizer'); ?>
        <?php endif; ?>
        <?php if ($ticketView==='details' && $ticketSaved && !$ticketConfirmed):
            startForm('external-ticket',['experience'=>$ticketEvent['id'],'checked'=>'0']);
            button('Undo ticket note'); ?>
        <?php endif; ?>
        <?php if ($ticketView==='details' && $ticketSaved):
            $ticketOffset=ExperienceCalendar::offsetFor((int)$ticketEvent['starts_at']); ?>
        <a class="wf-row-action" href="<?= abs($ticketOffset)<=52 ? '?view=week&amp;offset='.$ticketOffset.'#week-'.h($ticketEvent['id']) : '?view=mine' ?>">See in my calendar</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
