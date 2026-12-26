<?php declare(strict_types=1);
// This header is for the signed-in owner only. A peer must never see the cover or portfolio.
$organizationPage=$view==='organization';
$partner=($home['onboarding_program']??'')==='sponsor' || (empty($home['onboarding_program']) && !empty($home['sponsor_profile']));
$active=$u['status']==='active';
$ownerCover=in_array(1,$profileSlots,true);
$businessAvatar=$partner && !empty($business['photo']);
$ownerAvatar=in_array(0,$profileSlots,true);
$identity=$organizationPage ? ($home['sponsor_profile']['organization'] ?? 'My Organization') : $u['name'];
$privatePhoto='?view=profile-photo&id='.rawurlencode($u['id']).'&slot=';
$coverUrl=$ownerCover ? $privatePhoto.'1' : 'assets.php?file=home-terrace';
$roleLabel=$partner?'Waterfront Partner Circle':'The Waterfront Mom Club';
?>
<header class="wf-portrait-header<?= $organizationPage?' is-organization':'' ?>">
    <div class="wf-portrait-landscape">
        <img alt="<?= $ownerCover?'Your cover photo':'' ?>" src="<?= h($coverUrl) ?>" fetchpriority="high">
        <?php if (!$ownerCover): ?><small>Concept image</small><?php endif; ?>
        <?php if ($profileExtras): ?>
            <a href="<?= $organizationPage?'?view=profile#wf-edit-photos':'#profile-photos' ?>" data-wf-open="wf-edit-photos" data-wf-slot="1" class="wf-cover-action" aria-label="Manage cover and profile photos"><?= panelIcon('image') ?> Photos</a>
        <?php endif; ?>
    </div>
    <div class="wf-portrait-identity">
        <div class="wf-portrait-avatar">
            <?php if ($businessAvatar): ?><img src="?view=sponsor-photo&amp;id=<?= h($u['id']) ?>" alt="Your organization photo">
            <?php elseif ($ownerAvatar): ?><img src="<?= h($privatePhoto.'0') ?>" alt="Your profile photo">
            <?php else: ?><span aria-hidden="true"><?= h(memberInitials($u['name'])) ?></span><?php endif; ?>
        </div>
        <div class="wf-portrait-heading">
            <p class="kicker"><?= h($roleLabel) ?></p>
            <h1><?= h($identity) ?></h1>
            <?php if ($organizationPage): ?><p>Hosted by <?= h($u['name']) ?></p>
            <?php elseif ($partner && !empty($home['sponsor_profile']['organization'])): ?><p><?= h($home['sponsor_profile']['organization']) ?></p>
            <?php elseif (!empty($profileExtras['show_county']) && !empty($home['member_region']['county'])): ?><p><?= panelIcon('pin') ?><?= h($home['member_region']['county']) ?> County</p><?php endif; ?>
        </div>
        <?php if ($organizationPage && $home['sponsor_active']): ?>
            <a class="wf-portrait-primary" href="?view=hosted-experiences"><?= panelIcon('calendar') ?> Hosted Experiences</a>
        <?php elseif ($active && $partner && !$organizationPage): ?>
            <a class="wf-portrait-primary" href="?view=organization"><?= panelIcon('users') ?> My Organization</a>
        <?php elseif (!$organizationPage && !empty($canApply)): ?>
            <a class="wf-portrait-primary" href="?view=profile&amp;application=continue#membership-billing" data-wf-edit-application><?= panelIcon('user') ?> <?= $editingApplication?'Edit application':'Review profile' ?></a>
        <?php elseif ($active && $profileExtras && !$organizationPage): ?>
            <a class="wf-portrait-primary" href="#private-profile" data-wf-open="wf-edit-personal"><?= panelIcon('user') ?> Edit profile</a>
        <?php endif; ?>
    </div>
</header>
<?php if ($profileExtras): ?>
<div class="wf-club-preview-link">
    <a class="wf-row-action" href="?view=club-profile"><?= panelIcon('eye') ?> Preview club profile</a>
    <?php if ($active && $home['community_enabled']): ?><a class="wf-row-action" href="?view=memories&amp;tab=mine">My event photos</a><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($active || $organizationPage): ?>
<nav class="wf-portrait-nav" aria-label="Profile shortcuts">
    <?php if ($organizationPage): ?>
        <?php if (!empty($business)): ?><a href="#sponsor-services"><?= panelIcon('image') ?> Services</a><?php endif; ?>
        <a href="?view=profile"><?= panelIcon('user') ?> My profile</a>
        <a href="?view=profile#<?= $onboarding?'membership-billing':'wf-access-title' ?>"><?= panelIcon('crown') ?> Membership</a>
        <a href="#sponsor-organization" data-wf-open="wf-edit-organization"><?= panelIcon('settings') ?> Edit organization</a>
    <?php else: ?>
        <a href="#<?= $onboarding?'membership-billing':'wf-access-title' ?>"><?= panelIcon('crown') ?> Membership</a>
        <?php if ($profileExtras): ?><a href="#profile-photos"><?= panelIcon('image') ?> Portfolio</a><?php endif; ?>
        <?php if ($partner && !empty($business)): ?><a href="#sponsor-services"><?= panelIcon('users') ?> Services</a><?php endif; ?>
        <?php if ($home['connections']): ?><a href="#private-connections"><?= panelIcon('users') ?> Connections</a><?php endif; ?>
        <a href="?view=settings"><?= panelIcon('settings') ?> Settings</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
