<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';
require dirname(__DIR__) . '/src/panel-layout.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; img-src 'self' https://waterfront.vnvevents.com https://res.cloudinary.com; media-src 'self' https://waterfront.vnvevents.com");

function h(string|int|null $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function memberInitials(string $name): string
{
    preg_match_all('/(?:^|[\s-])(\p{L})/u',$name,$letters);
    return mb_strtoupper(implode('',array_slice($letters[1] ?? [],0,2))) ?: 'WM';
}
function profileDate(int $seconds): string
{
    return (new DateTimeImmutable('@'.$seconds))->setTimezone(new DateTimeZone('America/New_York'))->format('M j, Y');
}
function field(string $label, string $name, string $type = 'text', string $auto = '', string $value = ''): void
{
    if ($type === 'password') {
        $id = 'club-password-' . $name;
        echo '<label for="' . h($id) . '">' . h($label) . '</label><div class="wf-password"><input required id="' . h($id)
            . '" type="password" name="' . h($name) . '" autocomplete="' . h($auto) . '"'
            . ($auto === 'new-password' ? ' minlength="' . Club::PASSWORD_MIN_LENGTH . '"' : '') . '>'
            . '<button hidden type="button" class="wf-icon-button" data-password-toggle aria-controls="' . h($id)
            . '" aria-pressed="false" aria-label="Show password">' . panelIcon('eye') . '</button></div>';
        return;
    }
    echo '<label>' . h($label) . '<input required name="' . h($name) . '" type="' . h($type) . '"'
        . ($auto !== '' ? ' autocomplete="' . h($auto) . '"' : '')
        . ' value="' . h($value) . '"></label>';
}
function startForm(string $action, array $state = [], bool $upload = false): void
{
    echo '<form method="post"' . ($upload?' enctype="multipart/form-data"':'') . '><input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'
        . '<input type="hidden" name="action" value="' . h($action) . '">';
    foreach ($state as $k => $v) echo '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
}
function button(string $label): void { echo '<button>' . h($label) . '</button></form>'; }
function courtesyTermForm(string|array $target, string $program, bool $fromQueue = false): void
{
    $label=$program==='sponsor'?'sponsor access':'membership';
    echo '<details class="wf-invite-panel"><summary>Grant complimentary '.h($label).'</summary>';
    $state = is_string($target)?['member'=>$target,'program'=>$program]:['program'=>$program];
    if ($fromQueue) $state['from_queue']='1';
    startForm('courtesy-term-grant',$state);
    if (is_array($target)) {
        echo '<label>Verified member <select name="member" required><option value="">Choose a member</option>';
        foreach ($target as $member) echo '<option value="'.h($member['id']).'">'.h($member['name'].' · '.$member['email']).'</option>';
        echo '</select></label>';
    }
    echo '<p class="wf-form-help">No payment or agreement is created. To extend an existing term, choose a date after it ends.</p>';
    field('Valid through (Eastern)', 'valid_through', 'date');
    echo '<label>Internal reason <textarea name="reason" required minlength="10" maxlength="500"></textarea></label>';
    button('Grant complimentary '.h($label));
    echo '</details>';
}
function managedUserEdit(array $user, string $tab): void
{
    echo '<a class="wf-row-action" href="'.h('?'.http_build_query(['view'=>'operations','section'=>'users','tab'=>$tab,
        'person'=>$user['id'],'q'=>inputText($_GET,'q'),'program'=>inputText($_GET,'program')]).'#account-details')
        .'" aria-label="Edit '.h($user['name']).'">Edit</a>';
}
function eastern(int|string $time): string
{
    return (new DateTimeImmutable('@' . $time))->setTimezone(new DateTimeZone('America/New_York'))->format('D, M j · g:i A T');
}

function easternInput(int|string $time): string
{
    return (new DateTimeImmutable('@' . $time))->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d\TH:i');
}

function partnerForm(?array $partner, array $accounts, string $account): void
{
    startForm('partner-save',$partner ? ['partner'=>$partner['id']] : [],true);
    echo '<label>Vendor / Sponsor account <select name="account" data-wf-partner-account'.($partner ? '' : ' required').'><option value="">Choose an account</option>';
    foreach ($accounts as $user) {
        echo '<option value="'.h($user['id']).'" data-name="'.h($user['organization'] ?: $user['name']).'" data-summary="'.h($user['description'] ?? '').'" data-website="'.h($user['website'] ?? '').'"'
            .($account===$user['id'] ? ' selected' : '').'>'.h(($user['organization'] ?: $user['name']).' · '.$user['email']).'</option>';
    }
    echo '</select></label>';
    echo '<label>Name <input name="name" required maxlength="140" value="'.h($partner['name'] ?? '').'"></label>';
    echo '<label>Short description <textarea name="summary" required maxlength="500">'.h($partner['summary'] ?? '').'</textarea></label>';
    echo '<label>Category <select name="category">';
    foreach (Partners::CATEGORIES as $slug=>[$title]) echo '<option value="'.h($slug).'"'.(($partner['category_slug'] ?? '')===$slug?' selected':'').'>'.h($title).'</option>';
    echo '</select></label>';
    foreach (['area'=>'Area','benefit'=>'Member-only offer and redemption terms','website'=>'HTTPS website'] as $key=>$label)
        echo '<label>'.h($label).' <input name="'.h($key).'" maxlength="'.($key==='benefit'?'250':($key==='area'?'120':'500')).'" value="'.h($partner[$key] ?? '').'"></label>';
    if (!empty($partner['logo_url'])) echo '<img class="wf-partner-logo" src="'.h($partner['logo_url']).'" width="160" height="96" alt="'.h($partner['name']).' logo">';
    echo '<label>Partner logo <input name="logo" type="file" accept="image/jpeg,image/png,image/webp"></label><p class="wf-form-help">JPEG, PNG or WebP, up to 2 MB. Upload a new file only when replacing the logo.</p>';
    echo '<label>Status <select name="status"><option value="draft"'.(($partner['status'] ?? 'draft')==='draft'?' selected':'').'>Draft</option><option value="published"'.(($partner['status'] ?? '')==='published'?' selected':'').'>Published</option></select></label>';
    button($partner ? 'Save partner' : 'Create partner draft');
}

function membershipOfferForm(Club $club, string $requestId, ?array $offer, bool $admin): void
{
    if ($offer && $offer['state'] !== 'draft') {
        echo '<p>Agreement: ' . h($offer['state']) . ' · $' . h(number_format((int)$offer['amount_cents']/100,2)) . ' USD</p>';
        if ($offer['paid_at']) echo '<p>Level 1 activated this ' . h($offer['program'] === 'sponsor' ? 'sponsor' : 'member') . ' term. It ends ' . h(eastern($offer['ends_at'])) . '.</p>';
        elseif ($offer['verified_at']) echo '<p>Provider payment verified. Membership is not active until Level 1 reviews and activates it.</p>';
        if ($offer['state'] === 'signed') echo '<p><a href="?view=membership-pdf&amp;id=' . h($offer['id']) . '">View signed PDF</a></p>';
        else echo '<p>Member sign-in link: <a href="' . h(storefrontUrl() . '/index.php?view=login') . '">Open member sign-in</a>. The agreement appears in their profile.</p>';
        if ($offer['state'] === 'signed' && !$offer['paid_at'] && !$offer['verified_at'] && $club->membershipCheckoutReady()) {
            $mode = $club->membershipPaymentEnvironment() === 'production' ? 'payment' : 'TEST payment';
            if ($offer['checkout_url'] && str_starts_with($offer['checkout_url'],'https://checkout.stripe.com/')) {
                echo '<label>Private ' . h($mode) . ' link <input readonly value="' . h($offer['checkout_url']) . '"></label>';
            } else {
                startForm('membership-payment-link',['offer'=>$offer['id']]);
                button('Create private ' . $mode . ' link');
            }
        }
        if ($admin && $offer['state'] === 'signed' && !$offer['paid_at'] && $offer['checkout_url'] && !$offer['verified_at']) {
            startForm('membership-payment-verify',['offer'=>$offer['id']]); button('Verify provider payment');
        }
        if ($admin && $offer['state'] === 'signed' && !$offer['paid_at'] && (!$offer['checkout_url'] || $offer['verified_at'])) {
            echo '<details class="wf-manual-grant"><summary>Level 1 · Activate annual membership</summary>';
            echo '<p>Verify payment and signed agreement before activation. Provider payment never activates access on its own.</p>';
            startForm('membership-manual-grant',['offer'=>$offer['id']]);
            if ($offer['verified_at']) echo '<input type="hidden" name="grant_type" value="verified_checkout"><p>Stripe checkout verified.</p>';
            else echo '<label>Fulfillment <select name="grant_type" required><option value="external_payment">Paid outside Waterfront</option><option value="complimentary">Complimentary</option></select></label>';
            echo '<label>External payment reference (required when paid) <input name="external_reference" maxlength="160" autocomplete="off"></label>';
            $base = max(time(), (int)($offer['current_expiry'] ?? 0));
            $defaultEnd = (new DateTimeImmutable('@'.$base))->setTimezone(new DateTimeZone('America/New_York'))->modify('+1 year')->modify('-1 day')->format('Y-m-d');
            echo '<label>Membership valid through <input name="expiry_date" type="date" required value="' . h($defaultEnd) . '"></label>';
            echo '<label>Reason and verification note <textarea name="reason" required minlength="10" maxlength="500"></textarea></label>';
            button('Record and activate membership');
            echo '</details>';
        }
        return;
    }
    startForm('membership-offer-save',['request'=>$requestId]);
    echo '<label>Program <select name="program" required><option value="member"' . (($offer['program'] ?? 'member')==='member'?' selected':'') . '>Club member</option><option value="sponsor"' . (($offer['program'] ?? '')==='sponsor'?' selected':'') . '>Annual sponsor (approved profile required)</option></select></label>';
    echo '<label>Concept <input name="concept" required maxlength="160" value="' . h($offer['concept'] ?? '') . '"></label>';
    echo '<label>Membership total (USD) <input name="amount" type="number" inputmode="decimal" min="0.01" max="999999.99" step="0.01" required value="'
        . h($offer ? number_format((int)$offer['amount_cents']/100,2,'.','') : '') . '"></label>';
    echo '<label>Approved agreement text <textarea name="agreement" required maxlength="20000" rows="10">'
        . h($offer['agreement_text'] ?? '') . '</textarea></label>';
    echo '<p>The exact text and total are locked when issued. No default legal terms are inserted.</p>';
    button($offer ? 'Save agreement draft' : 'Create agreement draft');
    if ($offer) {
        startForm('membership-offer-issue',['request'=>$requestId]);
        button('Issue agreement to member account');
    }
}

try {
    $url = storefrontUrl();
    $secure = str_starts_with($url, 'https://');
    if ($secure && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
        http_response_code(400);
        exit('HTTPS is required.');
    }
    session_name('waterfront_club');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['path' => rtrim(parse_url($url, PHP_URL_PATH) ?? '', '/') . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $club = new Club(connectClub(), sendClubLink(...));
    $token = (string) ($_SESSION['token'] ?? '');
    $u = $club->user($token);
    $view = inputText($_GET, 'view') ?: 'home';
    if ($view === 'dashboard') $view = $u ? 'home' : 'login';
    if ($u && in_array($view,['signup','signup-sent','login','activate-member'],true)) {
        setcookie(WebsiteRequests::SIGNUP_COOKIE, '', WebsiteRequests::signupCookieOptions($secure, true));
        header('Location: index.php?view=dashboard',true,303);
        exit;
    }
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!hash_equals($_SESSION['csrf'], inputText($_POST, 'csrf'))) throw new ClubError('Refresh the page and try again.', 403);
            $action = inputText($_POST, 'action');
            $result = clubAction($club, $action, $_POST, $token, $_FILES);
            if ($action === 'annual-membership-checkout' && str_starts_with((string)($result['checkout_url'] ?? ''),'https://checkout.stripe.com/')) {
                header('Location: ' . $result['checkout_url'], true, 303);
                exit;
            }
            if ($action === 'login') {
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $_SESSION['token'] = $result['token'];
            } elseif (in_array($action, ['logout', 'delete', 'reset'], true)) {
                $_SESSION = ['csrf'=>bin2hex(random_bytes(32))];
                session_regenerate_id(true);
            }
            if (in_array($action,['signup','login','logout','delete','reset'],true)) {
                setcookie(WebsiteRequests::SIGNUP_COOKIE, '', WebsiteRequests::signupCookieOptions($secure, true));
            }
            $_SESSION['notice'] = $result['message'] ?? 'Welcome back.';
            $next = match ($action) {
                'new-experience','restore-experience' => '?view=operations&section=events',
                'update-experience','ticket-draft-configure','publish-experience','publish-manual-experience','cancel-experience',
                'invite','complimentary-ticket','gallery-toggle','staff-assignment'
                    => '?view=operations&section=events&details=' . rawurlencode(inputText($_POST,'experience')) . '#experience-' . rawurlencode(inputText($_POST,'experience')),
                'host-experience-save' => '?view=hosted-experiences&edit=' . rawurlencode($result['experience']) . '#host-' . rawurlencode($result['experience']),
                'host-experience-submit' => '?view=hosted-experiences&details=' . rawurlencode($result['experience']) . '#host-' . rawurlencode($result['experience']),
                'host-experience-return' => '?view=operations&section=events&host=sponsors&details=' . rawurlencode($result['experience']) . '#experience-' . rawurlencode($result['experience']),
                'duplicate-experience' => '?view=operations&section=events&edit=' . rawurlencode((string) ($result['experience'] ?? '')) . '#experience-' . rawurlencode((string) ($result['experience'] ?? '')),
                'archive-experience' => '?view=operations&section=events&archived=1',
                'member-status','member-county','capacity-update' => '?view=operations&section=users&tab=members',
                'member-restore','operator-status','user-rename' => '?view=operations&section=users&tab=' . (in_array(inputText($_POST,'return_tab'),['team','members','suspended'],true) ? inputText($_POST,'return_tab') : 'team'),
                'user-contact-save' => '?view=operations&section=users&tab='
                    . (in_array(inputText($_POST,'return_tab'),['team','members','suspended'],true)?inputText($_POST,'return_tab'):'members')
                    . '&person='.rawurlencode(inputText($_POST,'user')).'#account-details',
                'operator-invite' => '?view=operations&section=users&tab=team',
                'member-invite','member-invite-resend' => '?view=operations&section=users&tab=members',
                'membership-review','membership-offer-save','membership-offer-issue','membership-test-link','membership-payment-link','membership-payment-verify','membership-manual-grant' => '?view=operations&section=membership',
                'annual-membership-activate' => inputText($_GET,'section')==='users' ? '?view=operations&section=users&tab=members' : '?view=operations&section=membership',
                'annual-membership-approve','annual-membership-email' => '?view=operations&section=membership',
                'membership-billing-save','membership-billing-toggle' => '?view=operations&section=annual-billing',
                'service-county-save' => '?view=operations&section=service-area',
                'membership-path-save','annual-membership-request','application-profile-save' => '?view=profile#membership-billing',
                'website-interest-transition' => '?view=home&requests=' . rawurlencode((string)($result['request_tab'] ?? 'new')) . '#website-requests',
                'payment-settings-save','payment-provider-key-init','payment-provider-save','payment-provider-verify','payment-provider-activate','payment-provider-deactivate' => '?view=operations&section=payment-settings',
                'smtp-settings-save' => '?view=operations&section=smtp-settings',
                'smtp-key-init' => '?view=operations&section=smtp-settings',
                'membership-renewal-request','membership-offer-sign' => '?view=profile',
                'sponsor-profile-save' => $view==='organization' ? '?view=organization' : '?view=profile#sponsor-organization',
                'sponsor-profile-review' => '?view=operations&section=sponsors&person='.rawurlencode(inputText($_POST,'member')).'#sponsor-details',
                'courtesy-term-grant' => inputText($_POST,'program')==='sponsor' ? '?view=operations&section=sponsors'
                    : (isChecked($_POST,'from_queue') ? '?view=operations&section=membership' : '?view=operations&section=users&tab=members'),
                'partner-category-save' => '?view=operations&section=partner-categories',
                'partner-save' => '?view=operations&section=partners',
                'partner-code-issue' => '?view=my-benefits',
                'partner-code-redeem' => '?view=operations&section=partner-codes',
                'crm-option-save' => '?view=operations&section=crm-settings&type=' . rawurlencode(inputText($_POST,'type')),
                'crm-lead-save' => '?view=operations&section=crm-lead&lead=' . rawurlencode((string)($result['lead'] ?? '')),
                'crm-lead-archive' => '?view=operations&section=crm&group=' . rawurlencode(inputText($_POST,'group')) . '&archived=' . (inputText($_POST,'archived')==='1'?'0':'1'),
                'check-in' => ($u['role']==='member' ? '?view=hosted-experiences&event=' : '?view=operations&section=roster&event=')
                    . rawurlencode(inputText($_POST, 'experience')) . '#roster-results',
                'signup' => '?view=signup-sent',
                'verify','reset','activate-admin','activate-staff','activate-member' => '?view=login',
                'login' => '?view=dashboard',
                'profile' => '?view=profile',
                'reserve','cancel-rsvp' => '?view=mine',
                'read-notices' => '?view=notices',
                'member-profile' => ($u['status'] ?? '')==='pending' ? '?view=profile#membership-billing' : '?view=profile',
                'unblock-member','connection-visibility','connection-request','connection-response','connection-remove','connection-block' => '?view=profile',
                'photo-moderate' => '?view=operations&section=moderation',
                'photo-upload','photo-remove','photo-report','member-report','photo-block','photo-tag','tag-response'
                    => '?view=memories&experience=' . rawurlencode(inputText($_POST,'experience')),
                default => '',
            };
            header('Location: index.php' . $next, true, 303);
            exit;
        } catch (ClubError $e) {
            http_response_code($e->status);
            $error = $e->getMessage();
        }
    }
    $home = clubHome($club, $u);
    $onboarding = null;
    if (($u['role'] ?? '') === 'member' && !empty($u['verified_at']) && $club->billing()->configuration()) {
        require dirname(__DIR__) . '/src/onboarding-state.php';
        $home['onboarding_program'] = $onboarding['program'];
    }
    $signupDraft = [];
    $signupFromRequest = false;
    if ($view === 'signup' && !$u) {
        if (is_string($_COOKIE[WebsiteRequests::SIGNUP_COOKIE] ?? null)) {
            $signupDraft = $club->websiteRequests()->signupPrefill($_COOKIE[WebsiteRequests::SIGNUP_COOKIE]);
            $signupFromRequest = (bool)$signupDraft;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['name','email','county','program','referral_code'] as $key) $signupDraft[$key] = inputText($_POST,$key);
        }
    }
    $staff = $u && in_array($u['role'], ['admin','staff'], true) && $u['status'] === 'active';
    $admin = $staff && $u['role'] === 'admin';
    $membershipEnabled = MembershipRequests::enabled();
    $section = inputText($_GET, 'section') ?: (inputText($_GET, 'event') !== '' ? 'roster' : 'events');
    if ($u && ($u['role'] ?? '')==='member' && $u['status']!=='active'
        && in_array($view,['experiences','mine','partners','my-benefits','sponsors','organization','memories','notices'],true)) {
        header('Location: index.php?view=profile#membership-billing',true,303);
        exit;
    }
    $allowedSections = $admin ? ['events','roster','users','moderation','partners','partner-categories','partner-codes','sponsors','crm','crm-settings','crm-lead','crm-history','payment-settings','smtp-settings','annual-billing','service-area'] : ['events','roster','partner-codes','crm','crm-settings','crm-lead','crm-history'];
    if ($staff) $allowedSections[] = 'membership';
    if ($u && $view==='operations' && (!$staff || !in_array($section,$allowedSections,true))) {
        http_response_code($staff ? 404 : 403);
        $view='module-unavailable';
    }
    if ($u && $view==='hosted-experiences' && !$home['sponsor_active']) {
        http_response_code(403);
        $view='module-unavailable';
    }
    if ($u && (($view==='operations' && $section==='moderation' && !$home['community_enabled'])
        || ($view==='memories' && !$home['community_enabled']))) {
        http_response_code(404);
        $view='module-unavailable';
    }
    if ($staff && $view==='operations' && in_array($section,['crm-lead','crm-history'],true)) {
        $requestedLead=inputText($_GET,'lead');
        if ($section==='crm-history' || $requestedLead!=='') {
            try { $club->crm()->lead($u,$requestedLead); }
            catch (ClubError $e) { $error=$e->getMessage(); $section='crm'; }
        }
    }
    $adminEventsView = $admin && $view==='operations' && $section==='events';
    $eventHostFilter = $adminEventsView ? inputText($_GET,'host') : '';
    $staffEvents = $staff && ($view === 'home' || $view === 'operations') ? $club->staffEvents($u,$eventHostFilter) : [];
    $archivedEvents = $adminEventsView ? $club->archivedEvents($u,$eventHostFilter) : [];
    $hostEvents = $view==='hosted-experiences' && $home['sponsor_active'] ? $club->hostedExperiences($u) : [];
    $metrics = $admin && $view === 'home' ? $club->overview($u) : [];
    $websiteRequests = null;
    if ($admin && $view === 'home') {
        try {
            $websiteRequests = $club->websiteRequests()->board($u, inputText($_GET,'requests'), (int)inputText($_GET,'request_page'));
        } catch (PDOException $e) {
            // Do not take down the existing dashboard if the additive migration is pending.
            error_log('Waterfront website request queue unavailable: ' . $e->getCode());
        }
    }
    $gallery = null;
    $galleryId = inputText($_GET,'experience');
    try {
        if ($view === 'membership-pdf') {
            $pdf = $club->membershipOffers()->signedPdf(clubAccess($club,$token),inputText($_GET,'id'));
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="waterfront-membership-agreement.pdf"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
        if ($view === 'photo') outputClubPhoto($club->community(),clubAccess($club,$token),inputText($_GET,'photo_id'));
        if ($view === 'application-photo') {
            $jpeg=$club->applicationProfiles()->photo(clubAccess($club,$token),inputText($_GET,'id'));
            header('Content-Type: image/jpeg'); header('Content-Length: '.strlen($jpeg));
            header('Cross-Origin-Resource-Policy: same-origin'); header('Cache-Control: private, no-store');
            echo $jpeg; exit;
        }
        if ($view === 'partner-logo') {
            $jpeg=$club->partners()->logo(clubAccess($club,$token),inputText($_GET,'id'));
            header('Content-Type: image/jpeg'); header('Content-Length: '.strlen($jpeg)); header('Cache-Control: private, no-store');
            echo $jpeg; exit;
        }
        if ($view === 'memories' && $galleryId !== '') $gallery = $club->community()->gallery(clubAccess($club,$token),$galleryId);
    } catch (ClubError $e) {
        http_response_code($e->status);
        if (in_array($view,['photo','partner-logo','application-photo'],true)) exit('Image not available.');
        $error = $e->getMessage();
    }
    $rosterContext = null;
    if ((($staff && $view==='operations' && $section==='roster') || ($view==='hosted-experiences' && $home['sponsor_active']))
        && ($event = inputText($_GET, 'event')) !== '') {
        try { $rosterContext = $club->rosterContext($u, $event); }
        catch (ClubError $e) { http_response_code($e->status); $error = $e->getMessage(); }
    }
} catch (Throwable $e) {
    error_log('Waterfront web request failed: ' . get_class($e));
    http_response_code(503);
    exit('The club is temporarily unavailable.');
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#142f3a"><meta name="description" content="A private South Florida experiences club for mothers, hosted by VNV Events.">
<title>The Waterfront Mom Club</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baskervville:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><?php if ($u): ?><link rel="stylesheet" href="assets.php?file=vnv-theme"><link rel="stylesheet" href="assets.php?file=vnv-panel"><?php endif; ?>
<link rel="stylesheet" href="assets.php?file=style"><link rel="stylesheet" href="assets.php?file=panel&amp;v=<?= filemtime(__DIR__.'/panel.css') ?>"><script defer src="assets.php?file=script&amp;v=<?= filemtime(__DIR__.'/club.js') ?>"></script>
</head><body<?= $u ? ' class="wf-private"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<?php if ($u): openPanel($u, $home, $view, $section); else: ?>
<header class="header"><a class="brand" href="https://waterfront.vnvevents.com/" aria-label="The Waterfront Mom Club home"><span>The Waterfront</span><small>Mom Club</small></a>
<nav aria-label="Club"><a href="https://waterfront.vnvevents.com/">The club</a>
<a href="?view=login">Member sign-in</a><a class="nav-cta" href="https://waterfront.vnvevents.com/?join=1#interest">Request to join <span aria-hidden="true">↗</span></a>
</nav></header>
<main id="main">
<?php endif; ?>
<?php if ($notice !== ''): ?><p role="status" class="message"><?= h($notice) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert" class="message error"><?= h($error) ?></p><?php endif; ?>
<?php if ($view === 'home' && $staff): ?>
<section class="wf-panel-page"><div class="wf-dashboard-hero"><div class="wf-dashboard-copy"><p class="kicker">The Waterfront Mom Club · <?= $admin ? 'Administration' : 'Event team' ?></p><h1><?= $admin ? 'Your club, at a glance.' : 'The moments you help make.' ?></h1><p>Welcome back, <?= h($u['name']) ?>. <?= $admin ? 'Manage members and experiences from one calm workspace.' : 'Find your assigned experiences and guest check-in in one place.' ?></p><a class="button wf-hero-action" href="?view=operations&amp;section=events"><?= $admin ? 'Manage experiences' : 'View assignments' ?> <span aria-hidden="true">↗</span></a></div><figure class="wf-dashboard-scene"><img src="https://waterfront.vnvevents.com/media/mimosa-cruise.webp" width="1400" height="1100" alt="Illustrative Waterfront Mom Club brunch concept"><figcaption>Club concept imagery</figcaption></figure></div>
<?php if ($admin): ?><dl class="wf-stats"><?php foreach ($metrics as $label=>$value): ?><div class="card"><dt><?= h($label) ?></dt><dd><?= h($value) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
<?php if ($admin) require dirname(__DIR__) . '/src/website-request-board.php'; ?>
<section class="wf-block"><h2><?= $admin ? 'Event workspace' : 'Assigned experiences' ?></h2>
<?php if (!$staffEvents): ?><p><?= $admin ? 'No experiences yet. Create your first draft when the event details are ready.' : 'No experiences have been assigned to you yet.' ?></p><?php endif; ?>
<div class="wf-actions"><a class="button" href="?view=operations&amp;section=events"><?= $admin ? 'Manage experiences' : 'View assigned experiences' ?></a>
<a class="button wf-secondary" href="?view=operations&amp;section=roster">Reservations &amp; Check-in</a>
<a class="button wf-secondary" href="?view=operations&amp;section=membership">Membership requests</a></div></section></section>
<?php elseif ($view === 'home'): ?>
<section class="hero<?= $u ? ' wf-member-hero' : '' ?>"><div><p class="kicker">A South Florida social club</p>
<h1><?= $u ? 'Welcome, ' . h($u['name']) : 'Make some time for yourself.' ?></h1>
<p>Curated moments for mothers: time with your kids, time with your family and time that’s yours.</p>
<?php if (!$u): ?><a class="button" href="https://waterfront.vnvevents.com/?join=1#interest">Open interest form <span aria-hidden="true">↗</span></a>
<p>Interested in joining? Send an interest request. No account needed.</p>
<?php elseif ($u['status'] === 'expired'): ?>
<div class="wf-onboarding-home"><div class="wf-onboarding-status"><strong>Membership expired</strong><p>Review your membership and request a renewal to regain club access.</p></div></div>
<a class="button" href="?view=profile#membership-billing">View renewal options</a>
<?php elseif ($u['status'] === 'pending'): ?>
<?php if ($onboarding): ?><div class="wf-onboarding-home"><div class="wf-onboarding-status"><strong><?= h($onboarding['label']) ?></strong><p><?= h($onboarding['next']) ?></p></div>
<?php require dirname(__DIR__) . '/src/annual-payment-status.php'; ?></div><?php endif; ?>
<a class="button" href="?view=profile<?= $onboarding ? '#membership-billing' : '' ?>"><?= h($onboarding['cta'] ?? 'Profile & membership') ?></a>
<?php else: ?><div class="wf-actions wf-member-shortcuts">
<a class="button" href="?view=experiences">Discover Events</a>
<a class="button wf-secondary" href="?view=profile#membership-billing">Membership &amp; payments</a>
<?php if ($home['sponsor_active']): ?><a class="button wf-secondary" href="?view=hosted-experiences">Hosted Experiences</a><?php endif; ?>
</div><?php endif; ?>
</div><?php if (!$u): ?><video controls preload="none" playsinline poster="https://waterfront.vnvevents.com/media/club-film.webp" aria-label="Meet The Waterfront Mom Club">
<source src="https://waterfront.vnvevents.com/media/club-film.mp4" type="video/mp4">
<track kind="captions" src="https://waterfront.vnvevents.com/media/club-film.vtt" srclang="en" label="English">
</video><?php else: ?><figure class="wf-member-scene"><img src="https://waterfront.vnvevents.com/media/mimosa-cruise.webp" width="1400" height="1100" alt="Illustrative Waterfront Mom Club yacht brunch concept"><figcaption>Club concept imagery</figcaption></figure><?php endif; ?></section>
<?php if ($u && $u['status'] === 'active'): ?>
<section class="wf-block wf-next-block"><div class="wf-next-heading"><p class="kicker">Your club calendar</p><h2>Next at Waterfront</h2></div>
<?php if ($featured = ($home['experiences'][0] ?? null)): ?>
<div class="wf-next-event"><span class="wf-next-mark" aria-hidden="true">W</span><div><h3><?= h($featured['title']) ?></h3><p><?= h(eastern($featured['starts_at'])) ?> · <?= h($featured['location']) ?></p></div></div>
<?php else: ?><p>New experiences will appear here when the club publishes them.</p><?php endif; ?>
<?php $upcoming = array_values(array_filter($home['reservations'], static fn($r) => (int)$r['ends_at'] > time() && $r['status'] !== 'cancelled')); ?>
<?php if ($upcoming): ?><h3>Your upcoming plans</h3><ul><?php foreach (array_slice($upcoming,0,3) as $reservation): ?><li><?= h($reservation['title']) ?> · <?= h(match($reservation['status']) {'invited'=>'Invitation', 'waitlist'=>'Waiting list', default=>'Confirmed'}) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="wf-next-links"><a href="?view=mine">Open My Events <span aria-hidden="true">↗</span></a>
<?php if ($home['galleries']): ?><a href="?view=memories">Recent memories <span aria-hidden="true">↗</span></a><?php endif; ?></div></section>
<?php endif; ?>
<?php if ($home['partner_categories']): ?><section class="wf-block"><h2>Preferred Partners</h2>
<p>A curated guide for members. Partner listings appear only after club review.</p>
<div class="activity-grid"><?php foreach ($home['partner_categories'] as $category): ?><article><h3><?= h($category['title']) ?></h3>
<p><?= h($category['description']) ?></p><p><?= count($category['partners']) ?> partner<?= count($category['partners'])===1?'':'s' ?> listed</p></article><?php endforeach; ?></div>
<a href="?view=partners">Explore Preferred Partners</a></section><?php endif; ?>
<?php if ($home['tip']): $tip = $home['tip']; ?>
<section class="tip"><p class="kicker">For the modern mom · Daily tip</p>
<h2><?= h($tip['title']) ?></h2><p><?= h($tip['body']) ?></p>
<?php if ($u && $u['role'] === 'member' && $u['status'] === 'active'):
    startForm('mark', ['item'=>$tip['id']]); ?>
<label class="choice"><input type="checkbox" name="checked" value="1" <?= in_array($tip['id'], $home['marks'], true) ? 'checked' : '' ?>> I tried this today</label>
<?php button('Save'); endif; ?></section>
<?php endif; ?>
<?php if ($home['activities']): ?>
<section><p class="kicker">Things to do in South Florida</p><h2>A little inspiration for your week</h2>
<p>Ideas you can do on your own schedule. These are suggestions, not bookable club events.</p>
<fieldset class="filters"><legend>Show activities for</legend>
<?php foreach ($home['categories'] as $key => $label): ?><label class="choice"><input type="checkbox" data-category="<?= h($key) ?>" checked><?= h($label) ?></label><?php endforeach; ?>
</fieldset><p id="filter-empty" role="status" hidden>Choose at least one category to see activities.</p>
<div class="activity-grid">
<?php foreach ($home['activities'] as $item): ?><article data-activity="<?= h($item['category']) ?>">
<p class="kicker"><?= h($home['categories'][$item['category']]) ?> · <?= h($item['area']) ?></p>
<h3><?= h($item['title']) ?></h3><p><?= h($item['body']) ?></p>
<?php if ($u && $u['role'] === 'member' && $u['status'] === 'active'): startForm('mark', ['item'=>$item['id']]); ?>
<label class="choice"><input type="checkbox" value="1" name="checked" <?= in_array($item['id'], $home['marks'], true) ? 'checked' : '' ?>> Save for later</label>
<?php button('Save'); endif; ?></article><?php endforeach; ?>
</div></section><?php endif; ?>
<?php elseif (in_array($view, ['login','signup','signup-sent','forgot','resend','verify','reset','activate-admin','activate-staff','activate-member'], true)): ?>
<section class="wf-auth"><div class="wf-auth-scene"><img src="https://waterfront.vnvevents.com/media/mimosa-cruise.webp" width="1400" height="1100" alt="Illustrative club brunch concept on the water"><div><p class="kicker">The Waterfront Mom Club</p><p>A seat for every side of you.</p><small>Club concept imagery</small></div></div><div class="wf-auth-card"><p class="kicker">Your club access</p>
<?php if ($view === 'signup-sent'): ?>
<h1>Check your email</h1><p>Use the verification link to confirm your email. Then sign in to finish your profile and request membership.</p>
<p><a href="?view=resend">Resend verification</a> · <a href="?view=login">Sign in</a></p>
<?php else: ?>
<?php $names = ['login'=>'Sign in','signup'=>'Create your free account','forgot'=>'Reset your password','resend'=>'Resend verification email','verify'=>'Verify your email','reset'=>'Choose a new password','activate-admin'=>'Activate administrator access','activate-staff'=>'Activate team access','activate-member'=>'Accept your Waterfront invitation']; ?>
<h1><?= h($names[$view]) ?></h1>
<?php startForm($view, in_array($view, ['verify','reset','activate-admin','activate-staff','activate-member'], true) ? ['token'=>inputText($_GET,'token')] : []); ?>
<?php if ($view === 'signup'): ?>
<?php if ($signupFromRequest): ?>
<div class="wf-signup-prefill"><p><strong>Details from your request</strong><br><?= h($signupDraft['name']) ?> · <?= h($signupDraft['email']) ?> · <?= h($signupDraft['county']) ?></p>
<?php if ((bool)$signupDraft['phone_provided']): ?><p class="wf-form-help">Your phone number is already with your request.</p><?php endif; ?>
<details<?= $error!=='' ? ' open' : '' ?>><summary>Edit contact details</summary>
<?php endif; ?>
<?php field('Your name', 'name', 'text', 'name', $signupDraft['name'] ?? '');
field('Email address', 'email', 'email', 'email', $signupDraft['email'] ?? ''); ?>
<label>County <select name="county" required><option value="">Choose your county</option>
<?php foreach ($club->serviceArea()->enabled() as $county): ?><option value="<?= h($county) ?>"<?= ($signupDraft['county'] ?? '')===$county ? ' selected' : '' ?>><?= h($county) ?></option><?php endforeach; ?></select></label>
<?php if ($signupFromRequest): ?></details></div><?php endif; ?>
<fieldset class="wf-signup-path"><legend>How would you like to join?</legend>
<?php foreach (MembershipBilling::PROGRAMS as $value=>$label): ?><label class="choice"><input type="radio" name="program" value="<?= h($value) ?>" required<?= ($signupDraft['program'] ?? '')===$value?' checked':'' ?>> <strong><?= h($label) ?></strong></label><?php endforeach; ?>
</fieldset><p class="wf-form-help">Registration reserves applicable member pricing. It does not take payment or activate access.</p>
<label>Referral code (optional) <input name="referral_code" maxlength="10" autocomplete="off" value="<?= h($signupDraft['referral_code'] ?? '') ?>"></label>
<?php elseif (!in_array($view, ['verify','reset','activate-admin','activate-staff','activate-member'], true)):
    field('Email address', 'email', 'email', 'email');
endif;
if (in_array($view, ['login','signup','reset','activate-admin','activate-staff','activate-member'], true)) field($view === 'login' ? 'Password' : 'Password (at least 8 characters)', 'password', 'password', $view === 'login' ? 'current-password' : 'new-password');
if (in_array($view,['signup','activate-member'],true)): ?><label class="choice"><input required type="checkbox" name="adult_terms" value="1"> I am 18 or older and accept the <a href="?view=terms">club terms</a>.</label><p>See our <a href="?view=privacy">privacy notice</a>.</p><?php endif;
button($names[$view]); ?>
<?php if ($view === 'login'): ?>
<p><a href="?view=forgot">Forgot password?</a> · <a href="?view=resend">Resend verification</a></p>
<p>Already a Waterfront member through VNV Events? <a href="https://vnvevents.com/panel/waterfront">Use your existing VNV account</a>.</p>
<?php endif; ?>
<?php endif; ?>
<p class="wf-auth-back"><a href="https://waterfront.vnvevents.com/">← Return to the club</a></p></div></section>
<?php elseif (in_array($view,['terms','privacy','guidelines'],true)): ?>
<section class="narrow"><p class="kicker">The Waterfront Mom Club</p>
<?php if ($view === 'terms'): ?>
<h1>Club terms</h1><p>Waterfront is operated by VNV Events for adults aged 18 or older. Creating an account is free and does not guarantee approval or a place at an experience. Please respect other members, their privacy and event staff. Never share another guest’s details without permission.</p>
<p>For photo uploads and tags, see the <a href="?view=guidelines">community and photo guidelines</a>.</p>
<?php elseif ($view === 'guidelines'): ?>
<h1>Community &amp; photo guidelines</h1>
<p>Upload only images you have permission to share, with permission from every identifiable adult shown. For this release, do not upload images identifying children. Do not post intimate, sexual, hateful, harassing, violent or otherwise unlawful content, or photos exposing someone’s private information.</p>
<p>Staff review images before sharing them with approved attendees of the same event. Tag only people who have opted in. A tag is not displayed unless the member accepts it. You can remove your upload or tag, report photos or members, and block other members from your gallery experience.</p>
<p>For help, urgent privacy concerns or removal requests, <a href="mailto:contact@vnvevents.com">contact club support</a>.</p>
<?php else: ?>
<h1>Privacy notice</h1><p>The club uses your name, email, county, optional referral code, sign-in data, preferences and reservation records to operate your account and experiences. A referral is linked to the referring member for club administration; their account details are not shown to you. Email links help verify and recover your account. Club staff see only the information necessary to manage the club or an assigned event.</p>
<p>Membership applications may include a contact number, an introduction and a profile photo. The applicant and Level 1 administrators can see the application material; other members cannot. This does not share your private community bio.</p>
<p>Optional profile fields are private. Photos are reviewed by club administrators and shared only with eligible attendees after approval. If you enable tags, those attendees may see your display name for tag requests; tags require your acceptance. We strip embedded file metadata from uploaded photo files.</p>
<p>Private connections are optional. If you opt in, checked-in adult attendees of the same completed event who also opt in can see your display name and request a connection. There is no public member directory or messaging. You can decline, remove or block a connection, or turn the feature off; turning it off removes your existing requests and connections.</p>
<p>You can request deletion by signing in and choosing <a href="?view=delete">Delete account</a>. If you cannot sign in, <a href="?view=forgot">reset your password</a> or <a href="mailto:contact@vnvevents.com">contact VNV Events</a>.</p>
<?php endif; ?></section>
<?php elseif (!$u): ?>
<section class="narrow"><h1>Sign in to continue</h1><a class="button" href="?view=login">Sign In</a></section>
<?php elseif ($view === 'module-unavailable'): ?>
<section class="wf-panel-page"><h1>This section is unavailable</h1><p>Use your club dashboard to see the sections available to your account.</p><a class="button" href="?view=home">Back to dashboard</a></section>
<?php elseif ($view === 'profile' || $view === 'delete'): ?>
<?php $isMemberProfile = $view === 'profile' && $u['role'] === 'member'; ?>
<section class="<?= $isMemberProfile ? 'wf-member-profile' : 'narrow' ?>">
<?php if ($view === 'profile'): ?>
<?php if (!$isMemberProfile): ?><p class="kicker">Your account</p>
<h1>Profile</h1><p><?= h($u['email']) ?></p>
<?php startForm('profile'); field('Name', 'name', 'text', 'name', $u['name']); button('Save profile'); endif; ?>
<?php if ($isMemberProfile):
$term = $home['access_term'];
$latestRenewal = null;
$latestApplication = null;
foreach ($home['membership_requests'] as $request) {
    if ($request['kind'] === 'renewal') $latestRenewal ??= $request;
    if ($request['kind'] === 'initial') $latestApplication ??= $request;
}
$accessStatus = $u['status']==='active' ? 'Active' : (($term['state'] ?? '')==='scheduled' ? 'Scheduled'
    : ($u['status']==='expired' ? 'Expired' : ($onboarding['label'] ?? (($latestApplication['state'] ?? '')==='declined' ? 'Application declined' : 'Pending review'))));
$profileErrorAction = !empty($error) ? inputText($_POST,'action') : '';
$memberProfile = $home['member_profile']; ?>
<header class="wf-profile-hero">
  <span class="wf-profile-monogram" aria-hidden="true"><?= h(memberInitials($u['name'])) ?></span>
  <div><p class="kicker">The Waterfront Mom Club</p><h1>Profile</h1><p class="wf-profile-name"><?= h($u['name']) ?></p></div>
</header>
<?php require dirname(__DIR__) . '/src/annual-profile.php'; ?>
<div class="wf-profile-grid">
  <section class="wf-profile-card wf-profile-access" aria-labelledby="wf-access-title">
    <h2 id="wf-access-title">Club access</h2>
    <p class="wf-profile-status" data-status="<?= $accessStatus==='Active' ? 'active' : 'other' ?>"><?= h($accessStatus) ?><?= !empty($term['complimentary']) ? ' · Complimentary' : '' ?></p>
    <?php if ($term): ?><dl class="wf-profile-facts">
      <?php if ($term['state']==='scheduled'): ?><div><dt>Starts</dt><dd><?= h(profileDate($term['starts_at'])) ?></dd></div><?php endif; ?>
      <div><dt><?= $term['state']==='expired' ? 'Ended' : 'Valid through' ?></dt><dd><?= h(profileDate($term['ends_at']-1)) ?></dd></div>
      <?php if ($term['state']==='active' && ($latestRenewal['state'] ?? '')==='fulfilled' && ($nextExpiry=$club->memberAccess()->nextExpiry($u['id'],$term['ends_at']))): ?>
        <div><dt>Next term valid through</dt><dd><?= h(profileDate($nextExpiry-1)) ?></dd></div>
      <?php endif; ?>
    </dl><?php elseif ($u['status']==='pending'): ?><p>Club access starts after the Waterfront team activates your membership.</p><?php endif; ?>
    <?php if ($region=$home['member_region']): ?><dl class="wf-profile-facts">
      <div><dt>County</dt><dd><?= h($region['county'] ?: 'Not assigned yet') ?></dd></div>
      <?php if ($region['referral_code']): ?><div><dt>Your referral code</dt><dd><code><?= h($region['referral_code']) ?></code></dd></div>
      <div><dt>Verified referrals</dt><dd><?= h($region['referrals']) ?></dd></div><?php endif; ?>
    </dl><?php endif; ?>
    <?php if (in_array($u['status'],['active','expired'],true)): ?>
      <?php if ($latestRenewal): ?><p class="wf-profile-renewal">Renewal: <?= h(match($latestRenewal['state']) {
          'requested'=>'Request received', 'offer_pending'=>'In review', 'fulfilled'=>'Completed', 'declined'=>'Declined', default=>'In review'
      }) ?>.</p><?php endif; ?>
      <?php if (!in_array($latestRenewal['state'] ?? '', ['requested','offer_pending'], true)):
          startForm('membership-renewal-request'); button('Request renewal review'); endif; ?>
    <?php endif; ?>
  </section>
  <section class="wf-profile-card wf-profile-personal" id="private-profile" aria-labelledby="wf-personal-title">
    <p class="kicker">Private</p><h2 id="wf-personal-title">My private profile</h2>
    <?php if ($memberProfile): ?>
    <p>Your bio and area are only visible to you.</p>
    <?php startForm('member-profile'); ?>
    <label><span>Short bio <span class="wf-profile-optional">(optional)</span></span><textarea name="bio" maxlength="400" rows="3"><?= h($profileErrorAction==='member-profile' ? inputText($_POST,'bio') : $memberProfile['bio']) ?></textarea></label>
    <label><span>General area <span class="wf-profile-optional">(optional)</span></span><input name="area" maxlength="80" value="<?= h($profileErrorAction==='member-profile' ? inputText($_POST,'area') : $memberProfile['area']) ?>" autocomplete="address-level2"></label>
    <?php if ($u['status']==='active' && $home['community_enabled']): ?><label class="choice"><input name="tag_opt_in" value="1" type="checkbox" <?= $memberProfile['tag_opt_in']?'checked':'' ?>> Allow tag requests from attendees of my events.</label><?php endif; ?>
    <?php button($memberProfile['bio']!=='' || $memberProfile['area']!=='' ? 'Save private profile' : 'Create private profile'); ?>
    <?php else: ?><p>Renew your club access to edit your private profile.</p><?php endif; ?>
    <details class="wf-profile-editor" <?= $profileErrorAction==='profile' ? 'open' : '' ?>><summary>Account details</summary>
      <p class="wf-profile-email"><?= h($u['email']) ?></p>
      <?php startForm('profile'); ?><label>Display name <input name="name" maxlength="120" required autocomplete="name" value="<?= h($profileErrorAction==='profile' ? inputText($_POST,'name') : $u['name']) ?>"></label><?php button('Save display name'); ?>
    </details>
  </section>
</div>
<?php endif;
if ($membershipEnabled && $isMemberProfile && $home['membership_offers']): ?>
<h2>Membership agreements</h2>
<?php foreach ($home['membership_offers'] as $offer): ?><article class="wf-block"><h3><?= h($offer['concept']) ?></h3>
<p><?= h($offer['program']==='sponsor'?'Annual sponsor offer':'Annual club membership offer') ?> · $<?= h(number_format((int)$offer['amount_cents']/100,2)) ?> USD · <?= h($offer['paid_at'] ? 'Activated by the club' : ($offer['verified_at'] ? 'Payment verified; awaiting Level 1 activation' : ($offer['state']==='signed'?'Signed, awaiting payment':'Ready for your signature'))) ?></p>
<details><summary>Read the exact agreement</summary><div><?= nl2br(h($offer['agreement_text'])) ?></div></details>
<?php if ($offer['state']==='offered'): startForm('membership-offer-sign',['offer'=>$offer['id']],true); ?>
<label>Type your full signature name <input name="signature_name" required maxlength="120" autocomplete="name"></label>
<label>Or upload a signature image <input name="signature_image" type="file" accept="image/png,image/jpeg"></label>
<label class="choice"><input type="checkbox" name="esign_consent" value="1" required> I have read this exact agreement and agree to sign it electronically.</label>
<?php button('Sign membership agreement'); ?>
<?php else: ?><p><a href="?view=membership-pdf&amp;id=<?= h($offer['id']) ?>">View signed PDF</a></p>
<?php if (!$offer['paid_at'] && !$offer['verified_at'] && $club->membershipCheckoutReady() && $offer['checkout_url'] && str_starts_with($offer['checkout_url'],'https://checkout.stripe.com/')): ?>
<p><a class="button" href="<?= h($offer['checkout_url']) ?>" rel="noreferrer">Open <?= $club->membershipPaymentEnvironment()==='production'?'private':'TEST' ?> checkout</a></p>
<?php endif; endif; ?></article><?php endforeach; ?>
<?php endif;
if ($u['role']==='member' && !empty($u['verified_at']) && ($u['status']!=='pending' || !$onboarding))
    require dirname(__DIR__) . '/src/sponsor-profile-panel.php';
if ($isMemberProfile && ($home['blocked_members'] || $home['connections'])): ?>
<section class="wf-profile-card wf-profile-privacy"><p class="kicker">Privacy &amp; preferences</p>
<?php
if ($home['blocked_members']): ?><h3>Blocked members</h3>
<?php foreach ($home['blocked_members'] as $blocked): ?><p><?= h($blocked['name']) ?></p>
<?php startForm('unblock-member',['member'=>$blocked['id']]); button('Unblock'); endforeach; endif;
$connections=$home['connections']; if ($connections): ?>
<h2>Private connections</h2><p>Only checked-in adult attendees of the same completed event can discover each other after both opt in. There is no public directory or messaging.</p>
<?php if (!$connections['enabled']): startForm('connection-visibility',['enabled'=>'1']); button('Allow fellow attendees to connect');
else: ?><details><summary>Turn off connections</summary><p>This removes all existing requests and connections. You can opt in again later.</p>
<?php startForm('connection-visibility'); button('Turn off and remove connections'); ?></details>
<?php foreach (['incoming'=>'Requests for you','outgoing'=>'Requests you sent','accepted'=>'Your connections','suggestions'=>'Fellow attendees'] as $kind=>$heading): ?>
<?php if ($connections[$kind]): ?><h3><?= h($heading) ?></h3><?php foreach ($connections[$kind] as $person): ?><article><strong><?= h($person['name']) ?></strong>
<?php if ($kind==='incoming'): startForm('connection-response',['member'=>$person['id'],'accept'=>'1']); button('Accept');
startForm('connection-response',['member'=>$person['id']]); button('Decline');
elseif ($kind==='suggestions'): startForm('connection-request',['member'=>$person['id']]); button('Request connection');
else: startForm('connection-remove',['member'=>$person['id']]); button($kind==='outgoing'?'Cancel request':'Remove connection'); endif;
startForm('connection-block',['member'=>$person['id']]); button('Block member'); ?></article>
<?php endforeach; endif; endforeach; endif; endif; ?></section><?php endif; ?>
<div class="<?= $isMemberProfile ? 'wf-profile-actions' : '' ?>">
<?php startForm('logout'); button('Sign out'); ?>
<?php if ($isMemberProfile): ?><a href="?view=privacy">Privacy &amp; account help</a><a class="danger" href="?view=delete">Delete account</a><?php endif; ?>
</div>
<?php elseif ($u['role'] === 'member'): ?>
<h1>Delete your account</h1><p>This permanently deletes your Waterfront account and associated club reservations and preferences.</p>
<?php startForm('delete'); field('Current password','password','password','current-password'); ?>
<label class="choice"><input required name="confirm" value="1" type="checkbox"> I understand this cannot be undone.</label>
<?php button('Permanently delete my account'); endif; ?>
</section>
<?php elseif ($view === 'sponsors' && $u['role'] === 'member'): ?>
<section><p class="kicker">The Waterfront Mom Club</p><h1>Club sponsors</h1>
<?php if ($u['status'] !== 'active'): ?><p>Club access is pending.</p>
<?php elseif (!$home['sponsor_directory']): ?><p>No active sponsors are listed yet.</p>
<?php else: ?><div class="activity-grid"><?php foreach ($home['sponsor_directory'] as $sponsor): ?><article class="wf-block"><h2><?= h($sponsor['organization']) ?></h2><p><?= h($sponsor['description']) ?></p><?php if ($sponsor['website']): ?><a href="<?= h($sponsor['website']) ?>" target="_blank" rel="nofollow noopener noreferrer">Visit website ↗</a><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?></section>
<?php elseif ($view === 'partners' && $u['role'] === 'member'): ?>
<section><p class="kicker">The Waterfront Mom Club</p><h1>Preferred Partners</h1>
<p>A curated South Florida guide. Benefits appear only when confirmed and published by the club.</p>
<p><a class="button wf-secondary" href="?view=my-benefits">My Benefit Codes</a></p>
<?php $publishedCategories=array_filter($home['partner_categories'],static fn($category)=>$category['partners']!==[]);
if (!$publishedCategories): ?><article class="wf-block"><h2>No partners listed yet</h2><p>When the club publishes an offer, you can see it and claim your code here.</p><a href="?view=experiences">Explore club experiences</a></article><?php endif; ?>
<?php foreach ($publishedCategories as $category): ?><section class="wf-block"><h2><?= h($category['title']) ?></h2>
<?php if ($category['image_url']): ?><img class="wf-partner-image" src="<?= h($category['image_url']) ?>" width="800" height="450" loading="lazy" alt="<?= h($category['title']) ?> category photograph"><?php endif; ?>
<p><?= h($category['description']) ?></p>
<div class="activity-grid"><?php foreach ($category['partners'] as $partner): ?><article>
<?php if ($partner['logo_url']): ?><img class="wf-partner-logo" src="<?= h($partner['logo_url']) ?>" width="160" height="96" loading="lazy" alt="<?= h($partner['name']) ?> logo"><?php endif; ?>
<h3><?= h($partner['name']) ?></h3><p><?= h($partner['summary']) ?></p>
<?php if ($partner['area']): ?><p><?= h($partner['area']) ?></p><?php endif; ?>
<?php if ($partner['benefit']): ?><p><strong>Member benefit:</strong> <?= h($partner['benefit']) ?></p><?php endif; ?>
<?php if ($partner['benefit']): if ($partner['member_code']): ?><p class="wf-benefit-code"><span>Your private code</span><strong><?= h($partner['member_code']) ?></strong></p><p>Show this code when you use the offer. It can be marked used once by the club team.</p>
<?php else: startForm('partner-code-issue',['partner'=>$partner['id']]); button('Generate my benefit code'); endif; endif; ?>
<?php if ($partner['website']): ?><a href="<?= h($partner['website']) ?>" rel="noopener noreferrer">Visit partner website</a><?php endif; ?>
</article><?php endforeach; ?></div></section><?php endforeach; ?></section>
<?php elseif ($view === 'my-benefits' && $u['role'] === 'member'): ?>
<?php require dirname(__DIR__) . '/src/member-benefits-panel.php'; ?>
<?php elseif ($view === 'organization' && $u['role'] === 'member' && (($home['onboarding_program']??'')==='sponsor' || $home['sponsor_profile'])): ?>
<section><p class="kicker">Vendor / Sponsor Area</p><h1>My Organization</h1>
<p><a href="?view=profile#membership-billing">View membership and payments</a></p>
<?php if ($home['sponsor_active']): ?><p><a class="button wf-secondary" href="?view=hosted-experiences">Hosted Experiences</a></p><?php endif; ?>
<?php require dirname(__DIR__) . '/src/sponsor-profile-panel.php'; ?></section>
<?php elseif ($view==='hosted-experiences' && $home['sponsor_active']): ?>
<?php require dirname(__DIR__) . '/src/hosted-experiences-panel.php'; ?>
<?php elseif ($view === 'experiences' || $view === 'mine'): ?>
<section><p class="kicker">The Waterfront Mom Club</p><h1><?= $view === 'mine' ? 'My Events' : 'Discover' ?></h1>
<?php if ($u['status'] !== 'active'): ?><p>Club access is pending. You can browse and reserve experiences after approval.</p>
<?php elseif ($view === 'experiences'): ?>
<?php if (!$home['experiences']): ?><p>No upcoming club experiences have been published yet.</p><?php endif;
$reservationsPerEvent = array_column($home['reservations'], null, 'experience_id');
$discoverId=inputText($_GET,'details');
$e=array_column($home['experiences'],null,'id')[$discoverId] ?? null; ?>
<?php if ($home['experiences']): ?>
<div class="wf-table-wrap" id="discover-table" role="region" aria-label="Upcoming club experiences" tabindex="0">
<table class="wf-user-table"><thead><tr><th scope="col">Experience</th><th scope="col">Date (ET)</th><th scope="col">Category</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($home['experiences'] as $item): ?><tr>
<td><strong><?= h($item['title']) ?></strong><br><small><?= h($item['location']) ?></small></td><td><?= h(eastern($item['starts_at'])) ?></td>
<td><?= h($home['categories'][$item['category']] ?? '') ?></td>
<td><a class="wf-row-action" href="?view=experiences&amp;details=<?= h($item['id']) ?>#discover-details">View experience</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; if ($e): ?><article class="wf-block wf-list-detail" id="discover-details">
<a href="?view=experiences#discover-table">Back to experiences</a>
<p class="kicker"><?= h($home['categories'][$e['category']] ?? '') ?></p><h2><?= h($e['title']) ?></h2>
<p><?= h(eastern($e['starts_at'])) ?> · <?= h($e['location']) ?></p><p><?= h($e['description']) ?></p>
<?php if ($u['role'] === 'member'):
$reservation = $reservationsPerEvent[$e['id']] ?? [];
$rsvpStatus = $reservation['status'] ?? '';
if (!empty($reservation['checked_in_at'])): ?><p>Arrival recorded</p>
<?php elseif ($rsvpStatus === 'confirmed'): ?><p><?= !empty($reservation['complimentary'])?'Complimentary ticket confirmed':'RSVP confirmed' ?></p>
<?php elseif ($rsvpStatus === 'waitlist'): ?><p>On the waiting list</p>
<?php elseif ($rsvpStatus === 'invited' && time() < (int) $e['starts_at']): startForm('reserve',['experience'=>$e['id']]); button('Accept invitation');
elseif ($e['method'] === 'free' && time() < (int) $e['deadline']): startForm('reserve',['experience'=>$e['id']]); button('RSVP');
else: ?><p><?= match($e['method']) {'free'=>'RSVP is closed','manual'=>'Complimentary tickets are issued by the club team.',default=>'Reservation details coming soon'} ?></p><?php endif; endif; ?>
</article><?php endif; ?>
<?php else: ?>
<?php $eventTab=inputText($_GET,'tab')==='history'?'history':'upcoming';
$eventNow=time();
$memberEvents=array_filter($home['reservations'],static fn($r)=>((int)$r['ends_at']<$eventNow || $r['status']==='cancelled')===($eventTab==='history')); ?>
<nav class="wf-user-tabs" aria-label="My Events"><a href="?view=mine"<?= $eventTab==='upcoming'?' aria-current="page"':'' ?>>Upcoming</a><a href="?view=mine&amp;tab=history"<?= $eventTab==='history'?' aria-current="page"':'' ?>>History</a></nav>
<?php if (!$memberEvents): ?><article class="wf-block"><h2><?= $eventTab==='upcoming'?'No upcoming reservations':'No past reservations' ?></h2>
<p><?= $eventTab==='upcoming'?'Your reservations and waiting list entries will appear here.':'Past and cancelled reservations will appear here.' ?></p>
<a href="?view=experiences">Discover experiences</a></article><?php endif; ?>
<?php if ($memberEvents): ?><div class="wf-table-wrap" role="region" aria-label="<?= $eventTab==='history'?'Reservation history':'Upcoming reservations' ?>" tabindex="0">
<table class="wf-user-table wf-list-wide"><thead><tr><th scope="col">Experience</th><th scope="col">Date (ET)</th><th scope="col">Status</th>
<th scope="col">Reservation</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($memberEvents as $r): ?><tr><td><strong><?= h($r['title']) ?></strong><br><small><?= h($r['location']) ?></small></td><td><?= h(eastern($r['starts_at'])) ?></td>
<td><span class="wf-user-badge<?= $r['status']==='confirmed'?' is-active':'' ?>"><?= h(ucfirst($r['status'])) ?></span><?php if ($r['checked_in_at']): ?><br><small>Arrival recorded</small><?php endif; ?></td>
<td><?php if ($r['status'] === 'confirmed'): ?><?= !empty($r['complimentary'])?'Complimentary ticket':'Reservation reference' ?>: <code><?= h($r['id']) ?></code><?= $r['ticket_type']?' · '.h($r['ticket_type']):'' ?><?php else: ?>—<?php endif; ?></td><td>
<?php if ($r['status'] === 'invited' && time() < (int) $r['starts_at']): startForm('reserve',['experience'=>$r['experience_id']]); button('Accept invitation'); endif; ?>
<?php if ($r['status'] !== 'cancelled' && time() < (int) $r['starts_at']): startForm('cancel-rsvp',['experience'=>$r['experience_id']]); button('Cancel RSVP'); endif; ?>
</td></tr><?php endforeach; ?></tbody></table></div><?php endif; endif; ?></section>
<?php elseif ($view === 'memories' && $u['status']==='active' && $home['member_profile']): ?>
<section><p class="kicker">Private event albums</p><h1>Memories</h1>
<?php if (!$gallery): ?>
<p>You can view an album after attending an experience and when the club opens it.</p>
<?php if (!$home['galleries']): ?><p>No albums available yet.</p><?php endif; ?>
<?php foreach ($home['galleries'] as $g): ?><article><h2><?= h($g['title']) ?></h2><p><?= h(eastern($g['ends_at'])) ?></p>
<a href="?view=memories&amp;experience=<?= h($g['id']) ?>">Open album</a></article><?php endforeach; ?>
<?php else: ?>
<p><a href="?view=memories">All albums</a> · <a href="?view=guidelines">Photo guidelines</a></p>
<details><summary>Share a photo for review</summary>
<?php startForm('photo-upload',['experience'=>$galleryId],true); ?>
<label>Choose a photo <input required type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
<label class="choice"><input required name="photo_consent" value="1" type="checkbox"> I accept the photo guidelines and have permission to share this image. No identifiable children appear in it.</label>
<?php button('Send for review'); ?></details>
<?php if (!$gallery['photos']): ?><p>There are no photos in this album yet.</p><?php endif; ?>
<div class="activity-grid album"><?php foreach ($gallery['photos'] as $photo): $state=['experience'=>$galleryId,'photo_id'=>$photo['id']]; ?>
<article><img loading="lazy" src="?view=photo&amp;photo_id=<?= h($photo['id']) ?>" alt="A photo from this private event">
<?php if ($photo['own']): ?>
<p class="kicker">Your photo · <?= h($photo['state']==='pending'?'Awaiting review':$photo['state']) ?></p>
<?php if ($photo['state']==='approved' && $gallery['taggable']): ?>
<details><summary>Request a tag</summary><?php startForm('photo-tag',$state); ?>
<label>Attendee<select required name="recipient"><option value="">Choose an attendee</option>
<?php foreach ($gallery['taggable'] as $candidate): ?><option value="<?= h($candidate['id']) ?>"><?= h($candidate['name']) ?></option><?php endforeach; ?>
</select></label><?php button('Request tag'); ?></details><?php endif; ?>
<details><summary>Remove photo</summary><p>This removes the photo from this album and its tags.</p>
<?php startForm('photo-remove',$state); button('Permanently remove this photo'); ?></details>
<?php else: ?>
<?php if ($photo['my_tag']==='pending'): startForm('tag-response',$state+['accept'=>1]); button('Accept my tag'); endif; ?>
<?php if (in_array($photo['my_tag'],['pending','accepted'],true)): startForm('tag-response',$state); button($photo['my_tag']==='pending'?'Decline tag':'Remove my tag'); endif; ?>
<details><summary>Report or block</summary>
<?php foreach (['photo-report'=>'Report photo','member-report'=>'Report uploader'] as $action=>$label): startForm($action,$state); ?>
<label><?= h($label) ?><select name="reason" required><option value="">Select a reason</option>
<?php foreach (Community::REASONS as $reason=>$reasonLabel): ?><option value="<?= h($reason) ?>"><?= h($reasonLabel) ?></option><?php endforeach; ?>
</select></label><?php button($label); endforeach; ?>
<?php startForm('photo-block',$state); button('Block uploader'); ?></details>
<?php endif; ?>
<?php if ($photo['tags']): ?><p class="copy">Tagged: <?= h(implode(', ',$photo['tags'])) ?></p><?php endif; ?>
</article><?php endforeach; ?></div><?php endif; ?></section>
<?php elseif ($view === 'notices' && $u['role'] === 'member' && $u['status'] === 'active'): ?>
<section><p class="kicker">Your club</p><h1>Notifications</h1>
<?php if (!$home['notices']): ?><p>No notifications yet.</p><?php else: startForm('read-notices'); button('Mark all as read'); endif; ?>
<?php foreach ($home['notices'] as $n): ?><article><p class="kicker"><?= h(noticeLabel($n['kind'])) ?><?= $n['read_at'] ? '' : ' · New' ?></p>
<h2><?= h($n['title']) ?></h2><p><?= h(eastern($n['created_at'])) ?></p></article><?php endforeach; ?></section>
<?php elseif ($view === 'operations' && $staff): ?>
<section class="wf-panel-page"><p class="kicker">Club operations</p><h1><?= h(match($section) {'users'=>'My Users', 'membership'=>'Membership requests', 'payment-settings'=>'Payment Providers', 'smtp-settings'=>'SMTP Providers', 'annual-billing'=>'Membership Pricing & Payments', 'service-area'=>'Service Area', 'roster'=>'Reservations & Check-in', 'moderation'=>'Memories & Moderation', 'partners'=>'Preferred Partners', 'partner-categories'=>'Partner Categories', 'partner-codes'=>'Member Benefit Codes', 'sponsors'=>'Sponsor Profiles', 'crm'=>'CRM Leads', 'crm-settings'=>'CRM Categories, Stages & Statuses', 'crm-lead'=>'Lead Details', 'crm-history'=>'Lead History', default=>$admin?'Experiences':'Assigned Experiences'}) ?></h1>
<?php $settingsTabs=['payment-settings'=>'Payment Providers','smtp-settings'=>'SMTP Providers','annual-billing'=>'Membership Pricing & Payments','service-area'=>'Service Area']; ?>
<?php if ($admin && isset($settingsTabs[$section])): ?><nav class="wf-user-tabs" aria-label="Club settings">
<?php foreach ($settingsTabs as $key=>$label): ?><a href="?view=operations&amp;section=<?= h($key) ?>"<?= $section===$key?' aria-current="page"':'' ?>><?= h($label) ?></a><?php endforeach; ?>
</nav><?php endif; ?>
<?php if ($section==='annual-billing' && $admin) require dirname(__DIR__) . '/src/annual-settings.php'; ?>
<?php if ($section==='service-area' && $admin) require dirname(__DIR__) . '/src/service-area-settings.php'; ?>
<?php if ($section === 'payment-settings' && $admin):
    $providerRegistry=$club->paymentProviders();
    $providerRows=$providerRegistry->list($u);
    $activeProvider=$providerRegistry->activeCredentials();
    $editId=inputText($_GET,'edit');
    $editing=null;
    foreach ($providerRows as $candidate) if ($candidate['id']===$editId) $editing=$candidate;
?>
<section class="wf-block"><h2>Payment providers</h2>
<p>Manage Waterfront's own payment accounts. Credentials are kept in its private vault, separate from VNV Events. Only Level 1 can configure and activate a provider.</p>
<p class="wf-payment-notice" role="status">Legacy agreement checkout: <?= $club->membershipCheckoutReady() ? h($club->membershipPaymentEnvironment()==='production'?'Production provider ready':'Sandbox provider ready') : 'Closed' ?>.</p>
<p>For annual member and sponsor payments without an estimate, manage the prices and opening schedule in <a href="?view=operations&amp;section=annual-billing">Membership Pricing &amp; Payments</a>.</p>
<?php if (!PaymentProviders::keyReady()): ?>
<p>Initialize private encrypted storage before entering provider credentials. Back up the generated key with Waterfront's database; losing it makes saved credentials unreadable.</p>
<?php startForm('payment-provider-key-init'); button('Initialize private payment storage'); ?>
<?php else: ?>
<p><?php if ($editing): ?><a href="?view=operations&amp;section=payment-settings">Add Payment Provider</a><?php else: ?><button type="button" class="wf-provider-open" data-open-payment-provider>Add Payment Provider</button><?php endif; ?></p>
<div class="wf-table-wrap" tabindex="0" role="region" aria-label="Waterfront payment providers">
<table class="wf-user-table"><thead><tr><th>Provider</th><th>Name</th><th>Environment</th><th>Currency</th><th>Status</th><th>Verified</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($providerRows as $p): ?>
<tr><td data-label="Provider"><strong><?= h(ucfirst($p['provider_type'])) ?></strong></td>
<td data-label="Name"><?= h($p['provider_name']) ?></td>
<td data-label="Mode"><?= h($p['environment']==='production'?'Production':'Sandbox') ?></td>
<td data-label="Currency"><?= h($p['currency']) ?></td>
<td data-label="Status"><span class="wf-user-badge<?= $p['is_active']?' is-active':'' ?>"><?= $p['is_active']?'Active':'Inactive' ?></span></td>
<td data-label="Verified"><?= $p['is_verified']?'API key verified':'API key not verified' ?><?= $p['last_verified_at']?' · '.h(eastern($p['last_verified_at'])):'' ?><?php if ($p['provider_type']==='stripe'): ?><br><small><?= $p['has_webhook']?'Webhook secret saved':'Webhook secret missing' ?></small><?php endif; ?></td>
<td data-label="Actions"><?php if (!$p['is_active']): ?><a href="?view=operations&amp;section=payment-settings&amp;edit=<?= h($p['id']) ?>#provider-form">Edit</a><?php else: ?>Active provider<?php endif; ?>
<?php startForm('payment-provider-verify',['provider_id'=>$p['id']]); button('Test'); ?>
<?php if ($p['is_active']): startForm('payment-provider-deactivate',['provider_id'=>$p['id']]); button('Deactivate');
elseif ($p['is_verified'] && $p['provider_type']==='stripe' && $p['has_webhook']): startForm('payment-provider-activate',['provider_id'=>$p['id']]); button('Activate');
else: ?><?= $p['provider_type']==='square'?'Square checkout not connected':($p['is_verified']?'Add the webhook secret in Edit to activate':'Test before activating') ?><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$providerRows): ?><tr><td colspan="7">No Waterfront payment provider configured yet.</td></tr><?php endif; ?>
</tbody></table></div>
<dialog class="wf-provider-dialog" id="provider-form" aria-labelledby="wf-provider-title"<?= $editing?' data-open-on-load="1"':'' ?>>
<div class="wf-provider-dialog-head"><h3 id="wf-provider-title"><?= $editing?'Edit '.h($editing['provider_name']):'Add payment provider' ?></h3><button type="button" data-close-payment-provider aria-label="Close payment provider form">×</button></div>
<?php startForm('payment-provider-save',$editing?['provider_id'=>$editing['id']]:[]); ?>
<label>Provider <select name="provider_type" required><option value="stripe"<?= ($editing['provider_type']??'stripe')==='stripe'?' selected':'' ?>>Stripe</option><option value="square"<?= ($editing['provider_type']??'')==='square'?' selected':'' ?>>Square</option></select></label>
<label>Name <input name="provider_name" required maxlength="100" value="<?= h($editing['provider_name']??'') ?>"></label>
<label>Environment <select name="environment"><option value="sandbox"<?= ($editing['environment']??'sandbox')==='sandbox'?' selected':'' ?>>Sandbox</option><option value="production"<?= ($editing['environment']??'')==='production'?' selected':'' ?>>Production</option></select></label>
<label>Publishable key / Square application ID <input name="public_key" required maxlength="255" autocomplete="off" value="<?= h($editing['public_key']??'') ?>"></label>
<label>Secret key / Square access token <input name="secret_key" type="password" autocomplete="new-password" maxlength="1024"<?= $editing?'':' required' ?> placeholder="<?= $editing?'Leave blank to keep existing secret':'Required for a new provider' ?>"></label>
<label>Webhook signing secret (Stripe only) <input name="webhook_secret" type="password" autocomplete="new-password" maxlength="1024" placeholder="<?= $editing?'Leave blank to keep existing secret':'Add before activating Stripe' ?>"></label>
<label>Square location ID (Square only) <input name="location_id" maxlength="100" value="<?= h($editing['location_id']??'') ?>"></label>
<p class="wf-provider-help">You can save and test a provider now. Before activating Stripe, create a separate webhook endpoint in the matching Stripe test or live environment for <code><?= h(storefrontUrl().'/membership-webhook.php') ?></code>. Subscribe to <code>checkout.session.completed</code> and <code>checkout.session.async_payment_succeeded</code>, then edit this provider and paste that endpoint's <code>whsec_...</code> signing secret. This is not your Stripe API secret key. Saved secrets are never displayed again.</p>
<p>Square credentials can be stored and tested here, but Square membership checkout is not connected yet and cannot be activated. Do not send members to Square from this screen.</p>
<?php button($editing?'Save provider changes':'Add provider'); ?>
<button type="button" class="wf-provider-cancel" data-close-payment-provider>Cancel</button>
</dialog>
<?php endif; ?></section>
<?php endif; ?>
<?php if ($section === 'smtp-settings' && $admin): $smtpSettings=$club->smtpSettings()->current($u); ?>
<section class="wf-block"><h2>Transactional email</h2><p>Level 1 configures Waterfront's own SMTP provider. A test message must be accepted before these settings replace the private server fallback. The password is never displayed.</p>
<div class="wf-table-wrap" role="region" aria-label="SMTP provider status" tabindex="0"><table class="wf-user-table"><thead><tr>
<th scope="col">Provider</th><th scope="col">Host</th><th scope="col">Status</th><th scope="col">Private storage</th><th scope="col">Actions</th></tr></thead>
<tbody><tr><td>Transactional email</td><td><?= h($smtpSettings['host'] ?: '—') ?></td>
<td><?= $smtpSettings['configured'] ? 'Verified; confirm inbox delivery' : ($smtpSettings['env_fallback'] ? 'Private server fallback; not verified here' : 'Not configured') ?></td>
<td><?= $smtpSettings['key_ready'] ? 'Ready' : 'Missing' ?></td><td><a class="wf-row-action" href="?view=operations&amp;section=smtp-settings&amp;edit=1#smtp-editor"><?= $smtpSettings['configured']?'Edit':'Configure' ?></a></td></tr></tbody></table></div>
<?php if (inputText($_GET,'edit')==='1' || inputText($_POST,'action')==='smtp-settings-save'): ?>
<div class="wf-list-detail" id="smtp-editor"><h3>SMTP configuration</h3>
<?php if ($smtpSettings['key_ready']): startForm('smtp-settings-save'); ?>
<label>SMTP host <input name="smtp_host" required maxlength="255" value="<?= h($smtpSettings['host']) ?>" autocomplete="off"></label>
<label>Port <select name="smtp_port"><option value="587"<?= (int)$smtpSettings['port']===587?' selected':'' ?>>587 · TLS</option><option value="465"<?= (int)$smtpSettings['port']===465?' selected':'' ?>>465 · SSL</option><option value="2525"<?= (int)$smtpSettings['port']===2525?' selected':'' ?>>2525 · TLS</option></select></label>
<label>Security <select name="smtp_security"><option value="tls"<?= $smtpSettings['security']==='tls'?' selected':'' ?>>TLS</option><option value="ssl"<?= $smtpSettings['security']==='ssl'?' selected':'' ?>>SSL</option></select></label>
<label>Username <input name="smtp_user" required maxlength="255" value="<?= h($smtpSettings['user']) ?>" autocomplete="off"></label>
<label>SMTP password <input name="smtp_password" type="password" autocomplete="new-password" maxlength="1024"<?= $smtpSettings['configured']?'':' required' ?> placeholder="<?= $smtpSettings['configured']?'Leave blank to keep the saved password':'Required for first setup' ?>"></label>
<label>From email <input name="from_email" type="email" required maxlength="190" value="<?= h($smtpSettings['from_email']) ?>"></label>
<label>From name <input name="from_name" required maxlength="120" value="<?= h($smtpSettings['from_name']) ?>"></label>
<p>Saving sends one test email to <?= h($u['email']) ?>. If SMTP rejects it, the existing configuration remains unchanged.</p>
<?php button('Test and save SMTP provider'); else: ?>
<p>Set up private encryption storage to add your SMTP provider here. This creates a key outside the public website; keep it in your secure server backup. If an older SMTP provider already exists, restore its original key instead.</p>
<?php startForm('smtp-key-init'); button('Initialize private SMTP storage'); endif; ?></div><?php endif; ?></section>
<?php endif; ?>
<?php if ($section === 'membership'): $membershipQueue=$club->membership()->queue($u); $annualBillingReady=$club->billing()->configuration(); ?>
<p>Review new applications and renewals. Level 1 can authorize annual payment or grant complimentary access.</p>
<h2>New applicants</h2>
<?php if (!$membershipQueue['applicants']): ?><p>No verified applications to review.</p><?php endif; ?>
<div class="wf-membership-queue">
<?php foreach ($membershipQueue['applicants'] as $applicant):
$annualPath = $annualBillingReady ? $club->billing()->reviewPath($u,$applicant['id']) : null;
$annualOffer = $annualBillingReady && $applicant['request_id'] ? $club->billing()->offerForRequest($applicant['request_id']) : null;
$applicationProfile = $admin && ($annualPath['program'] ?? '')==='member' ? $club->applicationProfiles()->details($u,$applicant['id']) : null;
?><article class="wf-membership-entry" id="applicant-<?= h($applicant['id']) ?>"><h3><?= h($applicant['name']) ?></h3>
<p><?= h($applicant['email']) ?> · <?= h($applicant['county'] ?: 'County not assigned') ?> · <?= h(str_replace('_',' ', $applicant['review_state'] ?: 'Awaiting review')) ?></p>
<?php if (!empty($annualPath['program'])): ?><p><?= h(MembershipBilling::PROGRAMS[$annualPath['program']]) ?><?= $annualPath['program']==='member' && $annualPath['founder_cents']!==null ? ' · Founding rate reserved' : '' ?></p><?php endif; ?>
<?php if ($applicationProfile): ?>
<details class="wf-invite-panel"><summary>View application profile</summary>
<img src="?view=application-photo&amp;id=<?= h($applicant['id']) ?>" alt="Application photo for <?= h($applicant['name']) ?>" width="140" height="140" style="object-fit:cover;border-radius:12px" loading="lazy">
<p><?= nl2br(h($applicationProfile['introduction'])) ?></p>
<p><a href="tel:+<?= h(preg_replace('/\D+/', '', $applicationProfile['phone'])) ?>"><?= h($applicationProfile['phone']) ?></a></p>
</details>
<?php endif; ?>
<?php if ($annualOffer): require dirname(__DIR__) . '/src/annual-approval.php';
elseif (!$applicant['review_state'] || $applicant['review_state']==='requested'):
if ($admin && $applicant['county']): courtesyTermForm($applicant['id'],'member',true);
elseif ($admin): ?><p><a href="?view=operations&amp;section=users&amp;tab=members&amp;q=<?= rawurlencode($applicant['email']) ?>">Assign county in Users</a></p><?php endif;
if (!empty($annualPath['program'])):
    if (!$applicant['request_id']): ?><p>Registered. Membership request not yet submitted.</p><?php
    elseif ($admin && $annualPath['program']==='member' && !$applicationProfile): ?><p>Profile incomplete: waiting for the member’s introduction and photo.</p><?php
    elseif ($admin): startForm('annual-membership-approve',['request'=>$applicant['request_id']]);
        if ($annualPath['vendor_title']): ?><p><strong>First experience: <?= h($annualPath['vendor_title']) ?></strong><br><?= h($annualPath['vendor_plan']) ?><br>Preferred member price: <?= h($annualPath['vendor_price']) ?></p>
        <label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> First experience and preferred pricing verified.</label><?php endif;
        if ($annualPath['program']==='sponsor'): ?><p><a href="?view=operations&amp;section=sponsors&amp;q=<?= h(rawurlencode($applicant['email'])) ?>">Find this organization in Sponsor Profiles</a></p><?php endif;
        button('Authorize annual payment');
    endif;
