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
$hasQuestion=in_array($hostId,array_column(array_filter($home['connections']['outgoing']??[],static fn($person)=>$person['has_messages']??false),'id'),true);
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
            startForm('connection-request',['member'=>$hostId,'experience'=>$e['id'],'enable_connections'=>'1']); button('Connect with host'); ?>
        <?php elseif (($hostPeer['relation']??'')==='incoming'): ?>
            <a class="wf-row-action" href="<?= h($hostProfile) ?>#sponsor-actions">Review connection request</a>
        <?php elseif (($hostPeer['relation']??'')==='outgoing'): ?>
            <?php if ($hasQuestion): ?><a class="wf-row-action" href="?view=messages&amp;member=<?= h($hostId) ?>&amp;experience=<?= h($e['id']) ?>">View my question</a>
            <?php else: ?><span>Connection request sent</span><?php endif; ?>
        <?php elseif (isset($home['connections']['enabled']) && !$home['connections']['enabled'] && MemberProfiles::enabled()): ?>
            <?php startForm('connection-visibility',['enabled'=>'1','experience'=>$e['id']]); button('Enable private chat'); ?>
        <?php endif; ?>
    </div>
    <?php if ($hostPeer && $hostPeer['relation']!=='incoming' && !$hasQuestion): ?>
        <details class="wf-ask-host"<?= inputText($_POST,'action')==='host-question' && !empty($error)?' open':'' ?>>
            <summary><?= panelIcon('chat') ?> Ask about this experience</summary>
            <?php startForm('host-question',['experience'=>$e['id']]); ?>
            <label>Question for <?= h($e['host_organization']) ?>
                <textarea name="question" rows="3" maxlength="1200" required placeholder="What would you like to know?"><?= h(inputText($_POST,'question')) ?></textarea>
            </label>
            <p><?= $hostPeer['relation']==='accepted'?'Your question and the event name will appear in your chat.':'Your question goes to the host’s inbox with a connection request. They can accept and reply there. Your name appears in the host’s private contact list.' ?></p>
            <?php button('Send question'); ?>
        </details>
    <?php elseif (!$hostPeer && !empty($home['connections']['enabled'])): ?><p>Private chat is currently unavailable for this host.</p><?php endif; ?>
</section>
