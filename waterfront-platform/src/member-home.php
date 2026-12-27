<?php
declare(strict_types=1);

$memberActive = $u['status']==='active';
$discover = $memberActive || !empty($home['discovery_preview']);
$sponsorHome = !empty($home['sponsor_active']) || !empty($home['sponsor_review']);
$firstName = preg_split('/\s+/u', trim($u['name']), 2)[0] ?? $u['name'];
$billingHref = !empty($home['billing_access']) ? MembershipBilling::paymentUrl() : '?view=membership';
$statusCopy = $memberActive ? ($sponsorHome ? 'Sponsor membership active' : 'Membership active')
    : ($onboarding['label'] ?? ($u['status']==='expired' ? 'Membership expired' : 'My Membership'));
$sponsorTerm = $sponsorHome ? ($home['sponsor_term'] ?? null) : ($home['access_term'] ?? null);
$statusDetail = ($sponsorTerm['state'] ?? '')==='active'
    ? 'Valid through '.profileDate($sponsorTerm['ends_at']-1) : '';
$primaryHref = !$discover
    ? (!empty($canApply) ? '?view=profile&application=continue#membership-billing' : $billingHref)
    : ($sponsorHome ? '?view=hosted-experiences' : '?view=experiences');
$primaryLabel = !$discover ? ($onboarding['cta'] ?? 'My Membership')
    : ($sponsorHome ? 'Manage Experiences' : 'Explore Experiences');
