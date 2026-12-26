<?php
declare(strict_types=1);

/** No network requests for icons, and no third-party widgets in the private panel. */
function wfProfileIcon(string $key): string
{
    $shape=match ($key) {
        'instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.5"/><path d="M17.5 6.5h.1"/>',
        'facebook'=>'<path d="M19 3h-3a5 5 0 0 0-5 5v3H8v4h3v6h4v-6h3l1-4h-4V8c0-1 1-1 2-1h2z" fill="currentColor" stroke="none"/>',
        'linkedin'=>'<path d="M5 10v10m5-10v10m0-6a4 4 0 0 1 8 0v6"/><circle cx="5" cy="5" r="1.4" fill="currentColor"/>',
        'tiktok'=>'<path d="M14 3v13a4 4 0 1 1-4-4M14 3c.6 3.5 3 6 6.5 6"/>',
        'waterfront-brunch','food'=>'<path d="M4 13h16l-3 4H7zM12 13V3l6 8h-6m-2 0H6l4-5M3 20q2-2 4 0t5 0 5 0 4 0"/>',
        'move-together','wellness'=>'<path d="m3 10 5 5 8-8 5 5M6 13l-3 3m15-7 3-3M3 8l5 5m8-2 5 5M6 6l12 12M6 18 18 6"/>',
        'fresh-air'=>'<path d="M3 15q2-2 4 0t5 0 5 0 4 0M3 19q2-2 4 0t5 0 5 0 4 0M7 11a5 5 0 0 1 10 0M12 3v1M5 6l1 1m13-1-1 1"/>',
        'time-for-me','beauty'=>'<path d="M12 20C1 18 3 9 3 9c4 0 7 3 9 11 2-8 5-11 9-11 0 0 2 9-9 11ZM8 11c0-4 4-8 4-8s4 4 4 8"/>',
        'night-out'=>'<path d="M18 15A8 8 0 0 1 9 5a8 8 0 1 0 9 10ZM18 3v6M15 6h6"/>',
        'creative'=>'<path d="m5 19 2-5L18 3l3 3L10 17zM15 6l3 3M3 21h18"/>',
        default=>null,
    };
    if ($shape===null) return panelIcon('users');
    return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.$shape.'</svg>';
}

/** The caller supplies only the photo and fields this viewer is allowed to see. */
function wfProfileHeader(string $name,string $role,string $photo='',string $subtitle='',array $actions=[],string $cover='',bool $managePhotos=false,string $alt=''): void
{
    ?>
    <header class="wf-portrait-header">
        <div class="wf-portrait-landscape">
            <img src="<?= h($cover ?: 'assets.php?file=home-terrace') ?>" alt="<?= $cover?'Your cover photo':'' ?>" fetchpriority="high">
            <?php if (!$cover): ?><small>Concept image</small><?php endif; ?>
            <?php if ($managePhotos): ?>
                <a href="#wf-edit-photos" data-wf-open="wf-edit-photos" data-wf-slot="1" class="wf-cover-action" aria-label="Manage cover and profile photos"><?= panelIcon('image') ?> Photos</a>
            <?php endif; ?>
        </div>
        <div class="wf-portrait-identity">
            <div class="wf-portrait-avatar">
                <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="<?= h($alt ?: $name) ?>">
                <?php else: ?><span aria-hidden="true"><?= h(memberInitials($name)) ?></span><?php endif; ?>
            </div>
            <div class="wf-portrait-heading">
                <p class="kicker"><?= h($role) ?></p>
                <h1><?= h($name) ?></h1>
                <?php if ($subtitle): ?><p><?= h($subtitle) ?></p><?php endif; ?>
            </div>
            <?php if ($actions): ?><div class="wf-portrait-actions">
                <?php foreach ($actions as [$url,$label,$icon,$editor]): ?>
                    <a class="<?= $icon==='eye'?'wf-portrait-preview':'wf-portrait-primary' ?>" href="<?= h($url) ?>"
                        <?php if ($editor==='application'): ?>data-wf-edit-application<?php elseif ($editor): ?>data-wf-open="<?= h($editor) ?>"<?php endif; ?>>
                        <?= panelIcon($icon) ?> <?= h($label) ?>
                    </a>
                <?php endforeach; ?>
            </div><?php endif; ?>
        </div>
    </header>
    <?php
}

function wfProfileInterests(array $labels): void
{
    if (!$labels) return;
    $icons=array_flip(WebsiteRequests::PARTNER_INTERESTS);
    foreach (WebsiteRequests::INTERESTS as $key=>[$label]) $icons[$label]=$key;
    ?><ul class="wf-interest-tags"><?php foreach ($labels as $label): ?>
        <li><?= wfProfileIcon($icons[$label] ?? '') ?><?= h($label) ?></li>
    <?php endforeach; ?></ul><?php
}

function wfProfileAbout(array $details): void
{
    if ($details['bio']!==''): ?><div class="wf-profile-bio"><?= wfRich($details['bio']) ?></div><?php endif;
    wfProfileInterests(array_map(static fn(string $key):string=>WebsiteRequests::INTERESTS[$key][0],$details['interests']));
    if ($details['social']): ?><ul class="wf-social-links">
        <?php foreach ($details['social'] as $key=>$url):
            [$label,$domains]=MemberProfiles::NETWORKS[$key];
            if (!is_string($url) || !in_array(parse_url($url,PHP_URL_HOST),$domains,true) || !str_starts_with($url,'https://')) continue; ?>
            <li><a href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer"><?= wfProfileIcon($key) ?><?= h($label) ?></a></li>
        <?php endforeach; ?>
    </ul><?php endif;
}

