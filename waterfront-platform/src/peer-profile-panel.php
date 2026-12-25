<?php
$peerId = $peerProfile['id'];
$relation = $peerProfile['relation'];
?>
<section class="wf-member-profile wf-peer-profile" aria-label="Member profile">
    <p class="wf-peer-back"><a href="?view=profile#private-connections">← Private connections</a></p>
    <header class="wf-profile-hero">
        <?php if ($peerProfile['avatar']): ?><img class="wf-profile-monogram wf-profile-avatar" src="?view=profile-photo&amp;id=<?= h($peerId) ?>&amp;slot=0" alt="">
        <?php else: ?><span class="wf-profile-monogram" aria-hidden="true"><?= h(memberInitials($peerProfile['name'])) ?></span><?php endif; ?>
        <div><p class="kicker">The Waterfront Mom Club</p><h1><?= h($peerProfile['name']) ?></h1></div>
    </header>
    <?php if ($about=$peerProfile['details']): ?>
        <section class="wf-profile-card wf-peer-about" aria-label="Shared profile">
        <p class="kicker">Shared with connections</p>
        <?php wfProfileAbout($about); ?>
        </section>
    <?php endif; ?>
    <div class="wf-profile-card wf-peer-actions">
        <div class="wf-peer-primary">
        <?php if ($relation==='accepted'): ?><p class="wf-profile-status" data-status="active">Connected</p>
            <a class="button" href="?view=messages&amp;member=<?= h($peerId) ?>"><?= panelIcon('chat') ?> Message</a>
        <?php elseif ($relation==='incoming'): ?>
            <?php startForm('connection-response',['member'=>$peerId,'accept'=>'1']); button('Accept connection');
            startForm('connection-response',['member'=>$peerId]); button('Decline'); ?>
        <?php elseif ($relation==='outgoing'): ?>
            <p class="wf-profile-status">Connection request sent</p>
            <?php startForm('connection-remove',['member'=>$peerId]); button('Cancel request'); ?>
        <?php else: startForm('connection-request',['member'=>$peerId]); button('Connect'); endif; ?>
        </div>
        <details class="wf-peer-manage"><summary>Manage connection</summary>
            <?php if ($relation==='accepted'): ?><p>Removing or blocking this connection deletes its messages for both of you.</p>
                <?php startForm('connection-remove',['member'=>$peerId]); button('Remove connection'); ?><?php endif; ?>
            <?php startForm('connection-block',['member'=>$peerId]); button('Block member'); ?>
        </details>
    </div>
</section>