elseif ($membershipEnabled): startForm('membership-review',['member'=>$applicant['id'],'kind'=>'initial','decision'=>'offer_pending']); button('Approve for contract'); endif;
startForm('membership-review',['member'=>$applicant['id'],'kind'=>'initial','decision'=>'declined']); button('Decline application');
elseif ($membershipEnabled && $applicant['review_state']==='offer_pending' && $applicant['request_id']):
$offer=$club->membershipOffers()->forRequest($u,$applicant['request_id']);
membershipOfferForm($club,$applicant['request_id'],$offer,$admin); endif; ?>
</article><?php endforeach; ?></div>
<h2>Renewal requests</h2>
<?php if (!$membershipQueue['renewals']): ?><p>No renewal requests yet.</p><?php endif; ?>
<div class="wf-membership-queue">
<?php foreach ($membershipQueue['renewals'] as $renewal):
$annualPath = $annualBillingReady ? $club->billing()->reviewPath($u,$renewal['user_id']) : null;
$annualOffer = $annualBillingReady ? $club->billing()->offerForRequest($renewal['id']) : null;
?><article class="wf-membership-entry" id="renewal-<?= h($renewal['id']) ?>"><h3><?= h($renewal['name']) ?></h3><p><?= h($renewal['email']) ?> · <?= h(eastern($renewal['created_at'])) ?> · <?= h(str_replace('_',' ', $renewal['state'])) ?></p>
<?php if ($annualOffer): require dirname(__DIR__) . '/src/annual-approval.php';
elseif ($renewal['state']==='requested'):
if ($admin) courtesyTermForm($renewal['user_id'],'member',true);
if (!empty($annualPath['program'])):
    if ($admin): startForm('annual-membership-approve',['request'=>$renewal['id']]);
        if ($annualPath['vendor_title']): ?><label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> Vendor participation and preferential pricing reviewed.</label><?php endif;
        button('Authorize annual renewal payment');
    endif;
