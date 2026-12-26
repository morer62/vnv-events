<?php
$peerId = $peerProfile['id'];
$relation = $peerProfile['relation'];
$clubPreview=$relation==='self';
?>
<section class="wf-member-profile wf-peer-profile" aria-label="Member profile">
    <p class="wf-peer-back"><a href="<?= $clubPreview?'?view=profile':'?view=memories&amp;tab=timeline' ?>"><?= $clubPreview?'← My profile':'← Club timeline' ?></a></p>
    <?php if ($u['status']==='active'): ?><a class="wf-row-action" href="?view=community">Community map</a><?php endif; ?>
    <?php if ($clubPreview && $u['status']==='pending'): ?>
        <p class="wf-preview-note">Application preview · Only you and Level 1 can see these details.</p>
        <?php wfReviewIdentity($club,$u,$u+['county'=>$home['member_region']['county']??''],$club->applicationProfiles()->details($u,$peerId)); ?>
    <?php else:
        $photo=$peerProfile['avatar']?'?view=profile-photo&id='.$peerId.'&slot=0':'';
        wfProfileHeader($peerProfile['name'],'The Waterfront Mom Club · Member',$photo,$peerProfile['county']??'');
    endif; ?>
    <?php if (!$clubPreview || $u['status']==='active'): ?>
    <div class="wf-profile-card wf-peer-actions">
        <div class="wf-peer-primary">
        <?php if ($clubPreview): ?>
            <p>Club profile preview. Members see your name, shared photo and posts. Only accepted connections can see the details you share with them.</p>
            <?php if ($u['status']==='active'): ?>
                <?php if ($peerProfile['link']): ?>
                <label class="wf-profile-url">Share this link with club members
                    <input type="text" readonly value="<?= h(storefrontUrl().'/index.php'.MemberProfiles::url($peerId)) ?>">
                </label>
                <?php startForm('profile-link'); button('Disable profile link'); ?>
                <?php else: startForm('profile-link',['enabled'=>'1']); button('Enable club profile link'); endif; ?>
                <a class="wf-row-action" href="?view=profile#private-connections"><?= !empty($home['connections']['enabled'])?'Manage connections':'Allow private connections' ?></a>
            <?php endif; ?>
        <?php elseif ($relation==='private'): ?>
            <?php if (empty($home['connections']['enabled'])): ?><a class="wf-row-action" href="?view=profile#private-connections">Allow private connections</a>
            <?php else: ?><p>This member is keeping connections private.</p><?php endif; ?>
        <?php elseif ($relation==='accepted'): ?><p class="wf-profile-status" data-status="active">Connected</p>
            <a class="button" href="?view=messages&amp;member=<?= h($peerId) ?>"><?= panelIcon('chat') ?> Message</a>
        <?php elseif ($relation==='incoming'): ?>
            <?php startForm('connection-response',['member'=>$peerId,'accept'=>'1']); button('Accept connection');
            startForm('connection-response',['member'=>$peerId]); button('Decline'); ?>
        <?php elseif ($relation==='outgoing'): ?>
            <p class="wf-profile-status">Connection request sent</p>
            <?php startForm('connection-remove',['member'=>$peerId]); button('Cancel request'); ?>
        <?php else: startForm('connection-request',['member'=>$peerId]); button('Connect'); endif; ?>
        </div>
        <?php if (!$clubPreview && $relation!=='private'): ?><details class="wf-peer-manage"><summary>Manage connection</summary>
            <?php if ($relation==='accepted'): ?><p>Removing or blocking this connection deletes its messages for both of you.</p>
                <?php startForm('connection-remove',['member'=>$peerId]); button('Remove connection'); ?><?php endif; ?>
            <?php startForm('connection-block',['member'=>$peerId]); button('Block member'); ?>
        </details><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($about=$peerProfile['details']): ?>
        <section class="wf-profile-card wf-peer-about" aria-label="Shared profile">
        <h2>About me</h2>
        <?php wfProfileAbout($about); ?>
        </section>
    <?php endif; ?>
    <?php if ($u['status']==='active' && $home['community_enabled']): $timelineOwner=$peerId; require __DIR__.'/club-timeline.php'; endif; ?>
</section>
