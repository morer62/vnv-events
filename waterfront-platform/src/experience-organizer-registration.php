<?php
$contact=Club::organizerContactLink($e);
$open=time()<min((int)$e['deadline'],(int)$e['starts_at']);
?>
<section class="wf-invite-panel" aria-label="Organizer registration">
    <h3>Register with the organizer</h3>
    <?php if (!empty($e['host_organization'])): ?><p>Hosted by <strong><?= h($e['host_organization']) ?></strong>.</p><?php endif; ?>
    <?php if (!empty($reservation['checked_in_at'])): ?><p>Arrival recorded.</p>
    <?php elseif ($rsvpStatus==='confirmed' && !empty($reservation['verified_at'])): ?><p>The organizer verified your payment and confirmed your place.</p>
    <?php elseif ($rsvpStatus==='confirmed'): ?><p>Your place is confirmed by the organizer.</p>
    <?php elseif ($rsvpStatus==='requested' && !empty($reservation['reported_at'])): ?><p>Payment reported · awaiting verification. The organizer will confirm your place after checking your payment.</p>
    <?php elseif ($rsvpStatus==='requested'): ?><p>Awaiting organizer confirmation. Your place is not confirmed yet.</p>
    <?php elseif ($contact==='' && empty($e['checkout_url'])): ?><p>Organizer registration is not available right now.</p>
    <?php elseif (!$open): ?><p>Registration is closed.</p><?php endif; ?>
    <?php $ticketEvent=$e; $ticketEvent['reported_at']=$reservation['reported_at'] ?? null; $ticketStatus=$rsvpStatus; $ticketView='details';
    require __DIR__.'/member-ticket-actions.php'; ?>
    <div class="wf-row-actions">
        <?php if ($contact!==''): ?>
        <a class="wf-row-action" href="<?= h($contact) ?>"<?= $e['contact_kind']==='whatsapp'?' target="_blank" rel="noopener noreferrer"':'' ?>>Contact the organizer<?= $e['contact_kind']==='whatsapp'?' on WhatsApp':' by email' ?> ↗</a>
        <?php endif; ?>
    </div>
    <?php if (empty($e['own_host']) && !empty($e['checkout_url']) && $rsvpStatus!=='confirmed'): ?>
    <p>Opening a link does not confirm your place. Pay on the organizer’s site, then report your payment here.</p>
    <?php endif; ?>
    <?php if ($open && empty($e['own_host']) && ($contact!=='' || !empty($e['checkout_url'])) && !in_array($rsvpStatus,['requested','confirmed'],true)): ?>
    <?php if (empty($e['checkout_url'])): ?><p>Contact the organizer first, then request confirmation here.</p><?php endif; ?>
    <?php startForm('request-organizer-confirmation',['experience'=>$e['id']]); button($e['checkout_url']?'Join guest list':'I booked — request confirmation'); ?>
    <?php endif; ?>
</section>