function wfBusinessDetails(array $org,array $business,bool $compact=false): void
{
    $categories=[];
    foreach ($business['categories'] as $key) {
        if (isset(Partners::CATEGORIES[$key])) $categories[]=Partners::CATEGORIES[$key][0];
    }
    ?>
    <div class="wf-profile-bio"><?= wfRich($org['description']) ?></div>
    <?php wfProfileInterests($categories); ?>
    <div class="wf-business-links">
        <?php if ($org['website']): ?><a class="wf-organization-url" rel="noopener noreferrer" target="_blank" href="<?= h($org['website']) ?>">Visit website ↗</a><?php endif; ?>
        <?php if ($business['phone']): ?><a href="tel:+<?= h(preg_replace('/\D+/','',$business['phone'])) ?>"><?= h($business['phone']) ?></a><?php endif; ?>
        <?php if ($business['business_address']): ?>
            <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= h(rawurlencode($business['business_address'])) ?>" target="_blank" rel="noopener noreferrer"><?= panelIcon('pin') ?> <?= h($business['business_address']) ?></a>
        <?php endif; ?>
    </div>
    <?php wfApplicationPreferences(['outings'=>[],'interests'=>[],'social'=>$business['social']],$compact);
}

function wfApplicationPreferences(array $preferences,bool $compact=false): void
{
    $outings = array_intersect_key(ApplicationProfiles::OUTINGS, array_flip($preferences['outings']));
    foreach (['Interests'=>$preferences['interests'], 'Outings'=>$outings] as $title=>$values) {
        if (!$values) continue; ?>
        <div class="wf-application-answer">
            <h4><?= h($title) ?></h4>
            <ul class="wf-interest-tags"><?php foreach ($values as $value): ?><li><?= h($value) ?></li><?php endforeach; ?></ul>
        </div>
    <?php }
    if ($preferences['social']): ?>
        <div class="wf-application-answer"><?php if (!$compact): ?><h4>Social profiles</h4><?php endif; ?>
            <ul class="wf-social-links">
                <?php foreach ($preferences['social'] as $network=>$url):
                    if (!isset(MemberProfiles::NETWORKS[$network]) || !is_string($url)) continue;
                    [$label,$hosts] = MemberProfiles::NETWORKS[$network];
                    if (!str_starts_with($url, 'https://') || !in_array(parse_url($url, PHP_URL_HOST), $hosts, true)) continue; ?>
                    <li><a href="<?= h($url) ?>" rel="noopener noreferrer" target="_blank"><?= wfProfileIcon($network) ?><?= h($label) ?><?php if (!$compact): ?> <span><?= h($url) ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif;
}

/** Saved application data is available to its author and Level 1 only. */
function wfReviewIdentity(Club $club, array $viewer, array $person, ?array $application): void
{
    $id=$person['id'];
    $reviewing=$viewer['role']==='admin';
    $details=$reviewing?$club->memberProfiles()->forReview($viewer,$id):null;
    $intake=$reviewing?$club->websiteRequests()->accountIntake($viewer,$id):[];
    $photo=!empty($details['avatar']) ? '?view=profile-photo&id='.$id.'&slot=0' : ($application ? '?view=application-photo&id='.$id : '');
    $actions=$reviewing?[['?view=operations&section=users&tab=members&person='.$id.'#account-details','Edit profile','user','']]:[];
    $alt=(!empty($details['avatar'])?'Profile':'Application').' photo for '.$person['name'];
    wfProfileHeader($person['name'],'The Waterfront Mom Club · Member',$photo,!empty($person['county'])?$person['county'].' County':'',$actions,'',false,$alt);
    ?>
    <section class="wf-profile-spread" aria-label="Member profile">
            <?php if ($application): ?>
                <section class="wf-profile-card wf-profile-story">
                <h2>About me</h2>
                <div class="wf-profile-bio"><?= wfRich($application['introduction']) ?></div>
                <a class="wf-review-phone" href="tel:+<?= h(preg_replace('/\D+/', '', $application['phone'])) ?>"><?= h($application['phone']) ?></a>
                </section>
                <?php if ($application['preferences'] ?? null): ?>
                    <section class="wf-profile-card wf-profile-preferences">
                        <?php wfApplicationPreferences($application['preferences'],true); ?>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($details && ($details['bio']!=='' || $details['social'] || $details['interests'])): ?>
                <section class="wf-profile-card wf-profile-story">
                <h2>Shared with Level 1</h2>
                <?php wfProfileAbout($details); ?>
                </section>
            <?php elseif (!$application): ?><p>No introduction shared yet.</p><?php endif; ?>
            <?php foreach ($intake as $program=>$entry): ?>
                <section class="wf-profile-card wf-profile-intake">
                <h2><?= $program==='sponsor'?'Partner proposal':'Registration interests' ?></h2>
                <p class="wf-review-meta"><?= h(eastern($entry['received_at'])) ?> · <?= h($entry['city']) ?>, <?= h($entry['county']) ?></p>
                <?php wfProfileInterests($entry['labels']); ?>
                <?php if ($proposal=$entry['partner']): ?>
                    <p><strong><?= h((string)($proposal['organization'] ?? '')) ?></strong> · <?= h(WebsiteRequests::PARTNER_FORMATS[$proposal['format'] ?? ''] ?? '') ?></p>
                    <p><?= nl2br(h((string)($proposal['proposal'] ?? ''))) ?></p>
                <?php endif; ?>
                </section>
            <?php endforeach; ?>
    </section>
    <?php
}
