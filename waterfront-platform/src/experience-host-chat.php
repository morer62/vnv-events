<?php
$hostPeer=$club->experienceHostPeer($u,$e['id']);
if ($hostPeer): ?>
    <div class="wf-host-conversation">
        <span><?= h($e['host_organization']) ?></span>
        <?php if ($hostPeer['relation']==='accepted'): ?>
        <a class="wf-row-action" href="?view=messages&amp;member=<?= h($hostPeer['id']) ?>"><?= panelIcon('chat') ?> Message host</a>
        <?php else: ?>
        <a class="wf-row-action" href="?view=member-profile&amp;member=<?= h($hostPeer['id']) ?>"><?= match($hostPeer['relation']) {
            'incoming'=>'Review connection request', 'outgoing'=>'Connection request sent', default=>'Connect with host',
        } ?></a>
        <?php endif; ?>
    </div>
<?php elseif (isset($home['connections']['enabled']) && !$home['connections']['enabled'] && MemberProfiles::enabled()): ?>
    <a class="wf-row-action" href="?view=profile#private-connections">Manage private connections</a>
<?php endif; ?>
