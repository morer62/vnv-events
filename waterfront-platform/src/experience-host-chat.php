<?php
$hostId=$e['host_id'];
$hostPeer=$club->experienceHostPeer($u,$e['id']);
try {
    $hostBusiness=$club->sponsors()->details($u,$hostId);
} catch (ClubError $error) {
    if ($error->status!==404) throw $error;
    return;
}
$hostProfile=MemberProfiles::url($hostId);
?>
<section class="wf-host-conversation" aria-label="Experience host">
    <div class="wf-experience-host">
        <?php if (!empty($hostBusiness['photo'])): ?>
            <img src="?view=sponsor-photo&amp;id=<?= h($hostId) ?>" alt="" width="54" height="54">
        <?php endif; ?>
        <div><p class="kicker">Hosted by</p><strong><?= h($e['host_organization']) ?></strong></div>
    </div>
    <div class="wf-event-options">
        <?php if (MemberProfiles::enabled()): ?><a class="wf-row-action" href="<?= h($hostProfile) ?>">View host profile</a><?php endif; ?>
        <?php if (!empty($hostBusiness['phone'])): ?>
            <a class="wf-row-action" href="tel:+<?= h(preg_replace('/\D+/','',$hostBusiness['phone'])) ?>">Call host</a>
        <?php endif; ?>
        <?php if (($hostPeer['relation']??'')==='accepted'): ?>
            <a class="button" href="?view=messages&amp;member=<?= h($hostId) ?>&amp;experience=<?= h($e['id']) ?>"><?= panelIcon('chat') ?> Message host</a>
        <?php elseif (($hostPeer['relation']??'')==='available'):
            startForm('connection-request',['member'=>$hostId,'experience'=>$e['id']]); button('Connect with host'); ?>
        <?php elseif (($hostPeer['relation']??'')==='incoming'): ?>
            <a class="wf-row-action" href="<?= h($hostProfile) ?>#sponsor-actions">Review connection request</a>
        <?php elseif (($hostPeer['relation']??'')==='outgoing'): ?>
            <span>Connection request sent</span>
        <?php elseif (isset($home['connections']['enabled']) && !$home['connections']['enabled'] && MemberProfiles::enabled()): ?>
            <a class="wf-row-action" href="?view=profile#private-connections"><?= panelIcon('chat') ?> Enable private chat</a>
        <?php endif; ?>
    </div>
    <?php if (($hostPeer['relation']??'')==='available'): ?><p>Chat opens when the host accepts your request.</p>
    <?php elseif (!$hostPeer && !empty($home['connections']['enabled'])): ?><p>Private chat is currently unavailable for this host.</p><?php endif; ?>
</section>