$categoryArtwork = [
    'solo' => 'morning-terrace',
    'family' => 'mimosa-cruise',
    'mom-kids' => 'mother-daughter-spa',
];
$eventHref = static fn(string $id): string => '?view=experiences&details='.rawurlencode($id).'#discover-details';
$displayTime = static function (int|string $stamp): string {
    return (new DateTimeImmutable('@'.(int)$stamp))->setTimezone(new DateTimeZone('America/New_York'))->format('D, M j · g:i A T');
};
$printEventFacts = static function (array $event) use ($displayTime): void { ?>
    <ul class="wf-lounge-facts">
        <li><?= panelIcon('calendar') ?><time datetime="<?= h(gmdate(DATE_ATOM,(int)$event['starts_at'])) ?>"><?= h($displayTime($event['starts_at'])) ?></time></li>
        <li><?= panelIcon('pin') ?><span><?= h($event['location']) ?></span></li>
    </ul>
<?php };
?>
<section class="wf-home wf-lounge" aria-labelledby="wf-home-title">
    <header class="wf-lounge-hero<?= $sponsorHome?' wf-sponsor-hero':'' ?>">
        <img class="wf-lounge-hero-image" src="assets.php?file=home-terrace" width="1440" height="960" alt="" fetchpriority="high">
        <div class="wf-lounge-hero-copy">
            <p class="kicker"><?= $sponsorHome ? 'The Waterfront Partner Circle' : 'The Waterfront Mom Club' ?></p>
            <h1 id="wf-home-title"><?= h($sponsorHome ? 'Your sponsor workspace' : 'Welcome, '.$firstName) ?></h1>
            <p><?= $sponsorHome ? h($home['sponsor_profile']['organization']) : 'Curated moments for mothers: time with your kids, time with your family and time that’s yours.' ?></p>
            <div class="wf-lounge-actions">
                <a class="button wf-lounge-button" href="<?= h($primaryHref) ?>"<?= !empty($canApply) ? ' data-wf-application-entry' : '' ?>><?= h($primaryLabel) ?> <?= panelIcon('arrow') ?></a>
                <?php if ($sponsorHome && $home['host_crm']): ?><a class="wf-lounge-map-link" href="?view=guest-crm"><?= panelIcon('users') ?> Guest CRM</a>
                <?php elseif ($sponsorHome && !$discover): ?><a class="wf-lounge-map-link" href="?view=hosted-experiences"><?= panelIcon('calendar') ?> View experiences</a>
                <?php elseif (isset($map)): ?><a class="wf-lounge-map-link" href="#community"><?= panelIcon('pin') ?> Experience map</a><?php endif; ?>
            </div>
        </div>
        <small class="wf-lounge-image-credit">Concept image</small>
    </header>
    <section class="wf-lounge-status" aria-label="Membership Status">
        <span class="wf-lounge-status-mark"><?= panelIcon('crown') ?></span>
        <div><strong>Membership Status</strong><p><?= h($statusCopy) ?></p>
            <?php if ($statusDetail!==''): ?><small><?= h($statusDetail) ?></small><?php endif; ?>
        </div>
        <a href="<?= h($billingHref) ?>" aria-label="<?= $mobilePanel ? 'Membership' : 'Membership &amp; payments' ?>"><?= panelIcon('info') ?></a>
    </section>

    <?php if (!$mobilePanel && $memberActive && $annualDirect && !$annualDirect['verified_at'] && !$annualSandboxConfirmed): ?>
        <section class="wf-home-card wf-onboarding-home" role="status">
            <h2>Membership payment pending</h2>
            <a class="button" href="<?= h($billingHref) ?>">Review payment</a>
        </section>
    <?php endif; ?>
    <?php if (!$mobilePanel && (($subscription['state'] ?? '')==='past_due' || ($u['status']==='expired' && !$annualDirect))): ?>
        <section class="wf-home-card wf-onboarding-home" role="status">
            <h2><?= ($subscription['state'] ?? '')==='past_due' ? 'Your renewal payment needs attention' : 'Your membership has expired' ?></h2>
            <p><?= ($subscription['state'] ?? '')==='past_due' ? 'Review your payment method to complete your renewal.' : 'Choose a renewal plan to regain access to the club.' ?></p>
            <a class="button" href="<?= h($billingHref) ?>"><?= ($subscription['state'] ?? '')==='past_due' ? 'Review payment' : 'Renew membership' ?></a>
        </section>
    <?php endif; ?>
    <?php if (!$discover && !$sponsorHome): ?>
    <?php if (!empty($canApply) && !$editingApplication && $showApplicationInvite): ?>
        <dialog class="wf-application-invite" aria-labelledby="wf-invite-title" data-wf-application-invite>
            <div class="wf-invite-art"><img src="assets.php?file=home-terrace" alt="" width="1440" height="960"></div>
            <div class="wf-invite-copy">
                <button class="wf-invite-close" type="button" aria-label="Close" data-wf-invite-close>×</button>
                <p class="kicker">The Waterfront Mom Club</p>
                <h2 id="wf-invite-title">Welcome, <em><?= h($firstName) ?>.</em></h2>
                <p><?= h(match (true) {
                    $program === 'sponsor' => 'Introduce your business. You can add experiences whenever you’re ready.',
                    $applicationStep === 4 => 'Your application is ready. Take a look before sending it to the club team.',
                    $applicationStep === 3 => 'Your profile is saved. Tell us what you love doing and who you’d bring along.',
                    default => 'A morning on the water, a day with your kids or an evening just for you. Let’s get to know you.',
                }) ?></p>
                <a class="button" href="<?= h($primaryHref) ?>"><?= h($applicationStep === 1 ? 'Start my application' : $primaryLabel) ?> <?= panelIcon('arrow') ?></a>
                <button type="button" class="wf-invite-later" data-wf-invite-close>Maybe later</button>
            </div>
        </dialog>
    <?php endif; ?>
    <section class="wf-home-card wf-onboarding-home" aria-labelledby="wf-home-application">
        <h2 id="wf-home-application">Your next step</h2>
        <p><?= h($onboarding['next'] ?? ($u['status']==='expired' ? 'Review your renewal options to regain club access.' : 'Open your account to view your profile and membership.')) ?></p>
        <?php if (!$mobilePanel && !empty($annualDirect) && !$annualDirect['verified_at'] && !$annualSandboxConfirmed && $annualGate['provider_ready']): ?>
            <a class="button" href="<?= h($billingHref) ?>">Choose a plan and pay</a>
        <?php endif; ?>
    </section>
    <?php else:
        $communityLink = match(true) {
            isset($map)=>['Find profiles','?view=directory','users'],
            !empty($home['connections'])=>['Our Community','?view=profile#private-connections','users'],
            !empty($home['community_enabled'])=>['Our Community','?view=memories','users'],
            default=>['My Events','?view=mine','ticket'],
        };
        $shortcuts = $sponsorHome ? [
            ['Hosted Experiences','?view=hosted-experiences','calendar'],
            $home['host_crm'] ? ['Guest CRM','?view=guest-crm','users'] : ['My Membership',$billingHref,'crown'],
            $discover ? ['Club Experiences','?view=experiences','ticket'] : ['My Profile','?view=profile','user'],
            !empty($home['billing_access']) ? ['Payment History',MembershipBilling::paymentUrl().'?section=history','chart'] : ['My Organization','?view=organization','users'],
        ] : (!$memberActive ? [
            ['Discover','?view=experiences','calendar'], $communityLink,
            ['My Membership',$billingHref,'crown'], ['Payment History',MembershipBilling::paymentUrl().'?section=history','chart'],
        ] : [
            ['This Week',isset($map)?'#my-calendar':'?view=week','calendar'], ['Member Privileges','?view=my-benefits','crown'],
            $communityLink, ['My Membership',$billingHref,'card'],
        ]);
        if ($discover && $home['ticket_access']) {
            array_unshift($shortcuts,['Club events','?view=experiences&club=1','crown'],['My Tickets','?view=tickets','ticket']);
            if ($sponsorHome && isset($map)) {
                $shortcuts[]=$communityLink;
                $shortcuts[]=['This Week','#my-calendar','calendar'];
            }
        }
    ?>
    <nav class="wf-lounge-shortcuts<?= count($shortcuts)===6?' wf-six-shortcuts':'' ?>" aria-label="Club shortcuts">
        <?php foreach ($shortcuts as [$label,$href,$icon]): ?>
        <a href="<?= h($href) ?>"><?= panelIcon($icon) ?><span><?= h($label) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <?php if (isset($map) && !$sponsorHome): ?>
        <?php require __DIR__.'/community-map.php'; ?>
        <?php require __DIR__.'/home-calendar.php'; ?>
    <?php endif; ?>
    <?php if ($sponsorHome):
        $hosted = array_filter($hostEvents, static fn(array $e): bool => !$e['archived_at']);
        $nextHosted = $nextEvent(array_filter($hosted, static fn(array $e): bool => $e['status']==='published' && (int)$e['ends_at']>$dashboardNow));
        $proposals = array_filter($hosted, static fn(array $e): bool => $e['status']==='draft');
        $priority = ['changes'=>0,'submitted'=>1,'draft'=>2];
        usort($proposals, static fn(array $a,array $b): int => ($priority[$a['review_state']] ?? 3) <=> ($priority[$b['review_state']] ?? 3));
        $proposal = $proposals[0] ?? null;
        $proposalHref = $proposal ? '?view=hosted-experiences&details='.rawurlencode($proposal['id']).'#host-'.rawurlencode($proposal['id']) : '';
        $proposalState = match($proposal['review_state'] ?? '') {
            'changes'=>'Changes requested', 'submitted'=>'In Waterfront review', default=>'Draft',
        };
        $feature=$nextHosted ?? $proposal;
        $featurePhoto=!empty($feature['has_cover'])?'?view=experience-photo&id='.$feature['id'].'&slot=0':'';
    ?>
    <?php if (!$discover && !empty($home['billing_access']) && !$annualSandboxConfirmed && !$annualDirect['verified_at'] && !$annualDirect['paid_at']): ?>
        <section class="wf-home-card wf-sponsor-payment" aria-label="Sponsor membership">
            <div><h2>Membership payment due</h2><p>Your organization is approved. Complete your payment to open Guest CRM.</p></div>
        </section>
    <?php endif; ?>
    <section class="wf-lounge-feature" aria-labelledby="wf-home-hosted">
        <div class="wf-lounge-feature-art">
            <img src="<?= h($featurePhoto ?: 'assets.php?file=home-morning-terrace') ?>" width="496" height="864" loading="lazy" decoding="async" alt="<?= h($feature['title']??'') ?>">
            <?php if (!$featurePhoto): ?><small>Concept image</small><?php endif; ?>
        </div>
        <div class="wf-lounge-feature-copy">
            <p class="kicker"><?= $nextHosted ? 'Next hosted experience' : 'Your experience proposals' ?></p>
            <h2 id="wf-home-hosted"><?= h($nextHosted['title'] ?? $proposal['title'] ?? 'Ready for your first experience?') ?></h2>
            <?php if ($nextHosted): $printEventFacts($nextHosted); ?>
            <?php elseif ($proposal): ?><p class="wf-lounge-note"><?= h($proposalState) ?></p>
            <?php else: ?><p class="wf-lounge-note">Share an idea with Waterfront before inviting guests.</p><?php endif; ?>
            <?php if ($nextHosted): ?><a class="button wf-lounge-button" href="?view=hosted-experiences&amp;details=<?= h($nextHosted['id']) ?>">View experience <?= panelIcon('arrow') ?></a>
            <?php if ($memberActive): ?><a class="button wf-lounge-button" href="?view=hosted-experiences&amp;event=<?= h($nextHosted['id']) ?>#roster-results">Guest list &amp; check-in <?= panelIcon('arrow') ?></a><?php endif; ?>
            <?php elseif ($proposal): ?><a class="button wf-lounge-button" href="<?= h($proposalHref) ?>">View proposal <?= panelIcon('arrow') ?></a>
            <?php elseif ($memberActive): ?><a class="button wf-lounge-button" href="?view=hosted-experiences&amp;draft=new#new-host-experience">Propose an experience <?= panelIcon('arrow') ?></a><?php endif; ?>
        </div>
    </section>
    <?php if ($nextHosted && $proposal): ?>
    <section class="wf-lounge-followup" aria-labelledby="wf-lounge-proposal">
        <div><p class="kicker"><?= h($proposalState) ?></p><h2 id="wf-lounge-proposal"><?= h($proposal['title']) ?></h2></div>
        <a class="wf-lounge-text-link" href="<?= h($proposalHref) ?>">View proposal <?= panelIcon('arrow') ?></a>
    </section>
    <?php endif; ?>

    <?php if (isset($map)): ?>
        <?php require __DIR__.'/community-map.php'; ?>
        <?php require __DIR__.'/home-calendar.php'; ?>
    <?php endif; ?>
    <?php else:
        $experiences = $home['experiences'];
        $reservation = ExperienceCalendar::upcomingPlans($home,$dashboardNow)[0] ?? null;
        $featured = $reservation ?? ($experiences[0] ?? null);
        $featuredId = $reservation['experience_id'] ?? $featured['id'] ?? '';
        $listing = array_column($experiences,null,'id')[$featuredId] ?? [];
        $featuredCategory = $listing['category'] ?? '';
        $featuredPhoto = !empty($listing['has_cover']) ? '?view=experience-photo&id='.$featuredId.'&slot=0' : '';
        $externalPage = empty($listing['own_host']) ? ($listing['checkout_url'] ?? '') : '';
        $horizon = [];
        foreach ($experiences as $experience) {
            if ($experience['id']===$featuredId) continue;
            $photo = !empty($experience['has_cover']) ? '?view=experience-photo&id='.$experience['id'].'&slot=0' : '';
            if (count($horizon)<3) $horizon[] = [$experience['title'], $eventHref($experience['id']), $categoryArtwork[$experience['category']] ?? 'morning-terrace',$photo];
        }
        $showConcepts = !$horizon;
        if ($showConcepts) foreach ($categoryArtwork as $category=>$image) {
            $horizon[] = [Club::CATEGORIES[$category], '?view=experiences&category='.rawurlencode($category), $image,''];
        }
    ?>
    <section class="wf-lounge-feature" aria-labelledby="wf-home-next">
        <div class="wf-lounge-feature-art">
            <img src="<?= h($featuredPhoto ?: 'assets.php?file=home-'.($categoryArtwork[$featuredCategory] ?? 'morning-terrace')) ?>" width="496" height="864" loading="lazy" decoding="async" alt="<?= $featuredPhoto?h($featured['title']):'' ?>">
            <?php if (!$featuredPhoto): ?><small>Concept image</small><?php endif; ?>
        </div>
        <div class="wf-lounge-feature-copy">
            <p class="kicker"><?= ($reservation['status'] ?? '')==='personal' ? 'Your next plan' : ($reservation ? 'Your next reservation' : 'Featured experience') ?></p>
            <h2 id="wf-home-next"><?= h($featured['title'] ?? 'Your next club moment') ?></h2>
            <?php if ($featured): $printEventFacts($featured); ?>
            <?php else: ?><p class="wf-lounge-note">New experiences will appear when they’re announced.</p><?php endif; ?>
            <?php if ($reservation): ?><p class="wf-lounge-note"><?= h(match($reservation['status']) {
                'personal'=>in_array($featuredId,$home['external_tickets'],true)?'Ticket purchased · marked by you':'Saved to your calendar', 'invited'=>'Invitation', 'waitlist'=>'Waiting list', 'requested'=>'Awaiting organizer confirmation', default=>ucfirst($reservation['status']),
            }) ?></p><?php endif; ?>
            <?php if ($externalPage): ?><a class="wf-lounge-text-link" href="<?= h($externalPage) ?>" target="_blank" rel="noopener noreferrer"><?= !$reservation && time()<(int)$listing['deadline'] ? 'Get a ticket' : 'Organizer ticket page' ?> <?= panelIcon('arrow') ?></a><?php endif; ?>
            <a class="button wf-lounge-button" href="<?= h($reservation ? '?view=mine' : ($featured ? $eventHref($featuredId) : '?view=experiences')) ?>">
                <?= $reservation ? 'Open My Events' : ($featured ? 'View experience' : 'View calendar') ?> <?= panelIcon('arrow') ?>
            </a>
        </div>
    </section>
    <section class="wf-lounge-horizon" aria-labelledby="wf-lounge-horizon-title">
        <header><h2 id="wf-lounge-horizon-title">On the Horizon</h2>
            <a class="wf-lounge-text-link" href="?view=experiences">View All Experiences <?= panelIcon('arrow') ?></a></header>
        <?php if (in_array('',array_column($horizon,3),true)): ?><p class="wf-lounge-art-note"><?= $showConcepts ? 'Explore by interest · Concept images' : (count(array_filter(array_column($horizon,3)))?'Some images are illustrative':'Concept images') ?></p><?php endif; ?>
        <ul>
            <?php foreach ($horizon as [$label,$href,$image,$photo]): ?>
            <li<?= $photo?' class="wf-horizon-photo"':'' ?>>
                <?php if ($photo): ?>
                    <a href="<?= h($photo) ?>" data-wf-photo="<?= h($label) ?>" aria-label="Enlarge photo of <?= h($label) ?>">
                        <img src="<?= h($photo) ?>" width="496" height="864" loading="lazy" decoding="async" alt="">
                    </a>
                <?php endif; ?>
                <a href="<?= h($href) ?>">
                <?php if (!$photo): ?><img src="<?= h('assets.php?file=home-'.$image) ?>" width="496" height="864" loading="lazy" decoding="async" alt=""><?php endif; ?>
                <span><?= h($label) ?> <?= panelIcon('arrow') ?></span>
            </a></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($home['galleries']): ?><a class="wf-lounge-text-link" href="?view=memories">Recent memories <?= panelIcon('arrow') ?></a><?php endif; ?>
    </section>
    <?php endif; ?>
    <?php endif; ?>
</section>
