<?php declare(strict_types=1);
// Shared by member profiles, sponsor profiles and the private connections list.
if ($relation==='accepted'): ?>
    <a class="button wf-connect-chat" href="?view=messages&amp;member=<?= h($peerId) ?>"><?= panelIcon('chat') ?> Message</a>
<?php elseif ($relation==='incoming'): ?>
    <?php startForm('connection-response',['member'=>$peerId,'accept'=>'1']); button('Accept connection');
    startForm('connection-response',['member'=>$peerId]); button('Decline'); ?>
<?php elseif ($relation==='outgoing'): ?>
    <?php startForm('connection-remove',['member'=>$peerId,'cancel_only'=>'1']); button('Cancel request'); ?>
<?php elseif ($relation==='available'):
    $enable=!$home['connections']['enabled'];
    startForm('connection-request',['member'=>$peerId,'enable_connections'=>$enable?'1':'0']);
    button($enable?'Enable connections & send request':'Send connection request');
else: ?>
    <p>This profile is not accepting connection requests.</p>
<?php endif; ?>