elseif ($membershipEnabled): startForm('membership-review',['member'=>$renewal['user_id'],'kind'=>'renewal','decision'=>'offer_pending']); button('Approve for contract'); endif;
startForm('membership-review',['member'=>$renewal['user_id'],'kind'=>'renewal','decision'=>'declined']); button('Decline renewal');
elseif ($membershipEnabled && $renewal['state']==='offer_pending'):
$offer=$club->membershipOffers()->forRequest($u,$renewal['id']);
membershipOfferForm($club,$renewal['id'],$offer,$admin); endif; ?>
</article><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($section === 'sponsors' && $admin): ?>
<p>Sponsors remain Level 5 members. Profile approval alone does not grant access. An administrator can grant an approved organization a complimentary term without issuing or charging an agreement.</p>
<?php $sponsorFilters=['all'=>'All','pending'=>'Awaiting review','approved'=>'Approved','declined'=>'Declined'];
$sponsorFilter=inputText($_GET,'tab');
if (!isset($sponsorFilters[$sponsorFilter])) $sponsorFilter='all';
$sponsorSearch=mb_substr(trim(inputText($_GET,'q')),0,120);
$sponsorQueue=$club->sponsors()->queue($u,$sponsorFilter,$sponsorSearch); ?>
<nav class="wf-user-tabs" aria-label="Sponsor profile status"><?php foreach ($sponsorFilters as $key=>$label): ?><a href="?view=operations&amp;section=sponsors&amp;tab=<?= h($key) ?><?= $sponsorSearch!=='' ? '&amp;q='.h(rawurlencode($sponsorSearch)) : '' ?>"<?= $key===$sponsorFilter?' aria-current="page"':'' ?>><?= h($label) ?></a><?php endforeach; ?></nav>
<form method="get" class="wf-user-search"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="sponsors"><input type="hidden" name="tab" value="<?= h($sponsorFilter) ?>"><label for="wf-sponsor-search">Search by organization, name or email</label><div><input id="wf-sponsor-search" name="q" type="search" maxlength="120" value="<?= h($sponsorSearch) ?>"><button>Find profiles</button></div></form>
<?php if (!$sponsorQueue): ?><article class="wf-block"><h2><?= $sponsorSearch!=='' || $sponsorFilter!=='all' ? 'No matching sponsor profiles' : 'No sponsor profiles submitted yet' ?></h2><p>Submitted organization profiles are reviewed here. To work with prospects who haven’t applied, open the <a href="?view=operations&amp;section=crm">CRM</a>.</p></article><?php endif; ?>
<?php if ($sponsorQueue): ?><div class="wf-table-wrap" role="region" aria-label="Sponsor profile list" tabindex="0"><table class="wf-user-table">
<thead><tr><th scope="col">Organization</th><th scope="col">Contact</th><th scope="col">Review status</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($sponsorQueue as $item): ?><tr><td><strong><?= h($item['organization']) ?></strong></td><td><?= h($item['name']) ?><br><small><?= h($item['email']) ?></small></td>
<td><?= h($sponsorFilters[$item['state']] ?? ucfirst($item['state'])) ?><?= $item['status']==='suspended'?' · Account suspended':'' ?></td>
<td><a class="wf-row-action" href="<?= h('?'.http_build_query(['view'=>'operations','section'=>'sponsors','tab'=>$sponsorFilter,'q'=>$sponsorSearch,'person'=>$item['user_id']]).'#sponsor-details') ?>">Open profile</a></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php $sponsor=array_column($sponsorQueue,null,'user_id')[inputText($_GET,'person')] ?? null;
if ($sponsor): ?><article class="wf-block wf-list-detail" id="sponsor-details"><h2><?= h($sponsor['organization']) ?></h2><p><?= h($sponsor['name']) ?> · <?= h($sponsor['email']) ?></p>
<a href="?view=operations&amp;section=users&amp;tab=members&amp;person=<?= h($sponsor['user_id']) ?>#account-details">Edit account and view registration interests</a>
<p><?= h($sponsor['description']) ?></p><?php if ($sponsor['website']): ?><p><a href="<?= h($sponsor['website']) ?>" rel="nofollow noopener noreferrer" target="_blank">Organization website</a></p><?php endif; ?>
<?php if ($sponsor['state']==='pending' && $sponsor['status']!=='suspended'): startForm('sponsor-profile-review',['member'=>$sponsor['user_id'],'approve'=>'1']); button('Approve profile'); startForm('sponsor-profile-review',['member'=>$sponsor['user_id']]); button('Decline profile'); endif;
if ($sponsor['state']==='approved' && $sponsor['status']!=='suspended') courtesyTermForm($sponsor['user_id'],'sponsor'); ?></article><?php endif; ?>
<?php endif; ?>
<?php if ($section === 'partners' && $admin): ?>
<p>Manage the benefits shown in the private member guide. Each new listing connects to a Vendor / Sponsor account. <a href="?view=operations&amp;section=users&amp;tab=members&amp;program=sponsor#invite-member">Invite or find a partner in Users</a>.</p>
<nav class="wf-partner-nav" aria-label="Partner management"><a aria-current="page" href="?view=operations&amp;section=partners">Partners</a><a href="?view=operations&amp;section=partner-categories">Categories</a><a href="?view=operations&amp;section=partner-codes">Benefit codes</a></nav>
<?php $partnerCategories=$club->partners()->adminDirectory($u); $editPartner=null; foreach ($partnerCategories as $category) foreach ($category['partners'] as $candidate) if ($candidate['id']===inputText($_GET,'edit')) $editPartner=$candidate; ?>
<?php $partnerAccount = $editPartner['account_id'] ?? (inputText($_POST,'account') ?: inputText($_GET,'account')); $partnerAccounts=$club->partners()->selectableAccounts($u,$editPartner['id'] ?? ''); ?>
<?php if ($editPartner || $partnerAccounts): ?>
<details id="partner-editor" class="wf-partner-editor"<?= $editPartner || $partnerAccount ? ' open' : '' ?>><summary><?= $editPartner ? 'Edit '.h($editPartner['name']) : 'Add a member benefit listing' ?></summary><?php partnerForm($editPartner,$partnerAccounts,$partnerAccount); ?></details>
<?php endif; ?>
<?php if ($editPartner): ?><p><a href="?view=operations&amp;section=partners#partner-editor">Add a different benefit listing</a></p><?php endif; ?>
<div class="wf-table-wrap" role="region" aria-label="Preferred partner list" tabindex="0"><table class="wf-partner-table"><thead><tr><th scope="col">Partner</th><th scope="col">Category</th><th scope="col">Offer</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
<?php $partnerCount=0; foreach ($partnerCategories as $category) foreach ($category['partners'] as $partner): $partnerCount++; ?><tr><td><strong><?= h($partner['name']) ?></strong><br><?php if ($partner['account_email']): ?><small><a href="?view=operations&amp;section=users&amp;tab=members&amp;q=<?= rawurlencode($partner['account_email']) ?>">View linked user</a></small><?php else: ?><small>No linked account</small><?php endif; ?></td><td><?= h($category['title']) ?></td><td><?= h($partner['benefit'] ?: 'No offer yet') ?></td><td><?= h($partner['status']==='published' && !$partner['account_available'] ? 'Unavailable · Account needs attention' : ucfirst($partner['status'])) ?></td><td><a href="?view=operations&amp;section=partners&amp;edit=<?= h($partner['id']) ?>#partner-editor">Edit benefit listing</a></td></tr><?php endforeach; if (!$partnerCount): ?><tr><td colspan="5">No benefit listings yet.</td></tr><?php endif; ?></tbody></table></div>
<?php endif; ?>
<?php if ($section === 'partner-categories' && $admin): $partnerCategories=$club->partners()->adminDirectory($u); $selectedSlug=inputText($_GET,'category') ?: $partnerCategories[0]['slug']; $selectedCategory=null; foreach ($partnerCategories as $category) if ($category['slug']===$selectedSlug) $selectedCategory=$category; ?>
<p>Choose one category to edit. Categories organize the private member guide; partners are added on the Partners page.</p>
<nav class="wf-partner-nav" aria-label="Partner management"><a href="?view=operations&amp;section=partners">Partners</a><a aria-current="page" href="?view=operations&amp;section=partner-categories">Categories</a><a href="?view=operations&amp;section=partner-codes">Benefit codes</a></nav>
<div class="wf-table-wrap" role="region" aria-label="Partner categories" tabindex="0"><table class="wf-partner-table"><thead><tr><th scope="col">Category</th><th scope="col">Description</th><th scope="col">Partners</th><th scope="col">Action</th></tr></thead><tbody>
<?php foreach ($partnerCategories as $category): ?><tr><td><strong><?= h($category['title']) ?></strong></td><td><?= h($category['description']) ?></td><td><?= count($category['partners']) ?></td><td><a href="?view=operations&amp;section=partner-categories&amp;category=<?= h($category['slug']) ?>#category-editor">Edit</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php if ($selectedCategory): ?><section class="wf-block wf-partner-editor" id="category-editor"><h2>Edit <?= h($selectedCategory['title']) ?></h2>
<?php startForm('partner-category-save',['category'=>$selectedCategory['slug'],'sort_order'=>$selectedCategory['sort_order']]); ?>
<label>Category description <textarea name="description" maxlength="400" required><?= h($selectedCategory['description']) ?></textarea></label>
<label>Approved category image URL <input name="image_url" maxlength="500" value="<?= h($selectedCategory['image_url']) ?>"></label>
<?php button('Save category'); ?></section><?php endif; endif; ?>
<?php if ($section === 'partner-codes'): $codeSearch=inputText($_GET,'code'); $codes=$club->partners()->codes($u,$codeSearch); ?>
<p>Search a member's code and mark it used only after the partner honors the offer. Codes belong to active members and published partners.</p>
<?php if ($admin): ?><nav class="wf-partner-nav" aria-label="Partner management"><a href="?view=operations&amp;section=partners">Partners</a><a href="?view=operations&amp;section=partner-categories">Categories</a><a aria-current="page" href="?view=operations&amp;section=partner-codes">Benefit codes</a></nav><?php endif; ?>
<form method="get" class="wf-code-search"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="partner-codes"><label>Benefit code <input name="code" maxlength="13" value="<?= h($codeSearch) ?>" placeholder="WM-XXXXXXXXXX"></label><button>Find code</button></form>
<div class="wf-table-wrap" role="region" aria-label="Issued benefit codes" tabindex="0"><table class="wf-partner-table"><thead><tr><th scope="col">Code</th><th scope="col">Partner and offer</th><th scope="col">Member</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
<?php foreach ($codes as $code): $valid=$code['redeemed_at']===null && (bool)$code['member_active'] && $code['partner_status']==='published' && trim($code['benefit'])!==''; ?><tr><td><code><?= h($code['code']) ?></code></td><td><strong><?= h($code['partner']) ?></strong><br><?= h($code['benefit']) ?></td><td><?= h($code['member']) ?><br><?= h($code['member_email']) ?></td><td><?= $code['redeemed_at']!==null?'Used':($valid?'Valid':'Inactive') ?></td><td><?php if ($valid): startForm('partner-code-redeem',['code'=>$code['code']]); button('Mark used'); endif; ?></td></tr><?php endforeach; if (!$codes): ?><tr><td colspan="5">No benefit codes found.</td></tr><?php endif; ?></tbody></table></div><?php endif; ?>
<?php if (in_array($section,['crm','crm-settings','crm-lead','crm-history'],true)) require dirname(__DIR__) . '/src/crm-panel.php'; ?>
<?php if ($section === 'moderation' && $admin && Community::enabled()): ?>
<h2>Photo review</h2>
<?php $queue=$club->community()->pending($u); if (!$queue): ?><p>No photos awaiting moderation.</p><?php endif; ?>
<div class="activity-grid album"><?php foreach ($queue as $item): ?><article>
<img loading="lazy" src="?view=photo&amp;photo_id=<?= h($item['id']) ?>" alt="Photo awaiting moderation">
<h3><?= h($item['event_title']) ?></h3><p><?= h($item['uploader']) ?> · <?= h($item['state']) ?></p>
<?php foreach ($item['reasons'] as $reason): ?><p><?= h($reason) ?></p><?php endforeach; ?>
<?php if ($item['state']==='pending'): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'approve']); button('Approve photo'); endif;
if ($item['state']!=='hidden'): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'hide']); button('Hide photo'); endif;
if ($item['photo_reports'] || $item['member_reports']): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'resolve']); button('Resolve reports'); endif; ?>
</article><?php endforeach; ?></div><?php endif; ?>
<?php if ($section === 'roster') require dirname(__DIR__) . '/src/roster-panel.php'; ?>
<?php if ($section === 'users' && $admin): ?>
<?php $userTab=in_array(inputText($_GET,'tab'),['team','members','suspended'],true) ? inputText($_GET,'tab') : 'members'; $userSearch=inputText($_GET,'q'); $userProgram=inputText($_GET,'program'); ?>
<?php if (inputText($_GET,'person')!==''):
    try { $editAccount=$club->managedAccount($u,inputText($_GET,'person')); }
    catch (ClubError) { $editAccount=null; }
    if ($editAccount) require dirname(__DIR__) . '/src/managed-account-panel.php';
    else echo '<p role="status">Account not found.</p>';
