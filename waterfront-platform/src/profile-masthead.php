<?php declare(strict_types=1);
// This header is for the signed-in owner only. A peer must never see the cover or portfolio.
$organizationPage=$view==='organization';
$partner=($home['onboarding_program']??'')==='sponsor' || (empty($home['onboarding_program']) && !empty($home['sponsor_profile']));
$active=$u['status']==='active';
$ownerCover=in_array(1,$profileSlots,true);
$businessAvatar=$partner && !empty($business['photo']);
$ownerAvatar=in_array(0,$profileSlots,true);
$identity=$partner ? ($home['sponsor_profile']['organization'] ?? $u['name']) : $u['name'];
$privatePhoto='?view=profile-photo&id='.rawurlencode($u['id']).'&slot=';
$photo=$businessAvatar?'?view=sponsor-photo&id='.$u['id']:($ownerAvatar?$privatePhoto.'0':(!empty($initialProfile)?'?view=application-photo&id='.$u['id']:''));
$roleLabel=$partner?'The Waterfront Mom Club · Sponsor':'The Waterfront Mom Club · Member';
$subtitle=$partner && $identity!==$u['name'] ? 'Hosted by '.$u['name'] : (!empty($profileExtras['show_county']) && !empty($home['member_region']['county']) ? $home['member_region']['county'].' County' : '');
$actions=[];
if ($profileExtras && (!$partner || !empty($home['sponsor_profile']))) {
    $actions[]=[MemberProfiles::url($u['id']),'Preview profile','eye',''];
}
if (!empty($canApply)) {
    $actions[]=['?view=profile&application=continue#membership-billing','Edit profile','user','application'];
} elseif ($active && $partner) {
    $actions[]=['?view=organization#wf-edit-organization','Edit profile','user',$organizationPage?'wf-edit-organization':''];
} elseif ($active && $profileExtras) {
    $actions[]=['?view=profile#wf-edit-personal','Edit profile','user','wf-edit-personal'];
}
wfProfileHeader($identity,$roleLabel,$photo,$subtitle,$actions,$ownerCover?$privatePhoto.'1':'',$profileExtras && !$organizationPage);
?>
<?php if ($active || $organizationPage || !empty($home['sponsor_review']) || !empty($home['discovery_preview'])): ?>
<nav class="wf-portrait-nav" aria-label="Profile shortcuts">
    <?php if ($organizationPage): ?>
        <?php if (!empty($business)): ?><a href="#sponsor-services"><?= panelIcon('image') ?> Services</a><?php endif; ?>
        <a href="?view=profile"><?= panelIcon('user') ?> My profile</a>
        <a href="<?= !empty($home['billing_access'])?h(MembershipBilling::paymentUrl()):'?view=membership' ?>"><?= panelIcon('crown') ?> Membership</a>
    <?php else: ?>
        <?php if ($partner && $active): ?><a href="?view=organization"><?= panelIcon('users') ?> My Organization</a><?php endif; ?>
        <a href="<?= !empty($home['billing_access'])?h(MembershipBilling::paymentUrl()):'?view=membership' ?>"><?= panelIcon('crown') ?> Membership</a>
        <?php if ($profileExtras): ?><a href="#profile-photos"><?= panelIcon('image') ?> Portfolio</a><?php endif; ?>
        <?php if ($partner && !empty($business)): ?><a href="#sponsor-services"><?= panelIcon('users') ?> Services</a><?php endif; ?>
        <?php if ($home['connections']): ?><a href="<?= MemberProfiles::enabled()?'?view=connections':'#private-connections' ?>"><?= panelIcon('users') ?> Connections</a><?php endif; ?>
        <a href="?view=settings"><?= panelIcon('settings') ?> Settings</a>
    <?php endif; ?>
    <?php if ($partner && ($home['sponsor_active'] || !empty($home['sponsor_review']))): ?>
        <a href="?view=hosted-experiences"><?= panelIcon('calendar') ?> Hosted Experiences</a>
        <?php if ($home['host_crm']): ?><a href="?view=guest-crm"><?= panelIcon('users') ?> Guest CRM</a><?php endif; ?>
    <?php endif; ?>
</nav>
<?php endif; ?>
