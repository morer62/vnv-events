<?php
declare(strict_types=1);

// Waterfront adapter for VNV's wrapper → sidebar → main → navbar/content/footer.
// A standalone session supplies the navigation; never bootstrap the VNV user or tenant.
function panelIcon(string $name): string
{
    $paths = match ($name) {
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close' => '<path d="M5 5l14 14M19 5L5 19"/>',
        'home' => '<path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-8h6v8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-4m-3-12a4 4 0 0 1 0 8"/><circle cx="9" cy="7" r="4"/>',
        'ticket' => '<path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM14 7v10"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
        'eye' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2.2 2.2m9.6 9.6L19 19M19 5l-2.2 2.2m-9.6 9.6L5 19"/>',
        'mail' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'chat' => '<path d="M21 11a8 8 0 0 1-8 8H4l2-4a8 8 0 1 1 15-4Z"/><path d="M9 10h7m-7 4h4"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/>',
        'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'chart' => '<path d="M4 4v16h16M8 16v-4m5 4V8m5 8V5"/>',
        'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'crown' => '<path d="m2 6 5 4 5-6 5 6 5-4-2 12H4L2 6Zm3 15h14"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
        'arrow' => '<path d="M3 12h17m-6-6 6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        default => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    };
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
}

function panelPageIntro(string $eyebrow, string $title, string $icon, string $description = '', ?array $action = null): void
{
    ?>
    <header class="wf-page-intro">
        <span class="wf-page-intro-mark"><?= panelIcon($icon) ?></span>
        <div class="wf-page-intro-copy"><p class="kicker"><?= h($eyebrow) ?></p><h1><?= h($title) ?></h1>
            <?php if ($description!==''): ?><p><?= h($description) ?></p><?php endif; ?>
        </div>
        <?php if ($action): ?><a class="button<?= empty($action['primary'])?' wf-secondary':'' ?>" href="<?= h($action['url']) ?>"><?= h($action['label']) ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
    </header>
    <?php
}

function panelNavigation(array $u, array $home): array
{
    if ($u['role'] === 'admin' && $u['status'] === 'active') {
        return ['Club management'=>[
            ['Overview', '?view=home', 'home', 'home'],
            ['Users', '?view=operations&section=users&tab=team', 'users', 'users'],
            ['Interest Insights', '?view=operations&section=interest-insights', 'chart', 'interest-insights'],
            ['Membership requests', '?view=operations&section=membership', 'ticket', 'membership'],
            ['Experiences', '?view=operations&section=events', 'calendar', 'events'],
            ...(!empty($home['club_chat']) ? [['Club messages','?view=club-chat','chat','club-chat']] : []),
            ['CRM', '?view=operations&section=crm', 'users', 'crm'],
            ...($home['community_enabled'] ? [['Memories & Moderation', '?view=operations&section=moderation', 'image', 'moderation']] : []),
        ], 'Settings'=>[
            ['Payment Providers', '?view=operations&section=payment-settings', 'card', 'payment-settings'],
            ['SMTP Providers', '?view=operations&section=smtp-settings', 'mail', 'smtp-settings'],
            ['Membership Pricing & Payments', '?view=operations&section=annual-billing', 'card', 'annual-billing'],
            ['Service Area', '?view=operations&section=service-area', 'home', 'service-area'],
        ], 'Account'=>[['My profile', '?view=profile', 'user', 'profile']]];
    }
    if ($u['role'] === 'staff' && $u['status'] === 'active') {
        return ['Event operations'=>[
            ['Overview', '?view=home', 'home', 'home'],
            ['Membership requests', '?view=operations&section=membership', 'ticket', 'membership'],
            ['Assigned Experiences', '?view=operations&section=events', 'calendar', 'events'],
            ['CRM', '?view=operations&section=crm', 'users', 'crm'],
            ['Benefit Codes', '?view=operations&section=partner-codes', 'ticket', 'partner-codes'],
        ], 'Account'=>[['My profile', '?view=profile', 'user', 'profile']]];
    }
    $settings = ['Settings', '?view=settings', 'settings', 'settings'];
    $payments = !empty($home['billing_access']) ? [
        ['My Membership',MembershipBilling::paymentUrl(),'crown','billing'],
        ['Payment Methods',MembershipBilling::paymentUrl().'?section=cards','card','payment-methods'],
        ['Payment History',MembershipBilling::paymentUrl().'?section=history','chart','payment-history'],
    ] : [['My Membership','?view=membership','crown','membership']];
    $clubLinks=[
        ['Club events','?view=experiences&club=1','crown','club-events'],
        ...(!empty($home['ticket_access']) ? [['My Tickets','?view=tickets','ticket','tickets']] : []),
        ...(!empty($home['club_chat']) ? [['Club messages','?view=club-chat','chat','club-chat']] : []),
    ];
    if (($u['role'] ?? '')==='member' && $u['status']!=='active') {
        $links=[['Home','?view=home','home','home']];
        if (!empty($home['discovery_preview'])) {
            array_push($links,...$clubLinks);
            $links[]=['Discover','?view=experiences','calendar','experiences'];
            $links[]=['My Events','?view=mine','ticket','mine'];
            $links[]=['This Week','?view=week','calendar','week'];
            if ($home['connections'] !== null && MemberProfiles::enabled()) $links[]=['Messages','?view=messages','chat','messages'];
            if (MemberProfiles::enabled()) $links[]=['Experience map','?view=community','pin','community'];
            if (MemberProfiles::enabled()) $links[]=['Find profiles','?view=directory','users','directory'];
        }
        $links[]=['My Profile','?view=profile','user','profile'];
        array_push($links,...$payments);
        if (!empty($home['sponsor_drafts']) || !empty($home['sponsor_review'])) {
            $links[]=['Hosted Experiences','?view=hosted-experiences','calendar','hosted-experiences'];
        }
        if (!empty($home['host_crm'])) $links[]=['Guest CRM','?view=guest-crm','users','guest-crm'];
        $links[]=$settings;
        return ['My club'=>$links];
    }
    return ['My club'=>[
        ['Home', '?view=home', 'home', 'home'], ...$clubLinks, ['Discover', '?view=experiences', 'calendar', 'experiences'],
        ...(!empty($home['sponsor_active']) ? [['Hosted Experiences', '?view=hosted-experiences', 'calendar', 'hosted-experiences']] : []),
        ...(!empty($home['host_crm']) ? [['Guest CRM', '?view=guest-crm', 'users', 'guest-crm']] : []),
        ['My Events', '?view=mine', 'ticket', 'mine'],
        ['This Week', '?view=week', 'calendar', 'week'],
        ...($u['status'] === 'active' ? [['Preferred Partners', '?view=partners', 'image', 'partners']] : []),
        ...($u['status'] === 'active' ? [['My Benefit Codes', '?view=my-benefits', 'ticket', 'my-benefits']] : []),
        ...(MemberProfiles::enabled() ? [['Experience map', '?view=community', 'pin', 'community']] : []),
        ...(MemberProfiles::enabled() ? [['Find profiles', '?view=directory', 'users', 'directory']] : []),
        ...($home['community_enabled'] ? [['Memories', '?view=memories', 'image', 'memories']] : []),
        ...(MemberProfiles::enabled() && Community::connectionsEnabled() ? [['Messages', '?view=messages', 'chat', 'messages']] : []),
    ], 'Account'=>[
        ['My Profile', '?view=profile', 'user', 'profile'],
        ...$payments,
        $settings,
        ...($u['status']==='active' && (($home['onboarding_program']??'')==='sponsor' || !empty($home['sponsor_profile']))
            ? [['My Organization', '?view=organization', 'users', 'organization']] : []),
        ...($u['status'] === 'active' && $u['role'] === 'member' ? [['Notifications', '?view=notices', 'bell', 'notices']] : []),
    ]];
}

function panelShortcuts(array $groups): array
{
    $links = array_column(array_merge(...array_values($groups)), 1, 3);
    $keys = isset($links['users']) ? ['home','users','membership','events','crm']
        : ['home','community','profile','experiences',isset($links['hosted-experiences']) ? 'hosted-experiences' : 'week'];
    if (isset($links['messages'])) $links['community'] ??= '?view=profile#private-connections';
    $shortcuts = [];
    foreach ($keys as $key) if (isset($links[$key])) $shortcuts[$key] = $links[$key];
    return $shortcuts;
}

function openPanel(array $u, array $home, string $view, string $section): void
{
    $key = $view === 'operations' ? match ($section) {
        'partner-categories','partners','sponsors'=>'membership','roster'=>'events',
        'users'=>inputText($_GET,'tab')==='members'?'membership':'users',
        'crm-settings','crm-lead','crm-history'=>'crm',default=>$section,
    } : match ($view) { 'delete'=>'settings', 'member-profile','club-profile'=>'profile', default=>$view };
    if ($view==='experiences' && inputText($_GET,'club')==='1') $key='club-events';
    $role = match ($u['role']) { 'admin'=>'Level 1 / Administrator', 'staff'=>'Event Staff',
        default=>($home['onboarding_program'] ?? '')==='sponsor' || !empty($home['sponsor_active']) ? 'Vendor / Sponsor Area' : 'Member Area' };
    $groups = panelNavigation($u, $home);
    $entry = in_array($view,['billing','payment-methods','payment-history'],true) ? 'index.php' : '';
    $label = $role;
    if ($view==='billing') $label='My Membership';
    foreach ($groups as $links) foreach ($links as [$title, , , $linkKey]) if ($key === $linkKey) $label = $title;
    $unread = count(array_filter($home['notices'], static fn($notice) => empty($notice['read_at'])));
    $lounge = $view==='home' && $u['role']==='member';
    ?>
<div class="wrapper wf-panel<?= $lounge ? ' wf-panel-lounge' : '' ?>" data-panel-shell
    <?php if (!empty($_SESSION['mobile_panel'])): ?>data-mobile-tabs="<?= h(json_encode(panelShortcuts($groups), JSON_THROW_ON_ERROR)) ?>"<?php endif; ?>>
<aside class="sidebar vnv-events-sidebar" id="wf-sidebar" aria-label="Club navigation">
  <div class="sidebar-content">
  <div class="wf-sidebar-heading"><a class="sidebar-brand" href="<?= $entry ?>?view=home"><small>The Waterfront Mom Club</small><span>Welcome <?= h($u['name']) ?></span></a>
      <button type="button" class="wf-sidebar-close wf-icon-button" data-panel-close aria-label="Close navigation"><?= panelIcon('close') ?></button></div>
    <nav aria-label="Dashboard" class="sidebar-nav">
      <?php foreach ($groups as $title => $links): ?>
      <?php $groupActive = in_array($key, array_column($links, 3), true); ?>
      <?php $groupId = 'wf-nav-' . strtolower(str_replace(' ', '-', $title)); ?>
      <section class="wf-nav-group<?= $groupActive ? ' is-open' : '' ?>"><button type="button" class="wf-nav-heading" aria-expanded="<?= $groupActive ? 'true' : 'false' ?>" aria-controls="<?= h($groupId) ?>"><span><?= panelIcon(match ($title) {'Settings'=>'settings','Account'=>'user',default=>'home'}) ?><?= h($title) ?></span><?= panelIcon('chevron') ?></button>
      <div id="<?= h($groupId) ?>" class="wf-nav-panel"<?= $groupActive ? '' : ' inert' ?>><ul><?php foreach ($links as [$text,$url,$icon,$linkKey]): ?>
        <li class="sidebar-item<?= $key === $linkKey ? ' active' : '' ?>"><a class="sidebar-link" href="<?= h(str_starts_with($url,'?')?$entry.$url:$url) ?>"<?= $key === $linkKey ? ' aria-current="page"' : '' ?>><?= panelIcon($icon) ?><span><?= h($text) ?></span></a></li>
      <?php endforeach; ?></ul></div></section>
      <?php endforeach; ?>
    </nav>
</div></aside>
<div class="main">
<header class="navbar navbar-light navbar-bg wf-topbar">
  <div class="wf-header-title"><button type="button" class="sidebar-toggle wf-icon-button" data-panel-toggle aria-controls="wf-sidebar" aria-expanded="true" aria-label="Toggle navigation"><?= panelIcon('menu') ?></button>
    <?php if (!$lounge): ?><div><small><?= h($role) ?></small><span><?= h($label) ?></span></div><?php endif; ?>
  </div>
  <?php if ($lounge): ?><a class="wf-lounge-wordmark" href="?view=home" aria-label="The Waterfront Mom Club home">
    <span>The Waterfront</span><strong>Mom Club</strong><small>A VNV Events Community</small></a><?php endif; ?>
  <div class="wf-header-actions">
    <?php if ($u['role'] === 'member' && ($u['status'] === 'active' || !empty($home['discovery_preview'])) && MemberProfiles::enabled() && Community::connectionsEnabled()): ?>
    <a class="wf-icon-button wf-header-chat" href="<?= $entry ?>?view=messages" aria-label="Open private messages"><?= panelIcon('chat') ?></a><?php endif; ?>
    <?php if ($u['role'] === 'member' && $u['status'] === 'active'): ?><a class="wf-icon-button" href="<?= $entry ?>?view=notices" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>"><?= panelIcon('bell') ?><?php if ($unread): ?><span class="wf-unread"><?= $unread ?></span><?php endif; ?></a><?php endif; ?>
    <details class="wf-account"><summary aria-label="Account menu"><span class="wf-avatar" aria-hidden="true"><?= h(strtoupper(substr($u['name'], 0, 1))) ?></span><span><?= h($u['email']) ?></span></summary>
      <div class="wf-account-menu"><a href="<?= $entry ?>?view=profile">My Profile</a>
        <?php if ($u['role']==='member'): ?><a href="<?= $entry ?>?view=settings">Settings</a><?php endif; ?>
        <?php startForm('logout'); button('Sign out'); ?></div>
    </details>
  </div>
</header>
<button type="button" class="wf-scrim" data-panel-close aria-label="Close navigation" aria-hidden="true" tabindex="-1"></button>
<main id="main" class="content"><div class="container-fluid p-0" id="content">
<?php }

function closePanel(): void
{
    ?>
</div></main>
<footer class="footer wf-panel-footer"><span>The Waterfront Mom Club · Operated by VNV Events</span><nav aria-label="Support"><a href="?view=privacy">Privacy</a><a href="?view=terms">Terms</a><a href="mailto:contact@vnvevents.com">Support</a></nav></footer>
</div></div>
<?php }