endif; ?>
<div class="wf-users-heading"><div><p>Manage club accounts, applications and memberships from one place.</p></div>
<?php if ($userTab==='team'): ?><a class="button" href="#invite-team"><?= panelIcon('users') ?> Add New User</a><?php elseif ($userTab==='members'): ?><a class="button" href="#invite-member"><?= panelIcon('users') ?> Add Member or Partner</a><?php endif; ?></div>
<nav class="wf-user-tabs" aria-label="User lists"><a href="?view=operations&amp;section=users&amp;tab=team"<?= $userTab==='team'?' aria-current="page"':'' ?>><?= panelIcon('users') ?> Team Members</a><a href="?view=operations&amp;section=users&amp;tab=members"<?= $userTab==='members'?' aria-current="page"':'' ?>><?= panelIcon('ticket') ?> Members &amp; Partners</a><a href="?view=operations&amp;section=users&amp;tab=suspended"<?= $userTab==='suspended'?' aria-current="page"':'' ?>>Suspended</a></nav>
<?php if ($userTab==='team'): ?>
<p><a href="?view=operations&amp;section=users&amp;tab=members#invite-member">Invite a Member or Partner (Level 5)</a></p>
<details class="wf-invite-panel" id="invite-team"><summary>Invite a team member</summary><p>Level 1 or Level 4. An invitation email lets the person choose a password; no password is shown here.</p>
<?php startForm('operator-invite'); ?><div class="wf-invite-fields"><label>Name <input name="name" required maxlength="120" autocomplete="name"></label><label>Email <input name="email" type="email" required maxlength="190" autocomplete="off"></label><label>Access level <select name="role" required><option value="staff">Level 4 · Event staff</option><option value="admin">Level 1 · Administrator</option></select></label></div><?php button('Send invitation'); ?></details>
<?php elseif ($userTab==='members'): require dirname(__DIR__) . '/src/member-invitation-form.php'; ?>
<?php else: ?><p class="wf-users-note">Suspended accounts cannot sign in. Staff assignments are removed when a team member is suspended; restoring an account does not recreate them.</p><?php endif; ?>
<form method="get" class="wf-user-search"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="users"><input type="hidden" name="tab" value="<?= h($userTab) ?>"><label for="wf-user-search">Search by name or email</label><div><input id="wf-user-search" name="q" type="search" maxlength="120" placeholder="Name or email" value="<?= h($userSearch) ?>">
<?php if ($userTab==='members'): ?><select name="program" aria-label="Profile type"><option value="">Members and partners</option><?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?><option value="<?= h($key) ?>"<?= $key===$userProgram?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select><?php endif; ?>
<button>Filter <?= h(match($userTab) {'team'=>'Team Members','members'=>'Members',default=>'Suspended'}) ?></button></div></form>
<div class="wf-table-wrap" role="region" id="users-table" aria-label="<?= h(match($userTab) {'team'=>'Team members','members'=>'Club members',default=>'Suspended users'}) ?>" tabindex="0"><table class="wf-user-table<?= $userTab==='members'?' wf-list-wide':'' ?>"><thead><tr><th scope="col">Name</th><th scope="col"><?= $userTab==='members'?'Contact':'Email' ?></th><th scope="col"><?= $userTab==='members'?'Profile / County':'Role' ?></th><th scope="col"><?= $userTab==='members'?'Membership':'Status' ?></th><?php if ($userTab==='members'): ?><th scope="col">Payment</th><?php endif; ?><th scope="col">Actions</th></tr></thead><tbody>
<?php if ($userTab==='team'): $operators=$club->operators($u,$userSearch,false); foreach ($operators as $operator): ?><tr><td data-label="Name"><strong><?= h($operator['name']) ?></strong></td><td data-label="Email"><?= h($operator['email']) ?></td><td data-label="Role"><?= $operator['role']==='admin'?'Level 1 · Administrator':'Level 4 · Event staff' ?></td><td data-label="Status"><span class="wf-user-badge <?= $operator['status']==='active'?'is-active':'is-pending' ?>"><?= h($operator['status']==='pending'?'Invitation pending':ucfirst($operator['status'])) ?></span></td><td data-label="Actions"><div class="wf-user-actions"><?php managedUserEdit($operator,$userTab); if ($operator['status']==='pending' && !$operator['verified_at']): startForm('operator-invite',['email'=>$operator['email'],'name'=>$operator['name'],'role'=>$operator['role']]); button('Resend invitation'); endif; if ($operator['id']!==$u['id']): startForm('operator-status',['operator'=>$operator['id'],'status'=>'suspended','return_tab'=>$userTab]); button('Suspend'); endif; ?></div></td></tr><?php endforeach; if (!$operators): ?><tr><td colspan="5">No team members found.</td></tr><?php endif;
elseif ($userTab==='members'): require dirname(__DIR__) . '/src/managed-member-rows.php';
else: $suspendedUsers=$club->suspendedUsers($u,$userSearch); foreach ($suspendedUsers as $person): ?><tr><td data-label="Name"><strong><?= h($person['name']) ?></strong></td><td data-label="Email"><?= h($person['email']) ?></td><td data-label="Role"><?= h(match($person['role']) {'admin'=>'Level 1 · Administrator','staff'=>'Level 4 · Event staff',default=>'Level 5 · Member'}) ?></td><td data-label="Status"><span class="wf-user-badge is-suspended">Suspended</span></td><td data-label="Actions"><div class="wf-user-actions"><?php managedUserEdit($person,$userTab); if ($person['role']==='member'): startForm('member-restore',['member'=>$person['id'],'return_tab'=>$userTab]); button('Restore access'); else: startForm('operator-status',['operator'=>$person['id'],'status'=>'active','return_tab'=>$userTab]); button('Restore access'); endif; ?></div></td></tr><?php endforeach; if (!$suspendedUsers): ?><tr><td colspan="5">No suspended accounts found.</td></tr><?php endif; endif; ?>
</tbody></table></div>
<?php if ($userTab==='members'): $capacity=$club->capacities($u); ?><details class="wf-capacity-panel"><summary>Club capacity by county</summary><p>Active members without a county count toward the total.</p><div class="wf-capacity-grid"><?php foreach ($capacity['limits'] as $scope=>$limit): ?><div><strong><?= h($scope==='total'?'Entire club':$scope) ?></strong><span><?= h($capacity['active'][$scope]) ?> / <?= h($limit) ?></span><?php startForm('capacity-update',['scope'=>$scope]); ?><label>Capacity <input name="limit" type="number" min="1" max="10000" required value="<?= h($limit) ?>"></label><?php button('Save'); ?></div><?php endforeach; ?></div></details><?php endif; endif; ?>
<?php if ($section === 'events'): if ($admin): $members=$club->applicants($u); $eventStaff=$club->staffDirectory($u); $eventAssignments=$club->staffAssignments($u); ?>
<details class="wf-invite-panel"><summary>New free experience</summary><p>Create a Waterfront-hosted experience.</p>
<?php startForm('new-experience'); $draftExperience=[]; require dirname(__DIR__) . '/src/experience-form-fields.php'; button('Create draft'); ?></details>
<?php endif; ?>
<?php $showArchive=$admin && inputText($_GET,'archived')==='1'; $listedEvents=$showArchive ? $archivedEvents : $staffEvents; ?>
<?php if ($admin):
$hosts=[''=>'All hosts','waterfront'=>'Waterfront','sponsors'=>'All sponsors'];
foreach ($club->experienceHosts($u) as $host) $hosts[$host['user_id']]=$host['organization'];
$hostSuffix=isset($hosts[$eventHostFilter]) && $eventHostFilter!=='' ? '&amp;host='.h(rawurlencode($eventHostFilter)) : '';
?>
<form class="wf-toolbar" method="get">
<input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="events">
<?php if ($showArchive): ?><input type="hidden" name="archived" value="1"><?php endif; ?>
<label for="wf-experience-host">Hosted by</label><select name="host" id="wf-experience-host">
<?php foreach ($hosts as $key=>$label): ?><option value="<?= h($key) ?>"<?= $eventHostFilter===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
</select><button>Filter experiences</button></form>
<nav class="wf-actions" aria-label="Experience lists"><a class="button<?= $showArchive?' wf-secondary':'' ?>" href="?view=operations&amp;section=events<?= $hostSuffix ?>">Active (<?= count($staffEvents) ?>)</a><a class="button<?= $showArchive?'':' wf-secondary' ?>" href="?view=operations&amp;section=events&amp;archived=1<?= $hostSuffix ?>">Archived (<?= count($archivedEvents) ?>)</a></nav>
<?php endif; ?>
<h2><?= $showArchive ? 'Archived experiences' : ($admin ? 'Event list' : 'Your assignments') ?></h2>
<?php
$eventListParams=['view'=>'operations','section'=>'events'];
if ($showArchive) $eventListParams['archived']='1';
if ($eventHostFilter!=='') $eventListParams['host']=$eventHostFilter;
$experienceSelection=inputText($_GET,'details') ?: inputText($_GET,'edit');
$experienceStatus=static function(array $item):string {
    if ($item['status']==='draft') return match($item['host_review_state'] ?? '') {
        'submitted'=>'Awaiting Waterfront review','changes'=>'Changes requested',default=>'Draft',
    };
    return $item['status']==='published' && (int)$item['ends_at']<time()?'Completed':ucfirst($item['status']);
};
?>
<div id="experiences-table" class="wf-table-wrap" role="region" aria-label="Experiences" tabindex="0">
<table class="wf-user-table wf-list-wide"><thead><tr><th scope="col">Experience</th><th scope="col">When (ET)</th>
<th scope="col">Category</th><?php if ($admin): ?><th scope="col">Hosted by</th><?php endif; ?>
<th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($listedEvents as $item): $id=$item['id']; ?>
<tr><td><strong><?= h($item['title']) ?></strong><br><small><?= h($item['location']) ?></small></td><td><?= h(eastern($item['starts_at'])) ?></td>
<td><?= h(Club::CATEGORIES[$item['category']] ?? '') ?></td><?php if ($admin): ?><td><?= h($item['host_organization'] ?? 'Waterfront') ?></td><?php endif; ?>
<td><span class="wf-user-badge<?= $item['status']==='published'?' is-active':'' ?>"><?= h($experienceStatus($item)) ?></span></td>
<td><a class="wf-row-action" href="<?= h('?'.http_build_query($eventListParams+['details'=>$id]).'#experience-'.$id) ?>">Open details</a></td></tr>
<?php endforeach; if (!$listedEvents): ?><tr><td colspan="<?= $admin?6:5 ?>">No experiences to display.</td></tr><?php endif; ?>
</tbody></table></div>
<?php $e=array_column($listedEvents,null,'id')[$experienceSelection] ?? null;
if ($e): ?><article class="wf-experience-card wf-list-detail" id="experience-<?= h($e['id']) ?>"><div class="wf-experience-head"><div>
<a href="<?= h('?'.http_build_query($eventListParams).'#experiences-table') ?>">Back to experiences</a>
<p class="kicker"><?= h($experienceStatus($e)) ?> · <?= h(eastern($e['starts_at'])) ?></p><h3><?= h($e['title']) ?></h3></div></div>
<?php $sponsorHosted=isset($e['host_organization']); $submitted=($e['host_review_state'] ?? '')==='submitted'; ?>
<?php if ($admin): ?><p><strong>Hosted by:</strong> <?= h($e['host_organization'] ?? 'Waterfront') ?>
<?php if ($sponsorHosted && $e['status']==='draft'): ?> · <?= h(match($e['host_review_state']) {
    'submitted'=>'Awaiting Waterfront review', 'changes'=>'Changes requested', default=>'Not submitted',
}) ?><?php endif; ?></p>
<?php if ($sponsorHosted && $e['status']==='draft'): ?><p><?= h($e['location']) ?> · <?= (int)$e['capacity'] ?> places</p>
<p><?= nl2br(h($e['description'])) ?></p>
<?php if (!empty($e['host_review_note'])): ?><p><strong>Waterfront feedback:</strong> <?= h($e['host_review_note']) ?></p><?php endif; ?>
<?php endif; endif; ?>
<div class="wf-experience-actions"><a href="?view=operations&amp;section=roster&amp;event=<?= h($e['id']) ?>">Open roster <span aria-hidden="true">↗</span></a>
<?php if ($admin && $showArchive): startForm('restore-experience',['experience'=>$e['id']]); button('Restore to active list'); endif; ?>
<?php if ($admin && !$showArchive): startForm('duplicate-experience',['experience'=>$e['id']]); button($sponsorHosted?'Duplicate as Waterfront draft':'Duplicate as draft'); endif; ?>
<?php if ($admin && !$showArchive && ($e['status']!=='published' || (int)$e['ends_at']<=time())): startForm('archive-experience',['experience'=>$e['id']]); button('Archive experience'); endif; ?>
<?php if (!$showArchive): ?>
<?php if ($admin && $e['status']==='draft' && (!$sponsorHosted || $submitted)): $draftTickets=$club->ticketConfiguration($u,$e['id']);
if (!$draftTickets['types']) { startForm('publish-experience',['experience'=>$e['id']]); button('Publish free RSVP'); }
elseif (array_filter($draftTickets['inventory'],static fn($row)=>(int)$row['quantity']>0)) {
    startForm('publish-manual-experience',['experience'=>$e['id']]); button('Publish for manual admissions');
} endif; ?>
<?php if ($u['role']==='admin' && $e['status']==='published'): startForm('cancel-experience',['experience'=>$e['id']]); button('Cancel experience'); endif; ?>
<?php endif; ?></div>
<?php if (!$showArchive): ?>
<?php if ($admin && $e['status']==='draft' && $submitted): ?><details class="wf-invite-panel"><summary>Return for changes</summary>
<?php startForm('host-experience-return',['experience'=>$e['id']]); ?><label>Feedback for the sponsor<textarea name="reason" required minlength="5" maxlength="500" rows="3"></textarea></label>
<?php button('Return proposal'); ?></details><?php endif; ?>
<?php if ($admin && $e['status']==='draft'): ?><details class="wf-invite-panel"<?= inputText($_GET,'edit')===$e['id'] ? ' open' : '' ?>><summary>Edit draft</summary>
<?php startForm('update-experience',['experience'=>$e['id']]); $draftExperience=$e; require dirname(__DIR__) . '/src/experience-form-fields.php'; button('Save draft'); ?></details><?php endif; ?>
<?php if ($admin && $e['status']==='draft'): $ticketConfig=$club->ticketConfiguration($u,$e['id']); ?>
<details><summary>Ticket configuration (draft only)</summary><p>Define custom ticket types, sales stages and quantities. An event with assigned inventory can be published for complimentary admissions only.</p>
<h3>Ticket types</h3><?php foreach ($ticketConfig['types'] as $type): ?><p><?= h($type['name']) ?> · $<?= h(number_format($type['price_cents']/100,2)) ?> — <?= h($type['description']) ?></p><?php endforeach; ?>
<?php startForm('ticket-draft-configure',['experience'=>$e['id'],'kind'=>'type']); field('Ticket name','name'); field('Description','description'); field('Price in USD','price'); button('Add ticket type'); ?>
<h3>Sales stages</h3><?php foreach ($ticketConfig['stages'] as $stage): ?><p><?= h($stage['name']) ?> · <?= h($stage['discount_percent']) ?>% · <?= h(eastern($stage['starts_at'])) ?> – <?= h(eastern($stage['ends_at'])) ?></p><?php endforeach; ?>
<?php startForm('ticket-draft-configure',['experience'=>$e['id'],'kind'=>'stage']); field('Stage name','name'); field('Starts (Eastern)','starts','datetime-local'); field('Ends (Eastern)','ends','datetime-local'); field('Discount percent','discount','number','','0'); button('Add sales stage'); ?>
<?php if ($ticketConfig['types'] && $ticketConfig['stages']): ?><h3>Inventory by ticket and stage</h3><?php startForm('ticket-draft-configure',['experience'=>$e['id'],'kind'=>'inventory']); ?><label>Ticket<select name="ticket_type" required><?php foreach ($ticketConfig['types'] as $type): ?><option value="<?= h($type['id']) ?>"><?= h($type['name']) ?></option><?php endforeach; ?></select></label><label>Stage<select name="stage" required><?php foreach ($ticketConfig['stages'] as $stage): ?><option value="<?= h($stage['id']) ?>"><?= h($stage['name']) ?></option><?php endforeach; ?></select></label><?php field('Quantity','quantity','number'); button('Save inventory'); ?><?php endif; ?></details>
<?php endif; ?>
<?php if ($u['role']==='admin' && Community::enabled() && $e['status']==='published' && (int)$e['ends_at']<time()):
startForm('gallery-toggle',['experience'=>$e['id'],'enabled'=>empty($e['gallery_enabled'])?1:0]); button(empty($e['gallery_enabled'])?'Open private album':'Close private album'); endif; ?>
<?php if ($u['role']==='admin' && $e['status']==='published' && $e['method']==='free' && time() < (int)$e['deadline']): ?>
<details><summary>Issue complimentary invitation</summary><?php startForm('invite',['experience'=>$e['id']]); ?>
<label>Approved member<select name="member" required><option value="">Choose member</option>
<?php foreach ($members as $m): if ($m['access_status']==='active'): ?><option value="<?= h($m['id']) ?>"><?= h($m['name']) ?> · <?= h($m['email']) ?></option><?php endif; endforeach; ?>
</select></label><?php button('Invite'); ?></details><?php endif; ?>
<?php if ($u['role']==='admin' && $e['status']==='published' && in_array($e['method'],['free','manual'],true) && time() < (int)$e['starts_at']): ?>
<details><summary>Confirm a complimentary ticket</summary><p>Level 1 can reserve one available place for an approved member. This does not record a payment.</p>
<?php startForm('complimentary-ticket',['experience'=>$e['id']]); ?>
<label>Approved member<select name="member" required><option value="">Choose member</option>
<?php foreach ($members as $m): if ($m['access_status']==='active'): ?><option value="<?= h($m['id']) ?>"><?= h($m['name']) ?> · <?= h($m['email']) ?></option><?php endif; endforeach; ?>
</select></label>
<?php if ($e['method']==='manual'): $config=$club->ticketConfiguration($u,$e['id']); $names=array_column($config['types'],'name','id'); $stages=array_column($config['stages'],'name','id'); ?>
<label>Ticket type and stage<select name="allocation" required><option value="">Choose allocation</option>
<?php foreach ($config['inventory'] as $i): if ((int)$i['quantity']>0): ?>
<option value="<?= h($i['ticket_type_id'].':'.$i['stage_id']) ?>"><?= h($names[$i['ticket_type_id']].' · '.$stages[$i['stage_id']].' ('.(int)$i['quantity'].' allocated)') ?></option>
<?php endif; endforeach; ?></select></label><?php endif; ?>
<?php button('Confirm complimentary ticket'); ?></details><?php endif; ?>
<?php if ($admin && $e['status']!=='cancelled'): ?><details><summary>Event staff</summary>
<?php if (!$eventStaff): ?><p>No active staff accounts are available.</p><?php endif; foreach ($eventStaff as $person):
$assigned=(bool)array_filter($eventAssignments, static fn($row) => $row['experience_id']===$e['id'] && $row['user_id']===$person['id']); ?>
<p><?= h($person['name']) ?> · <?= h($person['email']) ?></p>
<?php startForm('staff-assignment',['experience'=>$e['id'],'staff'=>$person['id'],'assigned'=>$assigned?0:1]); button($assigned?'Remove assignment':'Assign to experience'); endforeach; ?>
</details><?php endif; ?>
<?php endif; ?></article><?php endif; endif; ?></section>
<?php else: http_response_code(404); ?><section class="narrow"><h1>Page not found</h1><a href="index.php">Back to the club</a></section>
<?php endif; ?>
<?php if ($u): closePanel(); else: ?></main>
<footer class="wf-public-footer"><a class="brand" href="https://waterfront.vnvevents.com/"><span>The Waterfront</span><small>Mom Club</small></a><p>A VNV Events experience in South Florida.</p><nav aria-label="Support"><a href="?view=privacy">Privacy</a><a href="?view=terms">Terms</a><a href="?view=guidelines">Community guidelines</a><a href="?view=delete">Account deletion</a><a href="mailto:contact@vnvevents.com">Contact</a></nav></footer>
<?php endif; ?>
</body></html>
