<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';
require dirname(__DIR__) . '/src/panel-layout.php';
require dirname(__DIR__) . '/src/profile-identity.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$fontPolicy = "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com";
$pagePolicy = "Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; frame-src https://www.google.com/maps; img-src 'self' https://waterfront.vnvevents.com https://res.cloudinary.com; media-src 'self' https://waterfront.vnvevents.com; $fontPolicy";
header($pagePolicy);

function h(string|int|null $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function wfMoneyInput(string $name, string $value='', int $maxCents=99999999, int $minCents=0, bool $required=true): string
{
    return '<input type="text" inputmode="decimal" autocomplete="off" data-wf-usd data-min-cents="'.$minCents
        .'" data-max-cents="'.$maxCents.'" placeholder="$0.00"'.($required?' required':'')
        .' name="'.h($name).'" value="'.h($value).'">';
}
function memberInitials(string $name): string
{
    preg_match_all('/(?:^|[\s-])(\p{L})/u',$name,$letters);
    return mb_strtoupper(implode('',array_slice($letters[1] ?? [],0,2))) ?: 'WM';
}
function profileDate(int $seconds): string
{
    return (new DateTimeImmutable('@'.$seconds))->setTimezone(new DateTimeZone('America/New_York'))->format('M j, Y');
}
function field(string $label, string $name, string $type = 'text', string $auto = '', string $value = '', string $id = ''): void
{
    if ($type === 'password') {
        $id = $id ?: 'club-password-' . $name;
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
function startForm(string $action, array $state = [], bool $upload = false, string $class = ''): void
{
    echo '<form method="post"' . ($upload?' enctype="multipart/form-data"':'') . ($class!==''?' class="'.h($class).'"':'') . '><input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'
        . '<input type="hidden" name="action" value="' . h($action) . '">';
    foreach ($state as $k => $v) echo '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
}
function button(string $label): void { echo '<button>' . h($label) . '</button></form>'; }
function annualCardPolicy(array $provider, string $fontPolicy): void
{
    $stripe=$provider['type']==='stripe';
    $sdk=$stripe?'https://js.stripe.com https://*.js.stripe.com':
        ($provider['environment']==='sandbox'?'https://sandbox.web.squarecdn.com':'https://web.squarecdn.com');
    $frames=$stripe?$sdk.' https://hooks.stripe.com':$sdk;
    $connections=$stripe?'https://api.stripe.com https://r.stripe.com https://m.stripe.network':
        $sdk.' '.($provider['environment']==='sandbox'?'https://pci-connect.squareupsandbox.com':'https://pci-connect.squareup.com');
    $assets=$stripe?$fontPolicy:"style-src 'self' https://fonts.googleapis.com $sdk; font-src 'self' https://fonts.gstatic.com https://square-fonts-production-f.squarecdn.com https://d1g145x70srn7h.cloudfront.net";
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; frame-src https://www.google.com/maps $frames; script-src 'self' $sdk; connect-src 'self' $connections; img-src 'self' https://waterfront.vnvevents.com https://res.cloudinary.com; media-src 'self' https://waterfront.vnvevents.com; $assets");
}
function membershipWorkspaceUrl(array $changes = []): string
{
    if (inputText($_GET,'view')==='member-profile' && !array_key_exists('person',$changes)) {
        return MemberProfiles::url(inputText($_GET,'member'));
    }
    $query = ['view'=>'operations','section'=>'membership'];
    foreach (['queue','q','page','person'] as $key) {
        $value = $changes[$key] ?? inputText($_GET,$key);
        if ($value!=='') $query[$key]=$value;
    }
    return '?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
}
function courtesyTermForm(string $target,string $program,bool $reviewSponsor=false,bool $verifyFirst=false): void
{
    echo '<details class="wf-invite-panel"><summary>Grant complimentary access</summary>';
    startForm('courtesy-term-grant',['member'=>$target,'program'=>$program]);
    if ($reviewSponsor) {
        echo '<label class="choice"><input type="checkbox" name="review_sponsor" value="1" required> Approve and publish this organization for club members.</label>';
        if ($verifyFirst) echo '<label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> I reviewed the first experience and its pricing. Publish it with the profile.</label>';
    }
    echo '<p class="wf-form-help">Access is free through the selected date. This closes any unpaid authorization. To extend an existing term, choose a date after it ends.</p>';
    field('Valid through (Eastern)', 'valid_through', 'date');
    echo '<label>Internal reason <textarea name="reason" required minlength="10" maxlength="500"></textarea></label>';
    button('Grant complimentary access');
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

function experienceUrl(array $override=[], string $anchor=''): string
{
    $params=['view'=>'operations','section'=>'events'];
    foreach (['mode','week','range','status','host','archived','page'] as $key) {
        $value=inputText($_GET,$key);
        if ($value!=='' && strlen($value)<=40) $params[$key]=$value;
    }
    $params=array_filter(array_replace($params,$override),static fn($value)=>$value!==null && $value!=='');
    return '?'.http_build_query($params,'','&',PHP_QUERY_RFC3986).$anchor;
}

function partnerForm(?array $partner, array $accounts, string $account, bool $lockedAccount=false): void
{
    $state=$partner ? ['partner'=>$partner['id']] : [];
    if ($lockedAccount) $state['account']=$account;
    startForm('partner-save',$state,true);
    if (!$lockedAccount) {
    echo '<label>Vendor / Sponsor account <select name="account" data-wf-partner-account'.($partner ? '' : ' required').'><option value="">Choose an account</option>';
    foreach ($accounts as $user) {
        echo '<option value="'.h($user['id']).'" data-name="'.h($user['organization'] ?: $user['name']).'" data-summary="'.h(Partners::suggestedSummary($user['description'] ?? '')).'" data-website="'.h($user['website'] ?? '').'"'
            .($account===$user['id'] ? ' selected' : '').'>'.h(($user['organization'] ?: $user['name']).' · '.$user['email']).'</option>';
    }
    echo '</select></label>';
    }
    $accountData=$lockedAccount ? ($accounts[0] ?? []) : [];
    echo '<label>Name <input name="name" required maxlength="140" value="'.h($partner['name'] ?? (!empty($accountData['organization'])?$accountData['organization']:($accountData['name'] ?? ''))).'"></label>';
    $summary = $partner['summary'] ?? Partners::suggestedSummary($accountData['description'] ?? '');
    echo '<label>Short description <textarea name="summary" required maxlength="'.Partners::SUMMARY_LIMIT.'">'.h($summary).'</textarea></label>';
    echo '<label>Category <select name="category">';
    foreach (Partners::CATEGORIES as $slug=>[$title]) echo '<option value="'.h($slug).'"'.(($partner['category_slug'] ?? '')===$slug?' selected':'').'>'.h($title).'</option>';
    echo '</select></label>';
    foreach (['area'=>'Area','benefit'=>'Member-only offer and redemption terms','website'=>'HTTPS website'] as $key=>$label)
        echo '<label>'.h($label).' <input name="'.h($key).'" maxlength="'.($key==='benefit'?'250':($key==='area'?'120':'500')).'" value="'.h($partner[$key] ?? $accountData[$key] ?? '').'"></label>';
    if (!empty($partner['logo_url'])) echo '<img class="wf-partner-logo" src="'.h($partner['logo_url']).'" width="160" height="96" alt="'.h($partner['name']).' logo">';
    echo '<label>Partner logo <input name="logo" type="file" accept="image/jpeg,image/png,image/webp"></label><p class="wf-form-help">JPEG, PNG or WebP, up to 2 MB. Upload a new file only when replacing the logo.</p>';
    echo '<label>Status <select name="status"><option value="draft"'.(($partner['status'] ?? 'draft')==='draft'?' selected':'').'>Draft</option><option value="published"'.(($partner['status'] ?? '')==='published'?' selected':'').'>Published</option></select></label>';
    button($partner ? 'Save partner' : 'Create partner draft');
}

function partnerWorkspaceTarget(?array $listing, string $person=''): string
{
    $target=['view'=>'operations','section'=>'sponsors'];
    if (!empty($listing['account_id']) || $person!=='') $target['person']=$listing['account_id'] ?? $person;
    elseif ($listing) { $target['directory']='unlinked'; $target['listing']=$listing['id']; }
    else return '?'.http_build_query($target);
    return '?'.http_build_query($target+['listing_editor'=>'1']).'#partner-editor';
}

function membershipOfferForm(Club $club, string $requestId, ?array $offer, bool $admin): void
{
    if ($offer && $offer['state'] !== 'draft') {
        echo '<p>Agreement: ' . h($offer['state']) . ' · ' . h(MembershipBilling::dollars((int)$offer['amount_cents'])) . ' USD</p>';
        if ($offer['paid_at']) echo '<p>Level 1 activated this ' . h($offer['program'] === 'sponsor' ? 'sponsor' : 'member') . ' term. It ends ' . h(eastern($offer['ends_at'])) . '.</p>';
        elseif ($offer['verified_at']) echo '<p>Provider payment verified. Membership is not active until Level 1 reviews and activates it.</p>';
        if ($offer['state'] === 'signed') echo '<p><a href="?view=membership-pdf&amp;id=' . h($offer['id']) . '">View signed PDF</a></p>';
        else echo '<p>Member sign-in link: <a href="' . h(storefrontUrl() . '/index.php?view=login') . '">Open member sign-in</a>. The agreement appears in their profile.</p>';
        if ($offer['state'] === 'signed' && !$offer['paid_at'] && !$offer['verified_at'] && $club->membershipCheckoutReady()) {
            if ($offer['checkout_url'] && str_starts_with($offer['checkout_url'],'https://checkout.stripe.com/')) {
                echo '<label>Private payment link <input readonly value="' . h($offer['checkout_url']) . '"></label>';
            } else {
                startForm('membership-payment-link',['offer'=>$offer['id']]);
                button('Create private payment link');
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
    echo '<label>Membership total (USD) '.wfMoneyInput('amount',$offer ? MembershipBilling::dollars((int)$offer['amount_cents']) : '',99999999,1).'</label>';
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
    $view = inputText($_GET, 'view') ?: 'home';
    $membershipPortal = $membershipPortal ?? false;
    // Only the initial native home request carries a bearer. The panel uses its normal cookie and CSRF thereafter.
    if (($_SERVER['HTTP_X_WATERFRONT_PANEL'] ?? '') === '1') {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_WATERFRONT_SESSION'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || $view !== 'home' || isset($_SERVER['HTTP_ORIGIN'])
            || !preg_match('/\ABearer ([a-f0-9]{64})\z/', $header, $match)) {
            http_response_code(401);
            exit('Please sign in again.');
        }
        PlayReview::select($match[1]);
        $club = new Club(connectClub(), sendClubLink(...), !PlayReview::enabled());
        if (!$club->user($match[1])) {
            http_response_code(401);
            exit('Please sign in again.');
        }
        session_regenerate_id(true);
        $_SESSION = ['csrf'=>bin2hex(random_bytes(32)), 'token'=>$match[1], 'mobile_panel'=>true];
    }
    $token = (string) ($_SESSION['token'] ?? '');
    PlayReview::select($token);
    $mobilePanel = !empty($_SESSION['mobile_panel']) || str_contains($_SERVER['HTTP_USER_AGENT'] ?? '', 'WaterfrontClub');
    $club ??= new Club(connectClub(), sendClubLink(...), !PlayReview::enabled());
    $u = $club->user($token);
    $portalMember = inputText($_GET,'member');
    $operatorPayments = $membershipPortal && $view==='billing' && $u && $u['role']==='admin'
        && $u['status']==='active' && preg_match('/\A[a-f0-9]{32}\z/D',$portalMember);
    if (!$u && !empty($_SESSION['mobile_panel'])) {
        $_SESSION = ['csrf'=>bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        header('Location: index.php?view=login',true,303);
        exit;
    }
    if ($view==='address-suggestions') {
        require dirname(__DIR__).'/src/address-suggestions.php';
        exit;
    }
    if (in_array($view,['chat-feed','chat-inbox'],true)) {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $viewer = clubAccess($club,$token);
            if ($view==='chat-inbox') {
                if ($_SERVER['REQUEST_METHOD']!=='GET') throw new ClubError('Method not allowed.',405);
                session_write_close();
                echo json_encode(['conversations'=>$club->memberChat()->inbox($viewer)],JSON_THROW_ON_ERROR);
                exit;
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf'],inputText($_POST,'csrf'))) {
                $other=inputText($_GET,'member');
                if (inputText($_POST,'action')==='chat-send') {
                    $club->memberChat()->send($viewer,$other,inputText($_POST,'message'),inputText($_POST,'photo_id'),inputText($_POST,'experience'));
                    echo json_encode($club->memberChat()->thread($viewer,$other),JSON_THROW_ON_ERROR);
                } else {
                    $club->rate('chat-read',$viewer['id'],120,300);
                    $club->memberChat()->markRead($viewer,$other,inputText($_POST,'latest'));
                    echo '{}';
                }
            } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
                session_write_close();
                echo json_encode($club->memberChat()->thread($viewer,inputText($_GET,'member')),JSON_THROW_ON_ERROR);
            } else throw new ClubError('Refresh the page and try again.',403);
        } catch (ClubError $e) {
            http_response_code($e->status);
            echo json_encode(['message'=>$e->getMessage()]);
        }
        exit;
    }
    if ($view === 'dashboard') $view = $u ? 'home' : 'login';
    if ($membershipPortal && ($mobilePanel || PlayReview::enabled() || ($u && !$operatorPayments
        && ($u['role']!=='member' || $portalMember!=='' || empty($u['verified_at']))))) {
        http_response_code(403);
        exit('This section is unavailable.');
    }
    if ($membershipPortal && !$u && $_SERVER['REQUEST_METHOD']==='GET') {
        $return = ['view'=>'login','next'=>'payments'];
        if ($portalMember!=='') $return['member']=$portalMember;
        if ($view==='payment-methods') $return['section']='cards';
        if ($view==='payment-history') $return['section']='history';
        if (inputText($_GET,'interval')==='month') $return['interval']='month';
        header('Location: index.php?'.http_build_query($return),true,303);
        exit;
    }
    $ticketRequest=in_array(inputText($_POST,'action'),['ticket-card-prepare','ticket-card-confirm'],true);
    if (($ticketRequest && $view!=='tickets') || (inputText($_POST,'action')==='club-event-message' && $view!=='club-chat')
        || (($view==='tickets' || $ticketRequest) && ($mobilePanel || PlayReview::enabled() || ($u && $u['role']!=='member')))
        || (inputText($_POST,'action')==='publish-paid-experience' && $mobilePanel)
        || ($view==='club-chat' && PlayReview::enabled())) {
        http_response_code(403);
        exit('This section is unavailable.');
    }
    $cardRequest=in_array(inputText($_POST,'action'),['annual-card-prepare','annual-card-confirm',
        'card-add','card-confirm','subscription-card-prepare','subscription-card-confirm'],true);
    $billingAction = $cardRequest || in_array(inputText($_POST,'action'),[
        'annual-membership-checkout','membership-renewal-request','membership-offer-sign',
        'subscription-start','subscription-manage','subscription-cancel','card-change','membership-renew-manual'],true);
    $cardRequest=$cardRequest || $ticketRequest;
    $cardAction=in_array(inputText($_POST,'action'),['card-add','card-confirm','card-change'],true);
    if (inputText($_POST,'action')==='membership-phone-payment' && ($mobilePanel || !$u || $u['role']!=='admin'
        || !($view==='member-profile' || ($view==='operations' && inputText($_GET,'section')==='membership')
            || ($operatorPayments && $portalMember===inputText($_POST,'member'))))) {
        http_response_code(403);
        exit('This section is unavailable.');
    }
    if ((in_array($view,['billing','payment-methods','payment-history'],true) && ($mobilePanel || PlayReview::enabled() || ($u && $u['role']!=='member' && !$operatorPayments)))
        || ($billingAction && ($mobilePanel || $view!==($cardAction?'payment-methods':'billing')
            || ($operatorPayments && (inputText($_POST,'action')!=='membership-renew-manual' || inputText($_POST,'member')!==$portalMember))))
        || ($operatorPayments && $_SERVER['REQUEST_METHOD']==='POST' && !in_array(inputText($_POST,'action'),
            ['membership-renew-manual','membership-phone-payment','annual-membership-activate','annual-membership-email','logout'],true))) {
        http_response_code(403);
        exit('This section is unavailable.');
    }
    $deletionLogin = $view==='login' && inputText($_GET,'next')==='delete';
    $paymentLogin = $view==='login' && inputText($_GET,'next')==='payments';
    $paymentReturn = MembershipBilling::paymentUrl($portalMember);
    if ($portalMember==='') {
        if (in_array(inputText($_GET,'section'),['cards','history'],true)) $paymentReturn.='?section='.inputText($_GET,'section');
        elseif (inputText($_GET,'interval')==='month') $paymentReturn.='?interval=month';
    }
    if ($u && in_array($view,['signup','signup-sent','login','activate-member'],true)) {
        setcookie(WebsiteRequests::SIGNUP_COOKIE, '', WebsiteRequests::signupCookieOptions($secure, true));
        header('Location: '.($paymentLogin?$paymentReturn:'index.php?view='.($deletionLogin?'delete':'dashboard')),true,303);
        exit;
    }
    $notice = $_SESSION['notice'] ?? '';
    unset($_SESSION['notice']);
    $error = '';
    $checkoutRetryAfter = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if ($cardRequest && !$u) throw new ClubError('Please sign in again to continue.',401);
            if ($cardRequest && !str_contains($_SERVER['HTTP_ACCEPT'] ?? '','application/json')) {
                http_response_code(409);
                exit('Refresh the page to continue with your card.');
            }
            if (!hash_equals($_SESSION['csrf'], inputText($_POST, 'csrf'))) throw new ClubError('Refresh the page and try again.', 403);
            $action = inputText($_POST, 'action');
            if ($operatorPayments && in_array($action,['annual-membership-activate','annual-membership-email','membership-phone-payment'],true)) {
                $target=$club->managedAccount($u,$portalMember);
                $current=$club->billing()->operatorOffer($u,$target,$club->billing()->gate($target['email'])['sandbox']);
                if (!$current || $current['id']!==inputText($_POST,'offer')) {
                    throw new ClubError('This membership changed. Review the current payment before continuing.',409);
                }
            }
            $result = clubAction($club, $action, $_POST, $token, $_FILES);
            if ($action==='experience-report-dismiss') {
                http_response_code(204);
                exit;
            }
            if (isset($result['billing_url'])) {
                header('Location: '.$result['billing_url'],true,303);
                exit;
            }
            if ($cardRequest) {
                header('Content-Type: application/json; charset=UTF-8');
                header('Cache-Control: private, no-store');
                echo json_encode($result,JSON_THROW_ON_ERROR);
                exit;
            }
            if ($action === 'login') {
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $_SESSION['token'] = $result['token'];
                $_SESSION['wf_application_invite'] = true;
            } elseif (in_array($action, ['logout', 'delete', 'reset','change-password','confirm-email'], true)) {
                $mobileExit = !empty($_SESSION['mobile_panel']);
                $_SESSION = ['csrf'=>bin2hex(random_bytes(32))];
                session_regenerate_id(true);
                if ($mobileExit) {
                    header('Location: index.php?view=login', true, 303);
                    exit;
                }
            }
            if (in_array($action,['signup','login','logout','delete','reset','change-password','confirm-email'],true)) {
                setcookie(WebsiteRequests::SIGNUP_COOKIE, '', WebsiteRequests::signupCookieOptions($secure, true));
            }
            if (!in_array($action,['chat-send','club-event-message'],true)) {
                $_SESSION['notice'] = $result['message'] ?? 'Welcome back.';
            }
            $next = match ($action) {
                'new-experience' => isset($result['experience']) ? experienceUrl(['details'=>$result['experience']],'#experience-'.$result['experience']) : experienceUrl(),
                'experience-report' => '?view=reports&experience='.rawurlencode(inputText($_POST,'experience')),
                'experience-case' => '?view=operations&section=reports&state='.rawurlencode(inputText($_POST,'to'))
                    .'#report-'.rawurlencode(inputText($_POST,'report')),
                'restore-experience' => experienceUrl(['archived'=>null,'details'=>inputText($_POST,'experience')],'#experience-'.rawurlencode(inputText($_POST,'experience'))),
                'ticket-draft-configure' => experienceUrl(['details'=>inputText($_POST,'experience'),'tab'=>'tickets'],'#experience-tickets'),
                'update-experience','update-published-host-experience','publish-experience','publish-manual-experience','publish-paid-experience','publish-organizer-experience','cancel-experience',
                'gallery-toggle','staff-assignment','host-experience-return'
                    => experienceUrl(['details'=>inputText($_POST,'experience')],'#experience-'.rawurlencode(inputText($_POST,'experience'))),
                'invite','complimentary-ticket' => experienceUrl(['details'=>inputText($_POST,'experience'),'tab'=>'guests'],'#roster-results'),
                'host-experience-save' => '?view=hosted-experiences&saved=' . rawurlencode($result['experience']) . '#hosted-table',
                'host-experience-submit' => '?view=hosted-experiences&details=' . rawurlencode($result['experience']) . '#host-' . rawurlencode($result['experience']),
                'host-contact-save','host-contact-remove' => '?view=guest-crm',
                'invite-previous-guests' => '?view=hosted-experiences&event='.rawurlencode(inputText($_POST,'experience')).'#roster-results',
                'duplicate-experience' => experienceUrl(['edit'=>(string)($result['experience'] ?? ''),'archived'=>null],'#experience-'.rawurlencode((string)($result['experience'] ?? ''))),
                'archive-experience' => experienceUrl(['archived'=>'1','mode'=>'list','range'=>'all','page'=>null,'status'=>null]),
                'member-status','member-county','capacity-update' => '?view=operations&section=users&tab=members',
                'member-restore','operator-status','user-rename' => '?view=operations&section=users&tab=' . (in_array(inputText($_POST,'return_tab'),['team','members','suspended'],true) ? inputText($_POST,'return_tab') : 'team'),
                'user-contact-save' => '?view=operations&section=users&tab='
                    . (in_array(inputText($_POST,'return_tab'),['team','members','suspended'],true)?inputText($_POST,'return_tab'):'members')
                    . '&person='.rawurlencode(inputText($_POST,'user')).'#account-details',
                'operator-invite' => '?view=operations&section=users&tab=team',
                'member-invite','member-invite-resend' => '?view=operations&section=users&tab=members',
                'membership-review' => inputText($_POST,'decision')==='declined' ? membershipWorkspaceUrl(['person'=>'']) : membershipWorkspaceUrl().'#membership-dossier',
                'membership-phone-payment' => membershipWorkspaceUrl().'#membership-dossier',
                'membership-offer-save','membership-offer-issue','membership-test-link','membership-payment-link','membership-payment-verify','membership-manual-grant','annual-membership-approve','annual-membership-email' => membershipWorkspaceUrl().'#membership-dossier',
                'annual-membership-activate' => inputText($_GET,'section')==='users' ? '?view=operations&section=users&tab=members' : membershipWorkspaceUrl(['person'=>'']),
                'membership-billing-save','membership-billing-toggle' => '?view=operations&section=annual-billing',
                'service-county-save' => '?view=operations&section=service-area',
                'membership-path-save','application-profile-save' => '?view=profile&application=continue#membership-billing',
                'application-preferences-save' => '?view=profile&application=continue#membership-billing',
                'application-sponsor-save' => '?view=profile&application=continue&step=3#membership-billing',
                'application-sponsor-preferences' => '?view=profile&application=continue#membership-billing',
                'application-sponsor-submit' => '?view=profile#membership-billing',
                'sponsor-service-save','sponsor-service-remove' => '?view='.($view==='organization'?'organization':'profile').'#sponsor-services',
                'application-organization-save' => '?view=profile#membership-billing',
                'annual-membership-request' => '?view=profile#membership-billing',
                'website-interest-transition' => '?view=home&requests=' . rawurlencode((string)($result['request_tab'] ?? 'new')) . '#website-requests',
                'payment-settings-save','payment-provider-key-init','payment-provider-save','payment-provider-verify','payment-provider-activate','payment-provider-deactivate' => '?view=operations&section=payment-settings',
                'smtp-settings-save' => '?view=operations&section=smtp-settings',
                'smtp-key-init' => '?view=operations&section=smtp-settings',
                'membership-renewal-request','membership-offer-sign','subscription-cancel' => '?view=billing',
                'card-change' => '?view=payment-methods',
                'sponsor-profile-save' => $view==='organization' ? '?view=organization' : '?view=profile#sponsor-organization',
                'sponsor-profile-review' => membershipWorkspaceUrl().'#membership-dossier',
                'sponsor-publication' => membershipWorkspaceUrl().'#membership-dossier',
                'sponsor-follow' => MemberProfiles::url(inputText($_POST,'sponsor')),
                'courtesy-term-grant' => MemberProfiles::url(inputText($_POST,'member')).'#membership-dossier',
                'partner-category-save' => '?view=operations&section=partner-categories',
                'partner-save' => partnerWorkspaceTarget($club->partners()->adminListing($u,(string)$result['partner'])),
                'partner-code-issue' => '?view=my-benefits',
                'partner-code-redeem' => '?view=operations&section=partner-codes',
                'crm-option-save' => '?view=operations&section=crm-settings&type=' . rawurlencode(inputText($_POST,'type')),
                'crm-lead-save' => '?view=operations&section=crm-lead&lead=' . rawurlencode((string)($result['lead'] ?? '')),
                'crm-lead-archive' => '?view=operations&section=crm&group=' . rawurlencode(inputText($_POST,'group')) . '&archived=' . (inputText($_POST,'archived')==='1'?'0':'1'),
                'check-in','confirm-organizer-guest','verify-organizer-payment' => $u['role']==='member'
                    ? '?view=hosted-experiences&event='.rawurlencode(inputText($_POST,'experience')).'#roster-results'
                    : experienceUrl(['details'=>inputText($_POST,'experience'),'tab'=>'guests'],'#roster-results'),
                'signup' => '?view=signup-sent',
                'verify','reset','change-password','confirm-email','activate-admin','activate-staff','activate-member' => '?view=login',
                'change-email' => '?view=settings#sign-in-email',
                'delete' => '?view=login',
                'login' => $deletionLogin?'?view=delete':'?view=dashboard',
                'profile' => '?view=profile',
                'reserve','cancel-rsvp','request-organizer-confirmation','report-external-payment' => '?view=mine',
                'external-ticket' => match($view) {
                    'week' => '?view=week&offset='.(int)inputText($_GET,'offset').'#week-'.rawurlencode(inputText($_POST,'experience')),
                    'mine' => '?view=mine',
                    default => '?view=experiences&details='.rawurlencode(inputText($_POST,'experience')).'#discover-details',
                },
                'experience-calendar' => '?view=experiences&details='.rawurlencode(inputText($_POST,'experience')).'#experience-actions',
                'experience-interest' => $view==='week' ? '?view=week&offset='.(int)inputText($_GET,'offset')
                    : '?view=experiences&details='.rawurlencode(inputText($_POST,'experience')).'#discover-details',
                'mark' => $view==='week' ? '?view=week&offset='.(int)inputText($_GET,'offset').'#ideas' : '?view=home',
                'read-notices' => '?view=notices',
                'member-profile' => isChecked($_POST,'community_profile') ? '?view=profile#private-profile'
                    : (($u['status'] ?? '')==='pending' ? '?view=profile#membership-billing' : '?view=profile'),
                'profile-image-save','profile-image-remove','profile-avatar-sharing' => '?view=profile#profile-photos',
                'profile-link' => match($view) {
                    'directory'=>'?view=directory',
                    'connections'=>'?view=connections',
                    default=>MemberProfiles::url($u['id']),
                },
                'community-location' => $view==='home'?'?view=home#community':'?view=community',
                'club-event-message' => '?view=club-chat&experience='.rawurlencode(inputText($_POST,'experience'))
                    .($u['role']==='admin'?'&member='.rawurlencode(inputText($_POST,'member')):''),
                'host-question' => '?view=messages&member='.rawurlencode($result['host']),
                'chat-send','chat-read' => '?view=messages&member='.rawurlencode(inputText($_POST,'member')),
                'connection-request','connection-response' => match($view) {
                    'connections'=>isChecked($_POST,'accept')?'?view=connections':'?view=connections&tab='.
                        ($action==='connection-request'?'outgoing':'incoming'),
                    'messages','guest-crm'=>isChecked($_POST,'accept')?'?view=messages&member='.rawurlencode(inputText($_POST,'member')):'?view='.$view,
                    'member-profile'=>MemberProfiles::url(inputText($_POST,'member')),
                    'experiences'=>'?view=experiences&details='.rawurlencode(inputText($_POST,'experience')).'#experience-actions',
                    default=>'?view=profile#private-connections',
                },
                'connection-remove' => match($view) {
                    'member-profile'=>MemberProfiles::url(inputText($_POST,'member')),
                    'connections'=>'?view=connections&tab=outgoing',
                    default=>'?view=profile',
                },
                'connection-visibility' => $view==='experiences'?'?view=experiences&details='.rawurlencode(inputText($_POST,'experience')).'#experience-actions':'?view=profile#private-connections',
                'unblock-member','connection-block' => '?view=profile',
                'photo-moderate' => '?view=operations&section=moderation',
                'photo-upload','photo-remove','photo-report','member-report','photo-block','photo-tag','tag-response'
                    => isChecked($_POST,'timeline') ? '?view=memories&tab=timeline' : '?view=memories&experience=' . rawurlencode(inputText($_POST,'experience')),
                default => '',
            };
            $destination='index.php'.$next;
            if ($action==='login' && $paymentLogin) $destination=$paymentReturn;
            if ($membershipPortal && $action!=='logout') $destination=$paymentReturn;
            header('Location: '.$destination, true, 303);
            exit;
        } catch (ClubError $e) {
            http_response_code($e->status);
            if ($cardRequest) {
                header('Content-Type: application/json; charset=UTF-8');
                if ($e->retryAfter!==null) header('Retry-After: '.$e->retryAfter);
                echo json_encode(['message'=>$e->getMessage(),'retry_after'=>$e->retryAfter],JSON_THROW_ON_ERROR);
                exit;
            }
            $error = $e->getMessage();
            if ($e->retryAfter !== null) {
                header('Retry-After: ' . $e->retryAfter);
                if (inputText($_POST,'action')==='annual-membership-checkout') {
                    $checkoutRetryAfter = $e->retryAfter;
                    $error = 'Please wait a moment before trying again.';
                }
            }
        }
    }
    $home = clubHome($club, $u, !PlayReview::enabled());
    if ($view==='connections' && $u && (!$home['connections'] || !MemberProfiles::enabled())) {
        http_response_code(403);
        $view='module-unavailable';
    }
    $home['ticket_access']=!$mobilePanel && !PlayReview::enabled() && ($u['role'] ?? '')==='member' && !empty($u['verified_at'])
        && (in_array($u['status'],['active','expired'],true) || $home['discovery_preview']);
    $home['club_chat']=!PlayReview::enabled() && $u && (($u['role']==='admin' && $u['status']==='active')
        || ($u['role']==='member' && ($u['status']==='active' || $home['discovery_preview'])));
    if ($u && (($view==='tickets' && !$home['ticket_access']) || ($view==='club-chat' && !$home['club_chat']))) {
        http_response_code(403);
        $view='module-unavailable';
    }
    if ($home['ticket_access'] && in_array($view,['home','mine','week','tickets','experiences','payment-history'],true)) {
        $home['tickets']=$club->ticketSales()->receipts($u);
        $existing=array_column($home['reservations'],null,'experience_id');
        foreach ($home['tickets'] as $ticket) {
            if (!isset($existing[$ticket['experience_id']])) {
                $home['reservations'][]=['status'=>'confirmed','complimentary'=>0]+$ticket;
            }
        }
        if ($view==='tickets' && inputText($_GET,'experience')!=='') {
            $profileCardProvider=$club->paymentProviders()->ticketConfig();
            if ($profileCardProvider) annualCardPolicy($profileCardProvider,$fontPolicy);
        }
    }
    if ($view==='club-chat' && $home['club_chat']) {
        $chatEventId=inputText($_GET,'experience');
        $eventThread=$chatEventId!==''?$club->eventConversation($u,$chatEventId,inputText($_GET,'member')):null;
        if (inputText($_GET,'feed')==='1' && $eventThread) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: private, no-store');
            echo json_encode($eventThread['messages'],JSON_THROW_ON_ERROR);
            exit;
        }
        $eventInbox=$club->eventConversations($u);
    }
    if (in_array($view,['guest-crm','guest-csv'],true) && !$home['host_crm']) {
        http_response_code(403);
        $view='module-unavailable';
    }
    if ($view==='guest-csv') {
        $csv=$club->hostCrm()->csv($u,inputText($_GET,'q'),inputText($_GET,'category'),inputText($_GET,'source'));
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="waterfront-guests.csv"');
        header('Cache-Control: private, no-store');
        echo $csv;
        exit;
    }
    if (($u['role'] ?? '')==='member' && $u['status']==='active' && in_array($view,['week','experiences'],true)) {
        $interests = $club->interests($u);
    }
    $onboarding = null;
    $showApplicationInvite = $view === 'home' && !empty($_SESSION['wf_application_invite']);
    if ($view === 'home') unset($_SESSION['wf_application_invite']);
    if (($u['role'] ?? '') === 'member' && !empty($u['verified_at']) && $club->billing()->configuration()) {
        require dirname(__DIR__) . '/src/onboarding-state.php';
        $home['billing_access']=!$mobilePanel && !PlayReview::enabled()
            && ($annualDirect || in_array($u['status'],['active','expired'],true));
        if (in_array($view,['payment-methods','payment-history'],true) && !$home['billing_access']) {
            http_response_code(403);
            exit('An approved membership is required.');
        }
        if ($home['billing_access'] && in_array($view,['billing','payment-methods'],true)) {
            $activeProvider=$club->paymentProviders()->activeCredentials();
            $savedCards=[];
            if (($activeProvider['provider_type'] ?? '')==='stripe') {
                $methods=$club->paymentMethods();
                if ($view==='payment-methods') {
                    try {
                        if (inputText($_GET,'saved')!=='') $methods->sync(inputText($_GET,'saved'),$activeProvider,owner:$u['id']);
                        $methods->resumePending($u,$activeProvider);
                    } catch (ClubError $e) { $error=$e->getMessage(); }
                }
                $savedCards=$methods->list($u['id'],$activeProvider['id']);
            }
        }
        if ($home['billing_access'] && in_array($view,['home','billing'],true)) {
            $subscriptions=$club->subscriptions();
            $subscription=$subscriptions->running($u['id']);
            if ($subscription && $view==='billing' && ($subscription['state']==='checkout'
                || $subscription['setup_checkout_id'] || $subscription['state']==='processing')) {
                try {
                    $provider=$club->paymentProviders()->activeCredentials();
                    if ($provider) $subscriptions->sync($subscription['id'],$provider);
                    $subscription=$subscriptions->running($u['id']);
                    $annualStatements=$annualBilling->statements($u);
                    $home['access_term']=$club->memberAccess()->term($u['id']);
                } catch (ClubError $e) { $error=$e->getMessage(); }
            }
        }
        $home['onboarding_program'] = $onboarding['program'];
        if ($view==='profile' && $canApply) {
            header(str_replace("img-src 'self'", "img-src 'self' blob:", $pagePolicy));
        }
        if ($home['billing_access'] && in_array($view,['billing','payment-methods'],true) && $annualGate['provider_ready']) {
            $profileCardProvider=$club->paymentProviders()->annualPublicConfig($u['email']);
            if ($profileCardProvider) annualCardPolicy($profileCardProvider, $fontPolicy);
        }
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
        } elseif (!$signupFromRequest && inputText($_GET,'program')==='sponsor') {
            $signupDraft['program']='sponsor';
        }
    }
    $staff = $u && in_array($u['role'], ['admin','staff'], true) && $u['status'] === 'active';
    $admin = $staff && $u['role'] === 'admin';
    if ($operatorPayments) {
        $payer=$club->managedAccount($u,$portalMember);
        if ($payer['role']!=='member' || !$payer['verified_at'] || $payer['status']==='suspended') {
            http_response_code(403);
            exit('Membership unavailable.');
        }
    }
    $membershipEnabled = MembershipRequests::enabled();
    $section = inputText($_GET, 'section') ?: (inputText($_GET, 'event') !== '' ? 'roster' : 'events');
    $profileReview=$admin && $view==='member-profile';
    if ($profileReview) {
        $view='operations';
        $section='membership';
    }
    if ($staff && $view==='operations' && $section==='roster' && $_SERVER['REQUEST_METHOD']==='GET') {
        $legacyEvent=inputText($_GET,'event');
        header('Location: index.php'.experienceUrl(['details'=>$legacyEvent,'tab'=>$legacyEvent!==''?'guests':null],
            $legacyEvent!==''?'#roster-results':''),true,303);
        exit;
    }
    if ($admin && $view==='operations' && $_SERVER['REQUEST_METHOD']==='GET') {
        if ($section==='partners') {
            $listing=$club->partners()->adminListing($u,inputText($_GET,'edit'));
            header('Location: index.php'.partnerWorkspaceTarget($listing,inputText($_GET,'account')),true,303);
            exit;
        }
        if ($section==='partner-codes') {
            header('Location: index.php?view=operations&section=sponsors',true,303);
            exit;
        }
    }
    if ($u && ($u['role'] ?? '')==='member' && $u['status']!=='active'
        && !($home['discovery_preview'] && in_array($view,['community','experiences','mine','week','directory'],true))
        && in_array($view,['experiences','mine','week','partners','my-benefits','sponsors','organization','memories','community','notices','directory'],true)) {
        header('Location: '.(!empty($home['billing_access'])?MembershipBilling::paymentUrl():'index.php?view=profile#membership-billing'),true,303);
        exit;
    }
    $allowedSections = $admin ? ['events','roster','users','interest-insights','moderation','partners','partner-categories','partner-codes','sponsors','crm','crm-settings','crm-lead','crm-history','payment-settings','smtp-settings','annual-billing','service-area'] : ['events','roster','partner-codes','crm','crm-settings','crm-lead','crm-history'];
    if ($staff) $allowedSections[] = 'membership';
    if ($admin) $allowedSections[] = 'reports';
    $memberReports = $u && $u['role']==='member' && ($u['status']==='active' || $home['discovery_preview']);
    if ($view==='reports' && !$memberReports) {
        http_response_code(403);
        $view='module-unavailable';
    }
    if (($view==='week' && !$u) || ($u && $u['role']!=='member' && in_array($view,['week','settings','delete'],true))) {
        http_response_code(403);
        $view = 'module-unavailable';
    }
    if ($u && $view==='operations' && (!$staff || !in_array($section,$allowedSections,true))) {
        http_response_code($staff ? 404 : 403);
        $view='module-unavailable';
    }
    $home['sponsor_drafts']=$u && $club->sponsors()->canDraft($u);
    if ($u && $view==='hosted-experiences' && !$home['sponsor_active'] && !$home['sponsor_drafts'] && !$home['sponsor_review']) {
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
    $staffEvents = $staff && !$admin && $view==='home' ? $club->staffEvents($u) : [];
    $selectedExperience = null;
    $selectedExperienceTab = match (inputText($_GET,'tab')) {
        'guests' => 'guests',
        'tickets' => $admin ? 'tickets' : 'details',
        default => 'details',
    };
    if ($staff && $view==='operations' && in_array($section,['events','roster'],true)) {
        $requestedExperience=$section==='roster' ? inputText($_GET,'event') : (inputText($_GET,'details') ?: inputText($_GET,'edit'));
        if ($section==='roster') {
            $section='events';
            $selectedExperienceTab='guests';
        }
        if ($requestedExperience!=='') {
            try { $selectedExperience=$club->workspaceEvent($u,$requestedExperience); }
            catch (ClubError $e) { http_response_code($e->status); $error=$e->getMessage(); }
        }
    }
    $hostEvents = ($view==='home' && ($home['sponsor_active'] || $home['sponsor_review']))
        || ($view==='hosted-experiences' && ($home['sponsor_active'] || $home['sponsor_review'] || $home['sponsor_drafts']))
        ? $club->hostedExperiences($u) : [];
    $metrics = $admin && $view === 'home' ? $club->overview($u) : [];
    $proposalCounts = $admin && $view === 'home' ? $club->proposalCounts($u) : [];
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
    $reportEvent = null;
    $reportBoard = null;
    $reportScope = inputText($_GET,'experience');
    $reportState = inputText($_GET,'state');
    if (!isset(Club::REPORT_STATES[$reportState])) $reportState = '';
    $peerProfile = null;
    $chatInbox = [];
    $chatThread = null;
    $galleryId = inputText($_GET,'experience');
    try {
        if ($admin && $view==='home') {
            $openExperienceCases = $club->openExperienceCaseCount($u);
        }
        if ($memberReports && $view==='home' && !$error) {
            $reportEvent = $club->reportableExperiences($u,'',true)[0] ?? null;
        }
        if ($view==='reports' || ($admin && $view==='operations' && $section==='reports')) {
            $reportBoard = $club->experienceReports($u,$reportScope,$reportState,(int)inputText($_GET,'page'));
            if ($memberReports) {
                $reportable = $club->reportableExperiences($u,$reportScope);
                if (inputText($_GET,'write')==='1' && $reportScope!=='' && $reportable
                    && (!$reportable[0]['feedback_id'] || !$reportable[0]['incident_id'])) {
                    $reportEvent = $reportable[0];
                }
            }
        }
        if ($view === 'membership-pdf') {
            $pdf = $club->membershipOffers()->signedPdf(clubAccess($club,$token),inputText($_GET,'id'));
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="waterfront-membership-agreement.pdf"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
        if ($view === 'photo') outputClubPhoto($club->community(),clubAccess($club,$token),inputText($_GET,'photo_id'));
        if ($view === 'experience-photo') {
            $jpeg=$club->experiencePhoto(clubAccess($club,$token),inputText($_GET,'id'),inputText($_GET,'slot'),$home['discovery_preview']);
            header('Content-Type: image/jpeg'); header('Content-Length: '.strlen($jpeg));
            header('Cross-Origin-Resource-Policy: same-origin'); header('Cache-Control: private, no-store');
            echo $jpeg; exit;
        }
        if ($view === 'profile-photo') {
            $jpeg=$club->memberProfiles()->photo(clubAccess($club,$token),inputText($_GET,'id'),MemberProfiles::slot(inputText($_GET,'slot')));
            header('Content-Type: image/jpeg'); header('Content-Length: '.strlen($jpeg));
            header('Cross-Origin-Resource-Policy: same-origin'); header('Cache-Control: private, no-store');
            echo $jpeg; exit;
        }
        if (in_array($view,['sponsor-photo','service-photo'],true)) {
            $viewer=clubAccess($club,$token);
            $id=inputText($_GET,'id');
            $jpeg=$view==='sponsor-photo' ? $club->sponsors()->photo($viewer,$id) : $club->sponsors()->servicePhoto($viewer,$id);
            header('Content-Type: image/jpeg'); header('Content-Length: '.strlen($jpeg));
            header('Cross-Origin-Resource-Policy: same-origin'); header('Cache-Control: private, no-store');
            echo $jpeg; exit;
        }
        if ($u && ($view==='community' || ($view==='home' && $u['role']==='member'
            && ($u['status']==='active' || $home['discovery_preview']) && MemberProfiles::enabled()))) {
            $map=$club->communityMap()->data($u,$home['sponsor_directory'],$home['experiences'],$home['discovery_preview']);
            header(str_replace("img-src 'self'", "img-src 'self' https://tile.openstreetmap.org", $pagePolicy));
            header('Referrer-Policy: origin');
            header('Cache-Control: private, no-store');
        }
        if ($profileReview) {
            $reviewPerson=$club->managedAccount($u,inputText($_GET,'member'));
            if ($reviewPerson['role']!=='member') throw new ClubError('Profile unavailable.',404);
        }
        if (in_array($view,['member-profile','club-profile'],true)) {
            $viewer=clubAccess($club,$token);
            $id=$view==='club-profile'?$viewer['id']:inputText($_GET,'member');
            $sponsorProfile=$id===$viewer['id']?$home['sponsor_profile']:(array_column($home['sponsor_directory'],null,'user_id')[$id]??null);
            if ($sponsorProfile && $id!==$viewer['id']) {
                $peerProfile=['id'=>$id,'relation'=>'sponsor'];
            } else {
                $peerProfile=$club->memberProfiles()->peer($viewer,$id);
            }
        }
        if ($view === 'messages') {
            $viewer = clubAccess($club,$token);
            $chatInbox = $club->memberChat()->inbox($viewer);
            $other=inputText($_GET,'member');
            $experience=inputText($_GET,'experience');
            $before=inputText($_GET,'before');
            if ($other!=='') {
                $chatThread=$club->memberChat()->thread($viewer,$other,$before,$experience);
                if ($experience!=='') {
                    $chatEvent=array_column($home['experiences'],null,'id')[$experience]??null;
                    if (!$chatEvent) throw new ClubError('Experience unavailable.',404);
                }
            }
            if (($reply=inputText($_GET,'photo_id')) !== '' && $chatThread) {
                $context=$club->community()->photoReplyTarget($viewer,$reply);
                if ($context['uploader_id']!==$other) throw new ClubError('Photo not available for this conversation.',404);
                $chatPhoto=$club->community()->photoReplyContext($viewer,$context['id']);
            }
        }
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
        if (in_array($view,['photo','partner-logo','application-photo','profile-photo','experience-photo','sponsor-photo','service-photo'],true)) exit('Image not available.');
        $error = $e->getMessage();
        if ($view==='reports' || ($view==='operations' && $section==='reports')) $view='module-unavailable';
        if ($view==='messages') $chatThread=null;
        if ($profileReview || in_array($view,['member-profile','club-profile','community'],true) || ($view==='messages' && !$chatInbox)) $view='module-unavailable';
    }
    $rosterContext = null;
    $event=$selectedExperience && $selectedExperienceTab==='guests' ? $selectedExperience['id']
        : ($view==='hosted-experiences' && $home['sponsor_active'] ? inputText($_GET,'event') : '');
    if ($event!=='') {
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
<link rel="icon" type="image/svg+xml" sizes="any" href="https://waterfront.vnvevents.com/favicon.svg">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#142f3a"><meta name="description" content="A private South Florida experiences club for mothers, hosted by VNV Events.">
<title>The Waterfront Mom Club</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baskervville:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><?php if ($u): ?><link rel="stylesheet" href="assets.php?file=vnv-theme"><link rel="stylesheet" href="assets.php?file=vnv-panel"><?php endif; ?>
<link rel="stylesheet" href="assets.php?file=style"><link rel="stylesheet" href="assets.php?file=panel&amp;v=<?= filemtime(__DIR__.'/panel.css') ?>"><script defer src="assets.php?file=script&amp;v=<?= filemtime(__DIR__.'/club.js') ?>"></script>
<?php if (isset($map)): ?>
<link rel="stylesheet" href="assets.php?file=leaflet-style&amp;v=1.9.4">
<link rel="stylesheet" href="assets.php?file=community-style&amp;v=<?= filemtime(__DIR__.'/wf-community.css') ?>">
<script defer src="assets.php?file=leaflet&amp;v=1.9.4"></script>
<script defer src="assets.php?file=community-map&amp;v=<?= filemtime(__DIR__.'/wf-community.js') ?>"></script>
<?php endif; ?>
<?php if (in_array($view,['messages','club-chat'],true)): ?><link rel="stylesheet" href="assets.php?file=messages&amp;v=<?= filemtime(__DIR__.'/../../public/assets/css/ophyra-chat.css') ?>"><script defer src="assets.php?file=messages-script&amp;v=<?= filemtime(__DIR__.'/messages.js') ?>"></script><?php endif; ?>
<?php if ($u): ?>
<?php foreach (['journal'=>'wf-journal','profiles'=>'wf-profiles','calendar'=>'wf-calendar','experience-media'=>'wf-media'] as $assetKey=>$sheet): ?>
<link rel="stylesheet" href="assets.php?file=<?= $assetKey ?>&amp;v=<?= filemtime(__DIR__.'/'.$sheet.'.css') ?>">
<?php endforeach; ?>
<script defer src="assets.php?file=journal-script&amp;v=<?= filemtime(__DIR__.'/wf-journal.js') ?>"></script>
<?php if ((!empty($canApply) && in_array($view, ['home','profile'], true)) || $view==='organization'): ?>
<link rel="stylesheet" href="assets.php?file=application&amp;v=<?= filemtime(__DIR__.'/wf-application.css') ?>">
<?php endif; ?>
<?php if (in_array($view,['profile','organization'],true)): ?>
<script defer src="assets.php?file=application-script&amp;v=<?= filemtime(__DIR__.'/wf-application.js') ?>"></script>
<?php endif; ?>
<?php if (in_array($view,['billing','payment-methods','payment-history','profile','membership','tickets'],true)): ?>
<link rel="stylesheet" href="assets.php?file=billing&amp;v=<?= filemtime(__DIR__.'/wf-billing.css') ?>">
<?php if (!empty($profileCardProvider)): ?>
<script defer src="assets.php?file=billing-script&amp;v=<?= filemtime(__DIR__.'/wf-billing.js') ?>"></script>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</head><body<?= $u ? ' class="wf-private"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<?php if ($u): openPanel($u, $home, $view, $section); else: ?>
<header class="header"><a class="brand" href="https://waterfront.vnvevents.com/" aria-label="The Waterfront Mom Club home"><span>The Waterfront</span><small>Mom Club</small></a>
<nav aria-label="Club"><a href="https://waterfront.vnvevents.com/">The club</a>
<a href="?view=login">Member sign-in</a><a class="nav-cta" href="https://waterfront.vnvevents.com/?join=1#interest">Request to join <span aria-hidden="true">↗</span></a>
</nav></header>
<main id="main">
<?php endif; ?>
<?php if (PlayReview::enabled()): ?><p class="message" role="status">Review workspace · Sample data only. No payments or emails are sent.</p><?php endif; ?>
<?php if (PlayReview::enabled() && $u && $u['role']==='admin' && $section==='payment-settings'): ?>
<p class="message">Local demo: select Stripe, Sandbox, and use pk_test_ReviewDemo, sk_test_ReviewDemo and whsec_ReviewDemo. Never use real keys.</p>
<?php elseif (PlayReview::enabled() && $u && $u['role']==='admin' && $section==='smtp-settings'): ?>
<p class="message">Local demo: use smtp.example.invalid, 587, TLS, username demo, password ReviewDemo and demo@example.invalid as sender. Never use real credentials.</p>
<?php endif; ?>
<?php if ($notice !== ''): ?><p role="status" class="message"><?= h($notice) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert" class="message error"><?= h($error) ?></p><?php endif; ?>
<?php if ($view === 'home' && $staff): ?>
<?php require dirname(__DIR__) . '/src/home-dashboard.php'; ?>
<?php elseif ($view === 'home'): ?>
<?php if ($u): require dirname(__DIR__) . '/src/home-dashboard.php'; else: ?>
<section class="hero"><div><p class="kicker">A South Florida social club</p>
<h1>Make some time for yourself.</h1>
<p>Curated moments for mothers: time with your kids, time with your family and time that’s yours.</p>
<a class="button" href="https://waterfront.vnvevents.com/?join=1#interest">Open interest form <span aria-hidden="true">↗</span></a>
<p>Interested in joining? Send an interest request. No account needed.</p>
</div><video controls preload="none" playsinline poster="https://waterfront.vnvevents.com/media/club-film.webp?v=events-films-20261226" aria-label="Meet The Waterfront Mom Club">
<source src="https://waterfront.vnvevents.com/media/club-film.mp4?v=events-films-20261226" type="video/mp4">
<track kind="captions" src="https://waterfront.vnvevents.com/media/club-film.vtt" srclang="en" label="English">
</video></section>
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
<?php if ($home['activities'] && !$u): ?>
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
<section class="wf-auth"><div class="wf-auth-scene"><img src="https://waterfront.vnvevents.com/media/mimosa-cruise.webp" width="1400" height="1100" alt="Brunch on the water"><div><p class="kicker">The Waterfront Mom Club</p><p>A seat for every side of you.</p></div></div><div class="wf-auth-card"><p class="kicker">Your club access</p>
<?php if ($view === 'signup-sent'): ?>
<h1>Check your email</h1><p>Use the verification link to confirm your email. Then sign in to finish your profile and request membership.</p>
<p><a href="?view=resend">Resend verification</a> · <a href="?view=login">Sign in</a></p>
<?php else: ?>
<?php $names = ['login'=>'Sign in','signup'=>'Create your free account','forgot'=>'Reset your password','resend'=>'Resend verification email','verify'=>'Verify your email','reset'=>'Choose a new password','activate-admin'=>'Activate administrator access','activate-staff'=>'Activate team access','activate-member'=>'Accept your Waterfront invitation']; ?>
<h1><?= h($names[$view]) ?></h1>
<?php if ($deletionLogin): ?><p>Sign in to review and confirm account deletion.</p><?php endif; ?>
<?php if ($paymentLogin): ?><p>Sign in to manage your Waterfront membership and payments.</p><?php endif; ?>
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
<p>Waterfront reviews private reports about experiences. A sponsor who violates club policies may lose the right to participate in the club.</p>
<?php elseif ($view === 'guidelines'): ?>
<h1>Community &amp; photo guidelines</h1>
<p>Upload only images you have permission to share, with permission from every identifiable adult shown. For this release, do not upload images identifying children. Do not post intimate, sexual, hateful, harassing, violent or otherwise unlawful content, or photos exposing someone’s private information.</p>
<p>Staff review images before sharing them with approved attendees of the same event. Tag only people who have opted in. A tag is not displayed unless the member accepts it. You can remove your upload or tag, report photos or members, and block other members from your gallery experience.</p>
<p>For help, urgent privacy concerns or removal requests, <a href="mailto:contact@vnvevents.com">contact club support</a>.</p>
<p>After an experience, you can tell the club how it went or report an incident through My reports. We take concerns about members and sponsors seriously and review each case privately.</p>
<?php else: ?>
<h1>Privacy notice</h1><p>The club uses your name, email, county, optional referral code, sign-in data, preferences and reservation records to operate your account and experiences. A referral is linked to the referring member for club administration; their account details are not shown to you. Email links help verify and recover your account. Club staff see only the information necessary to manage the club or an assigned event.</p>
<p>Membership applications may include a contact email and phone number, an introduction, a profile photo, interests, outing preferences and social links. The applicant and Level 1 administrators can see the application material; other members cannot. The optional address in your profile is visible only to you.</p>
<p>Your profile photo, bio, interests and social links are private by default. You can share your photo on eligible member cards. You can separately share your bio, interests and social links with accepted connections or with Level 1 for review. Sharing with Level 1 also includes your profile photo. Your cover, portfolio and private area are not shared. Event album photos are reviewed before sharing. Tags require your acceptance. Uploaded images are processed without the original file metadata.</p>
<p>Private connections are optional. You can choose whether other club members can find your name and any photo you share. Only accepted connections can see the additional details you share with them. Members can exchange private messages after accepting a request. An experience question reaches the host with your connection request. The host can accept and reply or decline. Your display name and connection status appear in that host’s private contact list. Photo replies go to the uploader’s private conversation. Removing or blocking a connection, or turning connections off, removes the conversation for both participants.</p>
<p>To delete your Waterfront account, sign in and choose <a href="?view=delete">Delete account</a> in Settings. This deletes your profile, photos, messages, preferences and club reservations. The club retains signed agreements and payment records. If you cannot sign in, <a href="?view=forgot">reset your password</a> or <a href="mailto:contact@vnvevents.com">contact VNV Events</a>.</p>
<p>Only you and Level 1 administrators can see your experience feedback and incident reports. We use your report and contact information to review the experience and follow up with you. Reports are deleted with your account.</p>
<?php endif; ?></section>
<?php elseif ($view==='confirm-email'): ?>
<section class="narrow">
    <h1>Confirm your new email</h1>
    <p>Enter the address that received this link. Confirming it signs you out on all devices.</p>
    <?php startForm('confirm-email',['token'=>inputText($_GET,'token')]); ?>
    <?php field('New sign-in email','email','email','email'); button('Confirm new email'); ?>
</section>
<?php elseif ($view==='delete' && !$u): ?>
<section class="narrow">
    <h1>Delete your Waterfront account</h1>
    <p>Sign in to confirm deletion in Settings. Your profile, photos, messages, reservations and preferences will be removed. Signed agreements and payment records are retained.</p>
    <a class="button" href="?view=login&amp;next=delete">Sign in to delete my account</a>
    <p><a href="?view=forgot">Reset your password</a></p>
</section>
<?php elseif (!$u): ?>
<section class="narrow"><h1>Sign in to continue</h1><a class="button" href="?view=login">Sign In</a></section>
<?php elseif ($view === 'module-unavailable'): ?>
<section class="wf-panel-page"><h1>This section is unavailable</h1><p>Use your club dashboard to see the sections available to your account.</p><a class="button" href="?view=home">Back to dashboard</a></section>
<?php elseif ($view==='connections' && $home['connections']): ?>
<?php require dirname(__DIR__).'/src/connections-panel.php'; ?>
<?php elseif ($view==='community'): ?>
<?php require dirname(__DIR__).'/src/community-map.php'; ?>
<?php elseif (in_array($view,['member-profile','club-profile'],true) && $peerProfile && $sponsorProfile): ?>
<section class="wf-member-profile wf-atelier-page"><?php require dirname(__DIR__).'/src/sponsor-directory.php'; ?></section>
<?php elseif (in_array($view,['member-profile','club-profile'],true) && $peerProfile): ?>
<?php require dirname(__DIR__) . '/src/peer-profile-panel.php'; ?>
<?php elseif ($view === 'club-chat' && $home['club_chat']): ?>
<?php require dirname(__DIR__) . '/src/club-event-chat.php'; ?>
<?php elseif ($view === 'tickets' && $home['ticket_access']): ?>
<?php require dirname(__DIR__) . '/src/club-tickets.php'; ?>
<?php elseif ($view === 'messages'): ?>
<?php require dirname(__DIR__) . '/src/member-chat-panel.php'; ?>
<?php elseif (in_array($view,['settings','delete'],true)): ?>
<?php require dirname(__DIR__) . '/src/account-settings.php'; ?>
<?php elseif ($operatorPayments): ?>
<?php require dirname(__DIR__) . '/src/level-one-payments.php'; ?>
<?php elseif ($view === 'billing'): ?>
<?php require dirname(__DIR__) . '/src/billing-panel.php'; ?>
<?php elseif ($view === 'payment-methods'): ?>
<?php require dirname(__DIR__) . '/src/payment-methods-panel.php'; ?>
<?php elseif ($view === 'payment-history' && !empty($home['billing_access'])): ?>
<?php require dirname(__DIR__) . '/src/payment-history.php'; ?>
<?php elseif ($view === 'membership' && $u['role']==='member' && $onboarding): ?>
<section class="wf-member-profile wf-atelier-page">
<?php $term=$home['access_term']; $latestRenewal=null;
require dirname(__DIR__).'/src/annual-profile.php'; ?>
</section>
<?php elseif ($view === 'profile'): ?>
<?php $isMemberProfile = $view === 'profile' && $u['role'] === 'member'; ?>
<section class="<?= $isMemberProfile ? 'wf-member-profile wf-atelier-page' : 'narrow' ?>">
<?php if (!$isMemberProfile): ?><p class="kicker">Your account</p>
<h1>Profile</h1><p><?= h($u['email']) ?></p>
<?php startForm('profile'); field('Name', 'name', 'text', 'name', $u['name']); button('Save profile'); endif; ?>
<?php if ($isMemberProfile):
$term = $home['access_term'];
$latestRenewal = null;
foreach ($home['membership_requests'] as $request) {
    if ($request['kind'] === 'renewal') $latestRenewal ??= $request;
}
$profileErrorAction = !empty($error) ? inputText($_POST,'action') : '';
$memberProfile = $home['member_profile'];
$profileExtras = $memberProfile && MemberProfiles::enabled() ? $club->memberProfiles()->own($u) : null;
$profileSlots = $profileExtras['slots'] ?? []; ?>
<?php require dirname(__DIR__) . '/src/profile-masthead.php'; ?>
<div class="wf-portrait-overview">
<?php if ($profileExtras && $u['status']==='active' && !$partner): require dirname(__DIR__) . '/src/profile-editor.php'; endif; ?>
<?php if ($canApply || ($u['status']==='pending' && empty($home['billing_access']))): require dirname(__DIR__) . '/src/annual-profile.php'; endif; ?>
<?php if (!$onboarding): ?><section class="wf-profile-card"><?php require dirname(__DIR__) . '/src/profile-access.php'; ?></section><?php endif; ?>
</div>
<?php if ($partner && !empty($business)): ?>
    <section class="wf-profile-card"><p class="kicker">My organization</p><h2><?= h($home['sponsor_profile']['organization']) ?></h2>
    <?php wfBusinessDetails($home['sponsor_profile'],$business); ?>
    </section>
    <?php $serviceOwner=$u['id']; require dirname(__DIR__).'/src/sponsor-services.php'; ?>
<?php endif; ?>
<?php if ($profileExtras): require dirname(__DIR__) . '/src/profile-photos-panel.php'; endif; ?>
<div class="wf-profile-grid">
  <section class="wf-profile-card wf-profile-personal" id="<?= $profileExtras && $u['status']==='active'?'account-profile':'private-profile' ?>" aria-labelledby="wf-personal-title">
    <p class="kicker">Your account</p><h2 id="wf-personal-title">Account details</h2>
    <details class="wf-profile-editor" <?= $profileErrorAction==='profile' ? 'open' : '' ?>><summary>Edit display name</summary>
      <p class="wf-profile-email">Sign-in email · <?= h($u['email']) ?></p>
      <?php startForm('profile'); ?><label>Display name <input name="name" maxlength="120" required autocomplete="name" value="<?= h($profileErrorAction==='profile' ? inputText($_POST,'name') : $u['name']) ?>"></label><?php button('Save display name'); ?>
    </details>
    <?php if ($memberProfile && $u['status']==='active' && $home['community_enabled']): ?>
    <details class="wf-profile-editor" <?= $profileErrorAction==='photo-tag-preference' ? 'open' : '' ?>><summary>Photo tag preferences</summary>
      <?php startForm('photo-tag-preference'); ?>
      <label class="choice"><input name="tag_opt_in" value="1" type="checkbox" <?= $memberProfile['tag_opt_in']?'checked':'' ?>> Allow tag requests from attendees of my events.</label>
      <?php button('Save preference'); ?>
    </details>
    <?php endif; ?>
  </section>
</div>
<?php endif;
if ($isMemberProfile && ($home['blocked_members'] || $home['connections'])): ?>
<section class="wf-profile-card wf-profile-privacy" id="private-connections"><p class="kicker">Privacy &amp; preferences</p>
<?php
if ($home['blocked_members']): ?><h3>Blocked members</h3>
<?php foreach ($home['blocked_members'] as $blocked): ?><p><?= h($blocked['name']) ?></p>
<?php startForm('unblock-member',['member'=>$blocked['id']]); button('Unblock'); endforeach; endif;
$connections=$home['connections']; if ($connections): ?>
<h2>Private connections</h2><p>After you accept a request, both of you can send private messages.</p>
<?php if (MemberProfiles::enabled()): ?><a class="wf-row-action" href="?view=connections">My Connections</a><?php endif; ?>
<?php if (!$connections['enabled']): startForm('connection-visibility',['enabled'=>'1']); button('Allow private connections');
else: ?><details><summary>Turn off connections</summary><p>This removes all existing requests and connections<?= $profileExtras?', including their private messages':'' ?>. You can opt in again later.</p>
<?php startForm('connection-visibility'); button('Turn off and remove connections'); ?></details>
<?php endif; endif; ?></section><?php endif; ?>
<div class="<?= $isMemberProfile ? 'wf-profile-actions' : '' ?>">
<?php startForm('logout'); button('Sign out'); ?>
<?php if ($isMemberProfile): ?><a href="?view=settings">Settings</a><a href="?view=privacy">Privacy &amp; account help</a><a class="danger" href="?view=delete">Delete account</a><?php endif; ?>
</div>
</section>
<?php elseif ($view === 'directory' && $u['role']==='member' && MemberProfiles::enabled()): ?>
<?php require dirname(__DIR__).'/src/profile-directory.php'; ?>
<?php elseif ($view === 'sponsors' && $u['role'] === 'member'): ?>
<section class="wf-member-profile wf-atelier-page">
<?php if (inputText($_GET,'person')===''): ?>
<p class="kicker">The Waterfront Mom Club</p><h1>Club sponsors</h1>
<?php if ($u['status']==='active' && MemberProfiles::enabled() && Community::connectionsEnabled()): ?><p><a class="wf-row-action" href="?view=directory&amp;type=sponsor">Connect with a sponsor</a></p><?php endif; ?>
<?php endif; ?>
<?php if ($u['status'] !== 'active'): ?><p>Club access is pending.</p>
<?php elseif (!$home['sponsor_directory']): ?><p>No active sponsors are listed yet.</p>
<?php else: require dirname(__DIR__).'/src/sponsor-directory.php'; endif; ?></section>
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
<section class="wf-member-profile wf-atelier-page">
<?php $profileExtras=MemberProfiles::enabled()?$club->memberProfiles()->own($u):null;
$profileSlots=$profileExtras['slots'] ?? [];
require dirname(__DIR__) . '/src/profile-masthead.php'; ?>
<?php $memberProfile=$home['member_profile']; require dirname(__DIR__) . '/src/sponsor-profile-panel.php'; ?>
<?php if (!empty($business)): $serviceOwner=$u['id']; require dirname(__DIR__).'/src/sponsor-services.php'; endif; ?></section>
<?php elseif ($view==='guest-crm' && $home['host_crm']): ?>
<?php require dirname(__DIR__) . '/src/host-crm-panel.php'; ?>
<?php elseif ($view==='hosted-experiences' && ($home['sponsor_active'] || $home['sponsor_drafts'] || $home['sponsor_review'])): ?>
<?php require dirname(__DIR__) . '/src/hosted-experiences-panel.php'; ?>
<?php elseif ($view === 'week'): ?>
<?php require dirname(__DIR__) . '/src/member-week.php'; ?>
<?php elseif ($view==='reports' && $memberReports): ?>
<section class="wf-panel-page wf-club-events">
<?php panelPageIntro('Experiences','My reports','chat','Your feedback is private. Only you and the Waterfront administrators can see it.',
    ['url'=>'?view=mine&tab=history','label'=>'Event history']); ?>
<?php require dirname(__DIR__).'/src/experience-report-board.php'; ?>
</section>
<?php elseif ($view === 'experiences' || $view === 'mine'): ?>
<section class="wf-club-events">
<?php $mine = $view==='mine';
$discoverId=$mine?'':inputText($_GET,'details');
$e=array_column($home['experiences'],null,'id')[$discoverId] ?? null;
if (!$e) panelPageIntro('The Waterfront Mom Club', $mine?'My Events':(inputText($_GET,'club')==='1'?'Club events':'Discover'), $mine?'ticket':'calendar',
    $mine?'Your saved dates, invitations and reservations.':'Find your next club experience.',
    $u['role']==='member' && ($u['status']==='active' || $home['discovery_preview']) ? ['url'=>$mine?'?view=experiences':'?view=mine','label'=>$mine?'Discover experiences':'My Events'] : null); ?>
<?php if ($u['status'] !== 'active' && !$home['discovery_preview']): ?><p>Club access is pending. You can browse and reserve experiences after approval.</p>
<?php elseif ($view === 'experiences'): ?>
<?php if (!$e && $memberReports): ?><a class="wf-row-action" href="?view=reports"><?= panelIcon('chat') ?> My reports</a><?php endif; ?>
<?php $reservationsPerEvent = array_column($home['reservations'], null, 'experience_id');
$category=inputText($_GET,'category');
if (!isset($home['categories'][$category])) $category='';
$discoveryUrl='?view=experiences'.($category!==''?'&category='.rawurlencode($category):'').(inputText($_GET,'club')==='1'?'&club=1':'');
if ($e): ?><article class="wf-club-event-details" id="discover-details" aria-labelledby="wf-event-name">
<a class="wf-club-event-back" href="<?= h($discoveryUrl) ?>#discover-table">← Back to experiences</a>
<p class="kicker"><?= $e['club_event']?'Waterfront · Club event · ':'' ?><?= h($home['categories'][$e['category']] ?? '') ?></p><h2 id="wf-event-name"><?= h($e['title']) ?></h2>
<?php $start=ExperienceCalendar::localTime($e['starts_at']); $end=ExperienceCalendar::localTime($e['ends_at']); ?>
<div class="wf-club-event-facts">
    <p><?= panelIcon('calendar') ?><span><time datetime="<?= h($start->format(DATE_ATOM)) ?>"><?= h($start->format('D, M j, Y · g:i A')) ?></time>
        – <?= h($end->format($start->format('Y-m-d')===$end->format('Y-m-d')?'g:i A':'M j, g:i A')) ?> · Miami time</span></p>
    <p><?= panelIcon('pin') ?><?= h($e['location']) ?></p>
    <p><?= panelIcon('info') ?><?= h(ExperienceCalendar::durationLabel((int)ceil(($e['ends_at']-$e['starts_at'])/60))) ?></p>
    <p><?= panelIcon('users') ?><?= (int)$e['capacity'] ?> places</p>
    <?php if ($e['method']==='free'): ?><p><?= panelIcon('ticket') ?>Free RSVP</p>
    <?php elseif (!empty($e['member_price'])): ?><p><?= panelIcon('ticket') ?>Member price <?= h(MembershipBilling::displayVendorPrice($e['member_price'])) ?></p><?php endif; ?>
</div>
<?php
$reservation = $reservationsPerEvent[$e['id']] ?? [];
$rsvpStatus = $reservation['status'] ?? '';
$ownEvent=!empty($e['own_host']);
if ($u['role']==='member' && !$ownEvent):
    $planned=in_array($e['id'],$home['calendar_plans'],true);
    $reserved=!in_array($rsvpStatus,['','cancelled'],true) || in_array($e['id'],$home['external_tickets'],true);
    $offset=ExperienceCalendar::offsetFor((int)$e['starts_at']);
    $calendarUrl=abs($offset)<=52 ? '?view=week&offset='.$offset.'#week-'.$e['id'] : '?view=mine';
?>
<div id="experience-actions" class="wf-experience-actions">
    <div class="wf-event-options">
        <?php if ($planned || $reserved): ?>
            <a class="button" href="<?= h($calendarUrl) ?>"><?= panelIcon('calendar') ?> See in my calendar</a>
        <?php endif; ?>
        <?php if (!$reserved || $planned):
            startForm('experience-calendar',['experience'=>$e['id'],'checked'=>$planned?'0':'1']);
            button($planned?'Remove from my calendar':'Add to my calendar');
        endif; ?>
    </div>
    <?php if (!$reserved): ?><p><?= $planned?'Saved to your calendar. Register separately to reserve a place.':'Save the date now and register separately.' ?></p><?php endif; ?>
    <?php if (!empty($e['host_id'])) require dirname(__DIR__).'/src/experience-host-chat.php'; ?>
    <?php if ($e['club_event'] && $home['club_chat']): ?>
        <a class="wf-row-action" href="?view=club-chat&amp;experience=<?= h($e['id']) ?>"><?= panelIcon('chat') ?> Ask the club about this event</a>
    <?php endif; ?>
</div>
<?php elseif ($ownEvent): ?><a class="wf-row-action" href="?view=hosted-experiences&amp;details=<?= h($e['id']) ?>">Manage this experience</a><?php endif; ?>
<?php require dirname(__DIR__) . '/src/experience-journal.php'; ?>
<?php if ($e['method']==='paid' && $home['ticket_access']): ?>
<?php require dirname(__DIR__).'/src/club-ticket-options.php'; ?>
<?php elseif ($u['role'] === 'member' && !$home['discovery_preview'] && !$ownEvent && $e['method']!=='paid'):
if (in_array($rsvpStatus,['','cancelled'],true) && !in_array($e['id'],$home['external_tickets'],true) && empty($e['own_host'])) {
    $saved = in_array($e['id'],$interests,true);
    startForm('experience-interest',['experience'=>$e['id'],'checked'=>$saved?'0':'1']);
    button($saved?'Remove from interests':'I’m interested');
}
if ($e['method']==='organizer'): ?>
<?php require dirname(__DIR__) . '/src/experience-organizer-registration.php';
elseif (!empty($reservation['checked_in_at'])): ?><p>Arrival recorded</p>
<?php elseif ($rsvpStatus === 'confirmed'): ?><p><?= !empty($reservation['complimentary'])?'Complimentary ticket confirmed':'RSVP confirmed' ?></p>
<?php elseif ($rsvpStatus === 'waitlist'): ?><p>On the waiting list</p>
<?php elseif ($rsvpStatus === 'invited' && time() < (int) $e['starts_at']): startForm('reserve',['experience'=>$e['id']]); button('Accept invitation');
elseif ($e['method'] === 'free' && time() < (int) $e['deadline']): startForm('reserve',['experience'=>$e['id']]); button('RSVP');
else: ?><p><?= match($e['method']) {'free'=>'RSVP is closed','manual'=>'Complimentary tickets are issued by the club team.',default=>'Reservation details coming soon'} ?></p><?php endif;
endif; ?>
</article><?php else: ?>
<?php require dirname(__DIR__) . '/src/member-discover-panel.php'; ?>
<?php endif; ?>
<?php else: ?>
<?php $eventTab=inputText($_GET,'tab')==='history'?'history':'upcoming';
$eventNow=time();
$memberEvents=$eventTab==='upcoming' ? ExperienceCalendar::upcomingPlans($home,$eventNow)
    : array_filter($home['reservations'],static fn($r)=>(int)$r['ends_at']<=$eventNow || $r['status']==='cancelled');
$memberListings=array_column($home['experiences'],null,'id'); ?>
<nav class="wf-user-tabs" aria-label="My Events"><a href="?view=mine"<?= $eventTab==='upcoming'?' aria-current="page"':'' ?>>Upcoming</a><a href="?view=mine&amp;tab=history"<?= $eventTab==='history'?' aria-current="page"':'' ?>>History</a>
<?php if ($memberReports): ?><a href="?view=reports">My reports</a><?php endif; ?></nav>
<?php if ($eventTab==='upcoming' && $home['host_invitations']): ?>
<section class="wf-block"><h2>Invitations</h2>
<?php foreach ($home['host_invitations'] as $invitation): ?>
    <p><?= h($invitation['organization']) ?> · <?= h(eastern($invitation['starts_at'])) ?> ·
        <a href="?view=experiences&amp;details=<?= h($invitation['id']) ?>#discover-details"><?= h($invitation['title']) ?></a></p>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if (!$memberEvents): ?><article class="wf-block"><h2><?= $eventTab==='upcoming'?'No upcoming plans':'No past reservations' ?></h2>
<p><?= $eventTab==='upcoming'?'Save an experience to your calendar or reserve a place to see it here.':'Past and cancelled reservations will appear here.' ?></p>
<a href="?view=experiences">Discover experiences</a></article><?php endif; ?>
<?php if ($memberEvents): ?><div class="wf-club-events-grid" role="region" aria-label="<?= $eventTab==='history'?'Reservation history':'Upcoming reservations' ?>">
<?php foreach ($memberEvents as $r): ?><article class="wf-club-event-card">
<div class="wf-club-event-card-top"><span class="wf-user-badge<?= $r['status']==='confirmed'?' is-active':'' ?>"><?= h(match (true) {
    $r['status']==='confirmed' && $r['method']==='paid'=>'Ticket confirmed',
    $r['status']==='personal'=>'My plans · private note',
    $r['status']==='requested' && !empty($r['reported_at'])=>'Payment reported · awaiting verification',
    $r['status']==='confirmed' && !empty($r['verified_at'])=>'Payment verified by organizer',
    $r['status']==='requested'=>'Awaiting organizer confirmation',
    $r['status']==='confirmed' && $r['method']==='organizer'=>'Confirmed by organizer',
    default=>ucfirst($r['status']),
}) ?></span><?php if ($r['checked_in_at']): ?><small>Arrival recorded</small><?php endif; ?></div>
<h2><?= h($r['title']) ?></h2>
<div class="wf-club-event-facts"><p><?= panelIcon('calendar') ?><time datetime="<?= h(gmdate(DATE_ATOM,(int)$r['starts_at'])) ?>"><?= h(eastern($r['starts_at'])) ?></time></p>
<p><?= panelIcon('pin') ?><?= h($r['location']) ?></p></div>
<?php if ($r['method']==='organizer' && $eventTab==='upcoming'):
    $ticketEvent=$memberListings[$r['experience_id']] ?? null;
    if ($ticketEvent) {
        $ticketEvent['reported_at']=$r['reported_at'] ?? null;
        $ticketStatus=$r['status'];
        $ticketView='mine';
        require dirname(__DIR__).'/src/member-ticket-actions.php';
    }
endif; ?>
<?php if ($r['method']==='organizer' && $r['status']==='requested'): ?>
<details class="wf-club-event-ref"><summary>Request reference</summary><code><?= h($r['id']) ?></code></details>
<?php elseif ($r['status']==='confirmed'): ?><details class="wf-club-event-ref"><summary><?= !empty($r['complimentary'])?'Complimentary ticket':'Reservation reference' ?></summary><code><?= h($r['id']) ?></code><?= $r['ticket_type']?' · '.h($r['ticket_type']):'' ?></details><?php endif; ?>
<div class="wf-club-event-actions">
<?php if ($memberReports && $eventTab==='history' && $r['status']==='confirmed' && $r['experience_status']==='published'): ?>
    <a class="wf-row-action" href="?view=reports&amp;experience=<?= h($r['experience_id']) ?>&amp;write=1">Feedback &amp; reports</a>
<?php endif; ?>
<?php if ($r['method']==='paid' && $r['status']==='confirmed' && $home['ticket_access']): ?><a class="wf-row-action" href="?view=tickets#ticket-<?= h($r['id']) ?>">View ticket</a><?php endif; ?>
<?php if ($r['status']!=='personal' && $r['method']!=='organizer' && $r['experience_status']==='published' && (int)$r['ends_at']>$eventNow): ?><a class="wf-row-action" href="?view=experiences&amp;details=<?= h($r['experience_id']) ?>#discover-details">View experience</a><?php endif; ?>
<?php if ($r['status'] === 'invited' && time() < (int) $r['starts_at']): startForm('reserve',['experience'=>$r['experience_id']]); button('Accept invitation'); endif; ?>
<?php if ($r['status']==='personal'): ?>
    <a class="wf-row-action" href="?view=experiences&amp;details=<?= h($r['experience_id']) ?>#discover-details">View experience</a>
<?php elseif ($r['method']==='organizer'):
    if ($r['status']==='requested' && time() < (int)$r['starts_at']): startForm('cancel-rsvp',['experience'=>$r['experience_id']]); button('Withdraw request'); endif;
    if ($r['experience_status']==='published' && (int)$r['ends_at']>time()): ?><a class="wf-row-action" href="?view=experiences&amp;details=<?= h($r['experience_id']) ?>#discover-details">View organizer details</a>
    <?php elseif ($r['experience_status']==='cancelled'): ?><small>Contact the organizer about any payment.</small><?php endif;
elseif ($r['method']!=='paid' && $r['status'] !== 'cancelled' && time() < (int) $r['starts_at']): startForm('cancel-rsvp',['experience'=>$r['experience_id']]); button('Cancel RSVP'); endif; ?>
</div></article><?php endforeach; ?></div><?php endif; endif; ?></section>
<?php elseif ($view === 'memories' && $u['status']==='active' && $home['member_profile']): ?>
<section class="wf-panel-page wf-operations-page">
<?php panelPageIntro('The Waterfront Mom Club','Memories','image','Browse your event albums and the photos shared with club members.'); ?>
<?php if (!$gallery): ?>
<?php if (MemberProfiles::enabled()): ?>
<?php $memoryTab=inputText($_GET,'post')!==''?'timeline':inputText($_GET,'tab'); ?>
<nav class="wf-user-tabs" aria-label="Event photos">
<a href="?view=memories"<?= !in_array($memoryTab,['mine','timeline'],true)?' aria-current="page"':'' ?>>Event albums</a>
<a href="?view=memories&amp;tab=timeline"<?= $memoryTab==='timeline'?' aria-current="page"':'' ?>>Club timeline</a>
<a href="?view=memories&amp;tab=mine"<?= $memoryTab==='mine'?' aria-current="page"':'' ?>>My event photos</a>
</nav>
<?php endif; ?>
<?php if (MemberProfiles::enabled() && $memoryTab==='timeline'): ?>
<?php require dirname(__DIR__).'/src/club-timeline.php'; ?>
<?php elseif (MemberProfiles::enabled() && $memoryTab==='mine'): ?>
<?php $ownPhotos=$club->community()->myEventPhotos($u); ?>
<?php if (!$ownPhotos): ?><p>Your event photos will appear here when you upload them to a private album.</p><?php endif; ?>
<div class="activity-grid album" data-wf-gallery aria-label="My event photos"><?php foreach ($ownPhotos as $photo): ?>
<article><img loading="lazy" src="?view=photo&amp;photo_id=<?= h($photo['id']) ?>" alt="Your event photo">
<p class="kicker"><?= h($photo['state']==='pending'?'Awaiting review':$photo['state']) ?></p>
<a class="wf-row-action" href="?view=memories&amp;experience=<?= h($photo['experience_id']) ?>#event-photo-<?= h($photo['id']) ?>"><?= h($photo['title']) ?></a></article>
<?php endforeach; ?></div>
<?php else: ?>
<p>Open an album for a completed experience you attended or hosted.</p>
<?php if (!$home['galleries']): ?><p>No albums available yet.</p><?php endif; ?>
<div class="wf-post-grid"><?php foreach ($home['galleries'] as $g): ?><article class="wf-profile-card"><p class="kicker"><?= !empty($g['hosted'])?'Hosted by you':'Attended' ?></p><h2><?= h($g['title']) ?></h2><p><?= h(ExperienceCalendar::localDate($g['ends_at'])) ?></p>
<a class="wf-row-action" href="?view=memories&amp;experience=<?= h($g['id']) ?>">Open album</a></article><?php endforeach; ?></div>
<?php endif; ?>
<?php else: ?>
<p><a href="?view=memories">All albums</a> · <a href="?view=guidelines">Photo guidelines</a></p>
<h2><?= h($gallery['title']) ?></h2>
<details class="wf-invite-panel"><summary>Share a photo for review</summary>
<?php startForm('photo-upload',['experience'=>$galleryId],true); ?>
<label>Choose a photo <input required type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
<?php if (MemberProfiles::enabled()): ?>
<label class="choice"><input type="checkbox" name="share_on_profile" value="1"> Share on my club profile and the club timeline</label>
<p>Choose this only if you have permission to show the photo to all club members. Otherwise, it stays in this event album.</p>
<label>Post caption (optional) <textarea name="caption" maxlength="500" rows="2"></textarea></label>
<?php endif; ?>
<?php if ($gallery['host']): ?><p>After approval, checked-in guests will receive an in-club notification.</p><?php endif; ?>
<label class="choice"><input required name="photo_consent" value="1" type="checkbox"> I accept the photo guidelines and have permission to share this image. No identifiable children appear in it.</label>
<?php button('Send for review'); ?></details>
<?php if (!$gallery['photos']): ?><p>There are no photos in this album yet.</p><?php endif; ?>
<div class="activity-grid album" data-wf-gallery aria-label="Event album"><?php foreach ($gallery['photos'] as $photo): $state=['experience'=>$galleryId,'photo_id'=>$photo['id']]; ?>
<article id="event-photo-<?= h($photo['id']) ?>"><img loading="lazy" src="?view=photo&amp;photo_id=<?= h($photo['id']) ?>" alt="A photo from this private event">
<?php if ($photo['post_id']): ?><p class="kicker">Club post</p><?php if ($photo['caption']): ?><p><?= h($photo['caption']) ?></p><?php endif; endif; ?>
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
<?php if (!empty($photo['reply_to'])): ?><p><a class="wf-row-action" href="?view=messages&amp;member=<?= h($photo['reply_to']) ?>&amp;photo_id=<?= h($photo['id']) ?>">Reply privately</a></p><?php endif; ?>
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
<h2><?= h($n['title']) ?></h2><p><?= h(eastern($n['created_at'])) ?></p>
<?php if ($n['kind']==='host_invitation'): ?><a href="?view=mine">View invitations</a><?php endif; ?>
<?php if ($n['kind']==='host_payment_reported'): ?><a href="?view=hosted-experiences">Open guest lists</a><?php endif; ?>
<?php if ($n['kind']==='host_photo'): ?><a href="?view=memories">View event albums</a><?php endif; ?>
<?php if ($n['kind']==='sponsor_event'): ?><a href="?view=experiences">Explore experiences</a><?php endif; ?>
<?php if (in_array($n['kind'],['connection_request','connection_accepted'],true)): ?><a class="wf-row-action" href="?view=connections<?= $n['kind']==='connection_request'?'&amp;tab=incoming':'' ?>">My Connections</a><?php endif; ?></article><?php endforeach; ?></section>
<?php elseif ($view === 'operations' && $staff): ?>
<section class="wf-panel-page wf-operations-page">
<?php [$pageTitle,$pageIcon] = match($section) {
    'users'=>['My Users','users'], 'interest-insights'=>['Interest Insights','chart'], 'membership'=>['Membership requests','ticket'],
    'payment-settings'=>['Payment Providers','card'], 'smtp-settings'=>['SMTP Providers','mail'], 'annual-billing'=>['Membership Pricing & Payments','card'],
    'service-area'=>['Service Area','pin'], 'roster'=>['Reservations & Check-in','ticket'], 'moderation'=>['Memories & Moderation','image'],
    'reports'=>['Experience reports','chat'],
    'partner-categories'=>['Partner Categories','users'], 'partner-codes'=>['Member Benefit Codes','ticket'], 'sponsors'=>['Sponsors & Partners','users'],
    'crm'=>['CRM Leads','users'], 'crm-settings'=>['CRM Categories, Stages & Statuses','settings'], 'crm-lead'=>['Lead Details','user'], 'crm-history'=>['Lead History','user'],
    default=>[$admin?'Experiences':'Assigned Experiences','calendar'],
};
if (!$profileReview) panelPageIntro('Club operations',$pageTitle,$pageIcon); ?>
<?php if ($admin && $section==='reports') require dirname(__DIR__).'/src/experience-report-board.php'; ?>
<?php if ($section==='interest-insights' && $admin) require dirname(__DIR__) . '/src/interest-insights-panel.php'; ?>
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
<p class="wf-payment-notice" role="status"><?= h(match($club->billing()->gate()['status']) {
    'sandbox','open'=>'Approved members and sponsors can pay.',
    'paused'=>'Select Allow payments in Membership Pricing & Payments to accept new payments.',
    default=>'Check the active provider and membership payment settings.',
}) ?></p>
<p>Manage member and sponsor rates in <a href="?view=operations&amp;section=annual-billing">Membership Pricing &amp; Payments</a>.</p>
<?php if (!PaymentProviders::keyReady()): ?>
<p>Initialize private encrypted storage before entering provider credentials. Back up the generated key with Waterfront's database; losing it makes saved credentials unreadable.</p>
<?php startForm('payment-provider-key-init'); button('Initialize private payment storage'); ?>
<?php else: ?>
<p><?php if ($editing): ?><a href="?view=operations&amp;section=payment-settings">Add Payment Provider</a><?php else: ?><button type="button" class="wf-provider-open" data-open-payment-provider>Add Payment Provider</button><?php endif; ?></p>
<div class="wf-table-wrap" tabindex="0" role="region" aria-label="Waterfront payment providers">
<table class="wf-user-table wf-provider-table"><thead><tr><th>Provider</th><th>Name</th><th>Environment</th><th>Currency</th><th>Status</th><th>Verified</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($providerRows as $p): ?>
<tr><td data-label="Provider"><strong><?= h(ucfirst($p['provider_type'])) ?></strong></td>
<td data-label="Name"><?= h(trim(preg_replace('/\bsandbox\b/i','',$p['provider_name']))) ?></td>
<td data-label="Environment"><?= h($p['environment']==='production'?'Production':'Internal') ?></td>
<td data-label="Currency"><?= h($p['currency']) ?></td>
<td data-label="Status"><span class="wf-user-badge<?= $p['is_active']?' is-active':'' ?>"><?= $p['is_active']?'Active':'Inactive' ?></span></td>
<td data-label="Verified"><span>
<?= $p['is_verified']?'API key verified':'API key not verified' ?><?= $p['last_verified_at']?' · '.h(eastern($p['last_verified_at'])):'' ?>
<?php if ($p['provider_type']==='stripe'): ?><br><small><?= $p['has_webhook']?'Webhook secret saved':'Webhook secret missing' ?></small><?php endif; ?>
</span></td>
<td data-label="Actions">
<div class="wf-row-actions">
<?php if (!$p['is_active']): ?><a class="wf-row-action" href="?view=operations&amp;section=payment-settings&amp;edit=<?= h($p['id']) ?>#provider-form">Edit</a><?php endif; ?>
<?php startForm('payment-provider-verify',['provider_id'=>$p['id']]); button('Test'); ?>
<?php if ($p['is_active']): startForm('payment-provider-deactivate',['provider_id'=>$p['id']]); button('Deactivate');
elseif ($p['is_verified'] && ($p['provider_type']==='square' || $p['has_webhook'])): startForm('payment-provider-activate',['provider_id'=>$p['id']]); button('Activate');
else: ?><small><?= $p['is_verified']?'Add the webhook secret in Edit to activate':'Test before activating' ?></small><?php endif; ?>
</div></td></tr>
<?php endforeach; ?>
<?php if (!$providerRows): ?><tr><td colspan="7">No Waterfront payment provider configured yet.</td></tr><?php endif; ?>
</tbody></table></div>
<dialog class="wf-provider-dialog" id="provider-form" aria-labelledby="wf-provider-title"<?= $editing?' data-open-on-load="1"':'' ?>>
<div class="wf-provider-dialog-head"><h3 id="wf-provider-title"><?= $editing?'Edit '.h($editing['provider_name']):'Add payment provider' ?></h3><button type="button" data-close-payment-provider aria-label="Close payment provider form">×</button></div>
<?php startForm('payment-provider-save',$editing?['provider_id'=>$editing['id']]:[]); ?>
<label>Provider <select name="provider_type" required><option value="stripe"<?= ($editing['provider_type']??'stripe')==='stripe'?' selected':'' ?>>Stripe</option><option value="square"<?= ($editing['provider_type']??'')==='square'?' selected':'' ?>>Square</option></select></label>
<label>Name <input name="provider_name" required maxlength="100" value="<?= h($editing['provider_name']??'') ?>"></label>
<label>Environment <select name="environment"><option value="sandbox"<?= ($editing['environment']??'sandbox')==='sandbox'?' selected':'' ?>>Internal</option><option value="production"<?= ($editing['environment']??'')==='production'?' selected':'' ?>>Production</option></select></label>
<label>Publishable key / Square application ID <input name="public_key" required maxlength="255" autocomplete="off" value="<?= h($editing['public_key']??'') ?>"></label>
<label>Secret key / Square access token <input name="secret_key" type="password" autocomplete="new-password" maxlength="1024"<?= $editing?'':' required' ?> placeholder="<?= $editing?'Leave blank to keep existing secret':'Required for a new provider' ?>"></label>
<label>Webhook signing secret (Stripe only) <input name="webhook_secret" type="password" autocomplete="new-password" maxlength="1024" placeholder="<?= $editing?'Leave blank to keep existing secret':'Add before activating Stripe' ?>"></label>
<label>Square location ID (Square only) <input name="location_id" maxlength="100" value="<?= h($editing['location_id']??'') ?>"></label>
<p class="wf-provider-help">Stripe webhook <code><?= h(storefrontUrl().'/membership-webhook.php') ?></code>. Enable <code>payment_intent.succeeded</code>, <code>setup_intent.succeeded</code>, <code>setup_intent.canceled</code>, <code>checkout.session.completed</code>, <code>checkout.session.expired</code> and <code>checkout.session.async_payment_succeeded</code>. Use the endpoint signing secret. Saved secrets are never displayed again.</p>
<p>Square: enter the application ID, access token and location ID for the same environment. Test the location before activating. Only the active, verified provider appears on the membership page.</p>
<?php button($editing?'Save provider changes':'Add provider'); ?>
<button type="button" class="wf-provider-cancel" data-close-payment-provider>Cancel</button>
</dialog>
<?php endif; ?></section>
<?php endif; ?>
<?php if ($section === 'smtp-settings' && $admin): $smtpSettings=$club->smtpSettings()->current($u); ?>
<section class="wf-block"><h2>Transactional email</h2><p>Level 1 configures Waterfront's own SMTP provider. A test message must be accepted before these settings replace the private server fallback. The password is never displayed.</p>
<div class="wf-table-wrap" role="region" aria-label="SMTP provider status" tabindex="0"><table class="wf-user-table wf-provider-table"><thead><tr>
<th scope="col">Provider</th><th scope="col">Host</th><th scope="col">Status</th><th scope="col">Private storage</th><th scope="col">Actions</th></tr></thead>
<tbody><tr><td data-label="Provider">Transactional email</td><td data-label="Host"><?= h($smtpSettings['host'] ?: '—') ?></td>
<td data-label="Status"><?= $smtpSettings['configured'] ? 'Verified; confirm inbox delivery' : ($smtpSettings['env_fallback'] ? 'Private server fallback; not verified here' : 'Not configured') ?></td>
<td data-label="Private storage"><?= $smtpSettings['key_ready'] ? 'Ready' : 'Missing' ?></td>
<td data-label="Actions"><div class="wf-row-actions"><a class="wf-row-action" href="?view=operations&amp;section=smtp-settings&amp;edit=1#smtp-editor"><?= $smtpSettings['configured']?'Edit':'Configure' ?></a></div></td>
</tr></tbody></table></div>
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
<?php if ($section === 'membership'):
$queueTab = inputText($_GET,'queue');
if ($profileReview) $queueTab=$reviewPerson['status']==='pending'?'applications':'history';
if (!in_array($queueTab,['applications','renewals','history'],true)) $queueTab='applications';
$queueSearch = $profileReview?'':mb_substr(trim(inputText($_GET,'q')),0,120);
$focus=$profileReview?$reviewPerson['id']:inputText($_GET,'person');
$membershipQueue = $club->membership()->workspace($u,$queueTab,$queueSearch,$profileReview?0:(int)inputText($_GET,'page'),$focus);
if ($profileReview && !$membershipQueue['rows'] && $queueTab==='applications') {
    $queueTab='history';
    $membershipQueue=$club->membership()->workspace($u,$queueTab,'',0,$focus);
}
$annualBillingReady = $club->billing()->configuration();
$paymentGate = $club->billing()->gate();
$selected = null;
if (!$profileReview):
?>
<p>Review members and sponsors, authorize payment or grant complimentary access.</p>
<nav class="wf-user-tabs" aria-label="Membership request views">
<?php foreach (['applications'=>'Applications','renewals'=>'Renewals','history'=>'History'] as $tabKey=>$label): ?>
<a href="<?= h(membershipWorkspaceUrl(['queue'=>$tabKey,'page'=>'','person'=>''])) ?>"<?= $queueTab===$tabKey ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
<?php if ($admin): ?>
<a href="?view=operations&amp;section=users&amp;tab=members">Member directory</a>
<a href="?view=operations&amp;section=sponsors">Sponsor listings</a>
<?php endif; ?>
</nav>
<form method="get" class="wf-code-search">
<input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="membership"><input type="hidden" name="queue" value="<?= h($queueTab) ?>">
<label>Search by name, email or organization <input name="q" maxlength="120" value="<?= h($queueSearch) ?>"></label><button>Search</button>
</form>
<div class="wf-table-wrap wf-focus-table" role="region" aria-label="Membership requests" tabindex="0">
<table class="wf-user-table wf-membership-table"><thead><tr><th scope="col">Name</th><th scope="col">Profile type</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
<?php endif;
foreach ($membershipQueue['rows'] as $row):
    $detailKey = $queueTab==='renewals' ? $row['request_id'] : $row['user_id'];
    $label = match (true) {
        $queueTab==='history' && $row['account_status']==='active' => 'Active',
        $queueTab==='history' && $row['account_status']==='expired' => 'Expired',
        $row['review_state']==='declined' => 'Declined',
        $row['review_state']==='fulfilled' => 'Term granted',
        !empty($row['verified_at']) => 'Payment verified · Awaiting activation',
        $row['offer_state']==='direct' => MembershipBilling::paymentStatus($paymentGate,$row),
        $row['review_state']==='offer_pending' => 'Approved · Agreement',
        $row['published_at']!==null => isset($annualBillingReady['sponsor_cents']) ? 'Published · Awaiting authorization' : 'Published · Set sponsor rate',
        !$row['request_id'] => 'Not submitted',
        $queueTab==='applications' && $row['program']==='member' && !$row['has_profile'] => 'Profile incomplete',
        default => 'In review',
    };
    if ($detailKey===$focus) $selected=$row+['label'=>$label];
    if ($profileReview) continue;
?>
<tr><th scope="row"><?= h($row['name']) ?><?php if ($row['organization']): ?><br><small><?= h($row['organization']) ?></small><?php endif; ?></th><td><span class="wf-request-role is-<?= h($row['program'] ?? 'unknown') ?>"><?= h(MembershipBilling::PROGRAMS[$row['program'] ?? ''] ?? 'Not selected') ?></span></td>
<td><span class="wf-user-badge<?= $label==='Active' ? ' is-active' : '' ?>"><?= h($label) ?></span></td>
<td><a class="wf-row-action" href="<?= h($admin && $queueTab!=='renewals'?MemberProfiles::url($row['user_id']):membershipWorkspaceUrl(['person'=>$detailKey]).'#membership-dossier') ?>"><?= $admin && $queueTab!=='renewals'?'View profile':'View details' ?><span class="wf-visually-hidden"> for <?= h($row['name']) ?></span></a>
<?php if ($admin && ($row['offer_state']==='direct' || in_array($row['account_status'],['active','expired'],true))): ?>
    <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl($row['user_id'])) ?>">Pay on behalf</a>
<?php endif; ?></td></tr>
<?php endforeach; if (!$profileReview): if (!$membershipQueue['rows']): ?><tr><td colspan="4">No matching membership records.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($membershipQueue['pages']>1): $queuePage=$membershipQueue['page']; ?>
<nav class="wf-user-tabs" aria-label="Membership request pages">
<?php if ($queuePage>1): ?><a href="<?= h(membershipWorkspaceUrl(['page'=>(string)($queuePage-1),'person'=>''])) ?>">Previous</a><?php endif; ?>
<span>Page <?= $queuePage ?> of <?= $membershipQueue['pages'] ?></span>
<?php if ($queuePage<$membershipQueue['pages']): ?><a href="<?= h(membershipWorkspaceUrl(['page'=>(string)($queuePage+1),'person'=>''])) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
<?php if ($profileReview && !$selected): ?>
<section class="wf-member-profile wf-atelier-page">
    <a href="?view=operations&amp;section=users&amp;tab=members">← Member directory</a>
    <?php wfReviewIdentity($club,$u,$reviewPerson,$club->applicationProfiles()->details($u,$reviewPerson['id'])); ?>
</section>
<?php endif; ?>
<?php if ($selected): ?>
<section class="wf-block wf-list-detail<?= $admin?' wf-atelier-page wf-review-page':'' ?>" id="membership-dossier" aria-label="Selected membership dossier">
<a href="<?= h(membershipWorkspaceUrl(['person'=>'','queue'=>$queueTab])) ?>"><?= $profileReview?'← Membership requests':'Close details' ?></a>
<?php endif; ?>
<?php if ($selected && $queueTab!=='renewals'):
$applicant = $selected + ['id'=>$selected['user_id']];
$annualPath = $annualBillingReady ? $club->billing()->reviewPath($u,$applicant['id']) : null;
$annualOffer = $annualBillingReady && $applicant['request_id'] ? $club->billing()->offerForRequest($applicant['request_id']) : null;
$isSponsorApplication=($applicant['program'] ?? '')==='sponsor';
$applicationProfile = $admin && !$isSponsorApplication ? $club->applicationProfiles()->details($u,$applicant['id']) : null;
?><article class="wf-membership-entry" id="applicant-<?= h($applicant['id']) ?>">
<?php if ($admin): ?>
    <?php if ($annualOffer || in_array($applicant['account_status'],['active','expired'],true)): ?>
    <a class="button wf-pay-on-behalf" href="<?= h(MembershipBilling::paymentUrl($applicant['id'])) ?>">Pay on behalf</a>
    <?php endif; ?>
    <?php if ($isSponsorApplication) require dirname(__DIR__).'/src/sponsor-dossier.php';
    else wfReviewIdentity($club,$u,$applicant,$applicationProfile); ?>
    <section class="wf-profile-card wf-review-actions" id="membership-review">
    <div class="wf-space-head"><h2>Membership</h2><span class="wf-user-badge"><?= h($selected['label']) ?></span></div>
<?php else: ?><h2><?= h($applicant['name']) ?></h2><?php endif; ?>
<p><?= h($applicant['email']) ?> · <?= h($applicant['county'] ?: 'County not assigned') ?><?= $admin?'':' · '.h($selected['label']) ?></p>
<?php if ($admin && ($contactEmail=$club->managedAccount($u,$applicant['id'])['contact_email']) && $contactEmail!==$applicant['email']): ?>
    <p>Contact email · <a href="mailto:<?= h($contactEmail) ?>"><?= h($contactEmail) ?></a></p>
<?php endif; ?>
<?php if (!empty($annualPath['program'])): $rate=MembershipBilling::rate($annualBillingReady,$annualPath['program']); ?>
    <p><?= h(MembershipBilling::PROGRAMS[$annualPath['program']]) ?>
    <?php if (!$annualOffer && $rate!==null): ?>
        · <?= h(MembershipBilling::dollars($rate)) ?> USD per year
        <?php if ($monthlyRate=MembershipBilling::rate($annualBillingReady,$annualPath['program'],'month')): ?>
            · <?= h(MembershipBilling::dollars($monthlyRate)) ?> USD per month
        <?php endif; ?>
    <?php endif; ?></p>
<?php endif; ?>
<?php if ($admin && $applicant['review_state']!=='declined'):
    $program=$isSponsorApplication?'sponsor':'member';
    $reviewSponsor=$isSponsorApplication && !$publicationApproved && $queueTab==='applications'
        && $applicant['request_id'] && ($annualPath['program']??'')==='sponsor'
        && in_array($sponsor['state']??'', ['pending','approved'],true);
    if (!$applicant['county']): ?>
        <p>Assign a county in Edit profile to grant access.</p>
    <?php elseif ((!$isSponsorApplication || $reviewSponsor || ($sponsor['state']??'')==='approved')
        && ($applicant['review_state']!=='offer_pending' || MembershipBilling::allowsCourtesy($annualOffer,$program))):
        courtesyTermForm($applicant['id'],$program,$reviewSponsor,!empty($reviewExperience));
    endif;
endif; ?>
<?php if ($queueTab==='history'): ?>
<?php if ($admin && ($term=$club->memberAccess()->term($applicant['id'],$isSponsorApplication))): ?>
    <p><?= $term['complimentary']?'Complimentary access':'Membership' ?> · <?= $term['state']==='expired'?'Ended':'Valid through' ?> <?= h(profileDate($term['ends_at']-1)) ?></p>
<?php endif; ?>
<?php elseif ($annualOffer): require dirname(__DIR__) . '/src/annual-approval.php';
elseif (!$applicant['review_state'] || $applicant['review_state']==='requested'):
if (!empty($annualPath['program'])):
    if (!$applicant['request_id']): ?><p>Registered. Membership request not yet submitted.</p><?php
    elseif ($admin && $annualPath['program']==='member' && !$applicationProfile): ?><p>Profile incomplete: waiting for the member’s introduction and photo.</p><?php
    elseif ($admin && $isSponsorApplication && !$canAuthorizeSponsor): ?>
    <p><a href="?view=operations&amp;section=annual-billing&amp;edit=1#sponsor-price">Set the annual sponsor rate</a> to authorize payment.</p>
    <?php elseif ($admin && (!$isSponsorApplication || $publicationApproved)): startForm('annual-membership-approve',['request'=>$applicant['request_id']]);
        if ($annualPath['vendor_title']): ?>
        <label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> First experience and preferred pricing verified.</label><?php endif;
        button('Authorize and allow to pay');
        if ($paymentGate['provider_ready']): ?><p>After approval, the applicant can pay from Home.</p><?php endif;
    endif;
elseif ($membershipEnabled && !$isSponsorApplication): startForm('membership-review',['member'=>$applicant['id'],'kind'=>'initial','decision'=>'offer_pending']); button('Approve for contract'); endif;
startForm('membership-review',['member'=>$applicant['id'],'kind'=>'initial','decision'=>'declined']); button('Decline application');
elseif ($membershipEnabled && $applicant['review_state']==='offer_pending' && $applicant['request_id']):
$offer=$club->membershipOffers()->forRequest($u,$applicant['request_id']);
membershipOfferForm($club,$applicant['request_id'],$offer,$admin); endif; ?>
<?php if ($admin): ?></section><?php endif; ?>
</article><?php endif; ?>
<?php if ($selected && $queueTab==='renewals'):
$renewal = $selected + ['id'=>$selected['request_id'],'state'=>$selected['review_state']];
$annualPath = $annualBillingReady ? $club->billing()->reviewPath($u,$renewal['user_id']) : null;
$annualOffer = $annualBillingReady ? $club->billing()->offerForRequest($renewal['id']) : null;
?><article class="wf-membership-entry" id="renewal-<?= h($renewal['id']) ?>"><h2><?= h($renewal['name']) ?></h2><p><?= h($renewal['email']) ?> · <?= h(eastern($renewal['created_at'])) ?> · <?= h($selected['label']) ?></p>
<?php $program=($renewal['program']??'')==='sponsor'?'sponsor':'member';
if ($admin && $renewal['county'] && ($renewal['state']==='requested' || ($renewal['state']==='offer_pending' && MembershipBilling::allowsCourtesy($annualOffer,$program)))) {
    courtesyTermForm($renewal['user_id'],$program);
}
if ($annualOffer): require dirname(__DIR__) . '/src/annual-approval.php';
elseif ($renewal['state']==='requested'):
if (!empty($annualPath['program'])):
    $rate=MembershipBilling::rate($annualBillingReady,$annualPath['program']);
    if ($admin && $rate===null): ?>
        <p><a href="?view=operations&amp;section=annual-billing&amp;edit=1#sponsor-price">Set the annual sponsor rate</a> to authorize renewal.</p>
    <?php elseif ($admin): ?>
        <p><?= h(MembershipBilling::PROGRAMS[$annualPath['program']]) ?> · <?= h(MembershipBilling::dollars($rate)) ?> USD per year</p>
        <?php startForm('annual-membership-approve',['request'=>$renewal['id']]);
        if ($annualPath['vendor_title']): ?><label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> Vendor participation and preferential pricing reviewed.</label><?php endif;
        button('Authorize and allow to pay');
    endif;
elseif ($membershipEnabled): startForm('membership-review',['member'=>$renewal['user_id'],'kind'=>'renewal','decision'=>'offer_pending']); button('Approve for contract'); endif;
startForm('membership-review',['member'=>$renewal['user_id'],'kind'=>'renewal','decision'=>'declined']); button('Decline renewal');
elseif ($membershipEnabled && $renewal['state']==='offer_pending'):
$offer=$club->membershipOffers()->forRequest($u,$renewal['id']);
membershipOfferForm($club,$renewal['id'],$offer,$admin); endif; ?>
</article><?php endif; ?>
<?php if ($selected): ?></section><?php endif; ?>
<?php endif; ?>
<?php if ($section === 'sponsors' && $admin) require dirname(__DIR__) . '/src/sponsor-workspace.php'; ?>
<?php if ($section === 'partner-categories' && $admin): $partnerCategories=$club->partners()->adminDirectory($u); $selectedSlug=inputText($_GET,'category') ?: $partnerCategories[0]['slug']; $selectedCategory=null; foreach ($partnerCategories as $category) if ($category['slug']===$selectedSlug) $selectedCategory=$category; ?>
<p>Choose one category to edit. Categories organize the private member guide; partners are added on the Partners page.</p>
<nav class="wf-user-tabs" aria-label="Sponsor and partner management"><a href="?view=operations&amp;section=membership">Membership requests</a><a href="?view=operations&amp;section=sponsors">Sponsor directory</a><a aria-current="page" href="?view=operations&amp;section=partner-categories">Listing categories</a></nav>
<div class="wf-table-wrap" role="region" aria-label="Partner categories" tabindex="0"><table class="wf-partner-table"><thead><tr><th scope="col">Category</th><th scope="col">Description</th><th scope="col">Partners</th><th scope="col">Action</th></tr></thead><tbody>
<?php foreach ($partnerCategories as $category): ?><tr><td><strong><?= h($category['title']) ?></strong></td><td><?= h($category['description']) ?></td><td><?= count($category['partners']) ?></td><td><a href="?view=operations&amp;section=partner-categories&amp;category=<?= h($category['slug']) ?>#category-editor">Edit</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php if ($selectedCategory): ?><section class="wf-block wf-partner-editor" id="category-editor"><h2>Edit <?= h($selectedCategory['title']) ?></h2>
<?php startForm('partner-category-save',['category'=>$selectedCategory['slug'],'sort_order'=>$selectedCategory['sort_order']]); ?>
<label>Category description <textarea name="description" maxlength="400" required><?= h($selectedCategory['description']) ?></textarea></label>
<label>Approved category image URL <input name="image_url" maxlength="500" value="<?= h($selectedCategory['image_url']) ?>"></label>
<?php button('Save category'); ?></section><?php endif; endif; ?>
<?php if ($section === 'partner-codes'): $codeSearch=inputText($_GET,'code'); $codes=$club->partners()->codes($u,$codeSearch); ?>
<p>Search a member's code and mark it used only after the partner honors the offer. Codes belong to active members and published partners.</p>
<form method="get" class="wf-code-search"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="partner-codes"><label>Benefit code <input name="code" maxlength="13" value="<?= h($codeSearch) ?>" placeholder="WM-XXXXXXXXXX"></label><button>Find code</button></form>
<div class="wf-table-wrap" role="region" aria-label="Issued benefit codes" tabindex="0"><table class="wf-partner-table"><thead><tr><th scope="col">Code</th><th scope="col">Partner and offer</th><th scope="col">Member</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
<?php foreach ($codes as $code): $valid=$code['redeemed_at']===null && (bool)$code['member_active'] && $code['partner_status']==='published' && trim($code['benefit'])!==''; ?><tr><td><code><?= h($code['code']) ?></code></td><td><strong><?= h($code['partner']) ?></strong><br><?= h($code['benefit']) ?></td><td><?= h($code['member']) ?><br><?= h($code['member_email']) ?></td><td><?= $code['redeemed_at']!==null?'Used':($valid?'Valid':'Inactive') ?></td><td><?php if ($valid): startForm('partner-code-redeem',['code'=>$code['code']]); button('Mark used'); endif; ?></td></tr><?php endforeach; if (!$codes): ?><tr><td colspan="5">No benefit codes found.</td></tr><?php endif; ?></tbody></table></div><?php endif; ?>
<?php if (in_array($section,['crm','crm-settings','crm-lead','crm-history'],true)) require dirname(__DIR__) . '/src/crm-panel.php'; ?>
<?php if ($section === 'moderation' && $admin && Community::enabled()): ?>
<h2>Photo review</h2>
<?php $queue=$club->community()->pending($u); if (!$queue): ?><p>No photos awaiting moderation.</p><?php endif; ?>
<div class="activity-grid album" data-wf-gallery aria-label="Photo review"><?php foreach ($queue as $item): ?><article>
<img loading="lazy" src="?view=photo&amp;photo_id=<?= h($item['id']) ?>" alt="Photo awaiting moderation">
<h3><?= h($item['event_title']) ?></h3><p><?= h($item['uploader']) ?> · <?= h($item['state']) ?></p>
<p><?= $item['post_id']?'Club profile and timeline':'Event album only' ?></p>
<?php if ($item['caption']): ?><p><?= h($item['caption']) ?></p><?php endif; ?>
<?php foreach ($item['reasons'] as $reason): ?><p><?= h($reason) ?></p><?php endforeach; ?>
<?php if ($item['state']==='pending'): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'approve']); button('Approve photo'); endif;
if ($item['state']!=='hidden'): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'hide']); button('Hide photo'); endif;
if ($item['photo_reports'] || $item['member_reports']): startForm('photo-moderate',['photo_id'=>$item['id'],'decision'=>'resolve']); button('Resolve reports'); endif; ?>
</article><?php endforeach; ?></div><?php endif; ?>
<?php if ($section === 'users' && $admin): ?>
<?php $userTab=in_array(inputText($_GET,'tab'),['team','members','suspended'],true) ? inputText($_GET,'tab') : 'members'; $userSearch=inputText($_GET,'q'); $userProgram=inputText($_GET,'program'); ?>
<?php if (inputText($_GET,'person')!==''):
    try { $editAccount=$club->managedAccount($u,inputText($_GET,'person')); }
    catch (ClubError) { $editAccount=null; }
    if ($editAccount) require dirname(__DIR__) . '/src/managed-account-panel.php';
    else echo '<p role="status">Account not found.</p>';
endif; ?>
<nav class="wf-user-tabs" aria-label="User lists"><a href="?view=operations&amp;section=users&amp;tab=team"<?= $userTab==='team'?' aria-current="page"':'' ?>><?= panelIcon('users') ?> Team Members</a><a href="?view=operations&amp;section=users&amp;tab=members"<?= $userTab==='members'?' aria-current="page"':'' ?>><?= panelIcon('ticket') ?> Members &amp; Partners</a><a href="?view=operations&amp;section=users&amp;tab=suspended"<?= $userTab==='suspended'?' aria-current="page"':'' ?>>Suspended</a>
<?php if ($userTab==='members'): ?><a href="?view=operations&amp;section=membership">Membership requests</a><?php endif; ?></nav>
<?php if ($userTab!=='suspended'): ?><div class="wf-users-heading">
<?php if ($userTab==='team'): ?><a class="button" href="#invite-team"><?= panelIcon('users') ?> Add New User</a>
<a class="wf-row-action" href="?view=operations&amp;section=users&amp;tab=members#invite-member">Invite a Member or Partner</a>
<?php else: ?><a class="button" href="#invite-member"><?= panelIcon('users') ?> Add Member or Partner</a>
<a class="wf-row-action" href="?view=operations&amp;section=interest-insights">View Interest Insights ↗</a><?php endif; ?>
</div><?php else: ?><p class="wf-users-note">Suspended accounts cannot sign in. Staff assignments are removed when a team member is suspended; restoring an account does not recreate them.</p><?php endif; ?>
<form method="get" class="wf-user-search<?= $userTab==='members'?' wf-user-search-program':'' ?>"><input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="users"><input type="hidden" name="tab" value="<?= h($userTab) ?>"><label for="wf-user-search">Search by name or email</label><div><input id="wf-user-search" name="q" type="search" maxlength="120" placeholder="Name or email" value="<?= h($userSearch) ?>">
<?php if ($userTab==='members'): ?><select name="program" aria-label="Profile type"><option value="">Members and partners</option><?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?><option value="<?= h($key) ?>"<?= $key===$userProgram?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select><?php endif; ?>
<button>Filter <?= h(match($userTab) {'team'=>'Team Members','members'=>'Members',default=>'Suspended'}) ?></button></div></form>
<div class="wf-table-wrap wf-focus-table" role="region" id="users-table" aria-label="<?= h(match($userTab) {'team'=>'Team members','members'=>'Club members',default=>'Suspended users'}) ?>" tabindex="0"><table class="wf-user-table<?= $userTab==='members'?' wf-list-wide':'' ?>"><thead><tr><th scope="col">Name</th><th scope="col"><?= $userTab==='members'?'Contact':'Email' ?></th><th scope="col"><?= $userTab==='members'?'Profile / County':'Role' ?></th><th scope="col"><?= $userTab==='members'?'Membership':'Status' ?></th><?php if ($userTab==='members'): ?><th scope="col">Payment</th><?php endif; ?><th scope="col">Actions</th></tr></thead><tbody>
<?php if ($userTab==='team'): $operators=$club->operators($u,$userSearch,false); foreach ($operators as $operator): ?><tr><td data-label="Name"><strong><?= h($operator['name']) ?></strong></td><td data-label="Email"><?= h($operator['email']) ?></td><td data-label="Role"><?= $operator['role']==='admin'?'Level 1 · Administrator':'Level 4 · Event staff' ?></td><td data-label="Status"><span class="wf-user-badge <?= $operator['status']==='active'?'is-active':'is-pending' ?>"><?= h($operator['status']==='pending'?'Invitation pending':ucfirst($operator['status'])) ?></span></td><td data-label="Actions"><div class="wf-user-actions"><?php managedUserEdit($operator,$userTab); if ($operator['status']==='pending' && !$operator['verified_at']): startForm('operator-invite',['email'=>$operator['email'],'name'=>$operator['name'],'role'=>$operator['role']]); button('Resend invitation'); endif; if ($operator['id']!==$u['id']): startForm('operator-status',['operator'=>$operator['id'],'status'=>'suspended','return_tab'=>$userTab]); button('Suspend'); endif; ?></div></td></tr><?php endforeach; if (!$operators): ?><tr><td colspan="5">No team members found.</td></tr><?php endif;
elseif ($userTab==='members'): require dirname(__DIR__) . '/src/managed-member-rows.php';
else: $suspendedUsers=$club->suspendedUsers($u,$userSearch); foreach ($suspendedUsers as $person): ?><tr><td data-label="Name"><strong><?= h($person['name']) ?></strong></td><td data-label="Email"><?= h($person['email']) ?></td><td data-label="Role"><?= h(match($person['role']) {'admin'=>'Level 1 · Administrator','staff'=>'Level 4 · Event staff',default=>'Level 5 · Member'}) ?></td><td data-label="Status"><span class="wf-user-badge is-suspended">Suspended</span></td><td data-label="Actions"><div class="wf-user-actions"><?php managedUserEdit($person,$userTab); if ($person['role']==='member'): startForm('member-restore',['member'=>$person['id'],'return_tab'=>$userTab]); button('Restore access'); else: startForm('operator-status',['operator'=>$person['id'],'status'=>'active','return_tab'=>$userTab]); button('Restore access'); endif; ?></div></td></tr><?php endforeach; if (!$suspendedUsers): ?><tr><td colspan="5">No suspended accounts found.</td></tr><?php endif; endif; ?>
</tbody></table></div>
<?php if ($userTab==='team'): ?>
<details class="wf-invite-panel" id="invite-team"><summary>Invite a team member</summary><p>Level 1 or Level 4. An invitation email lets the person choose a password; no password is shown here.</p>
<?php startForm('operator-invite'); ?><div class="wf-invite-fields"><label>Name <input name="name" required maxlength="120" autocomplete="name"></label><label>Email <input name="email" type="email" required maxlength="190" autocomplete="off"></label><label>Access level <select name="role" required><option value="staff">Level 4 · Event staff</option><option value="admin">Level 1 · Administrator</option></select></label></div><?php button('Send invitation'); ?></details>
<?php elseif ($userTab==='members'): require dirname(__DIR__) . '/src/member-invitation-form.php'; endif; ?>
<?php if ($userTab==='members'): $capacity=$club->capacities($u); ?><details class="wf-capacity-panel"><summary>Club capacity by county</summary><p>Active members without a county count toward the total.</p><div class="wf-capacity-grid"><?php foreach ($capacity['limits'] as $scope=>$limit): ?><div><strong><?= h($scope==='total'?'Entire club':$scope) ?></strong><span><?= h($capacity['active'][$scope]) ?> / <?= h($limit) ?></span><?php startForm('capacity-update',['scope'=>$scope]); ?><label>Capacity <input name="limit" type="number" min="1" max="10000" required value="<?= h($limit) ?>"></label><?php button('Save'); ?></div><?php endforeach; ?></div></details><?php endif; endif; ?>
<?php if ($section === 'events'):
$experienceStatus=static function(array $item):string {
    if ($item['status']==='draft') return match($item['host_review_state'] ?? '') {
        'submitted'=>'Awaiting Waterfront review','changes'=>'Changes requested',default=>'Draft',
    };
    return $item['status']==='published' && (int)$item['ends_at']<time()?'Completed':ucfirst($item['status']);
};
?>
<?php if (!$selectedExperience):
    if ($admin): ?>
    <a class="wf-row-action" href="?view=operations&amp;section=reports"><?= panelIcon('chat') ?> Experience reports</a>
    <details class="wf-invite-panel"><summary>New free experience</summary><p>Create a Waterfront-hosted experience.</p>
    <?php startForm('new-experience',[],true); $draftExperience=[]; require dirname(__DIR__) . '/src/experience-form-fields.php'; button('Create draft'); ?></details>
    <?php endif;
    require dirname(__DIR__) . '/src/experience-schedule-panel.php';
else:
$e=$selectedExperience;
$showArchive=!empty($e['archived_at']);
$guestTab=$selectedExperienceTab==='guests';
$ticketTab=$selectedExperienceTab==='tickets';
$eventId=$e['id'];
?>
<article class="wf-experience-card wf-list-detail" id="experience-<?= h($eventId) ?>"><div class="wf-experience-head"><div>
<a href="<?= h(experienceUrl()) ?>">Back to experiences</a>
<p class="kicker"><?= h($experienceStatus($e)) ?> · <?= h(eastern($e['starts_at'])) ?></p><h3><?= h($e['title']) ?></h3></div></div>
<nav class="wf-user-tabs wf-event-full" aria-label="Experience workspace">
    <a href="<?= h(experienceUrl(['details'=>$eventId,'tab'=>null],'#experience-'.$eventId)) ?>"<?= !$guestTab && !$ticketTab?' aria-current="page"':'' ?>>Details</a>
    <?php if ($admin): ?><a href="<?= h(experienceUrl(['details'=>$eventId,'tab'=>'tickets'],'#experience-tickets')) ?>"<?= $ticketTab?' aria-current="page"':'' ?>>Tickets</a><?php endif; ?>
    <a href="<?= h(experienceUrl(['details'=>$eventId,'tab'=>'guests'],'#roster-results')) ?>"<?= $guestTab?' aria-current="page"':'' ?>>Reservations &amp; Check-in</a>
    <?php if ($admin && $e['status']==='published' && (int)$e['ends_at']<=time()): ?>
        <a href="?view=operations&amp;section=reports&amp;experience=<?= h($eventId) ?>">Reports</a>
    <?php endif; ?>
</nav>
<?php if ($guestTab):
    if ($rosterContext): $embeddedRoster=true; require dirname(__DIR__) . '/src/roster-panel.php'; endif;
elseif ($ticketTab):
    require dirname(__DIR__) . '/src/experience-tickets-panel.php';
else: ?>
<?php $sponsorHosted=isset($e['host_organization']); $submitted=($e['host_review_state'] ?? '')==='submitted';
$organizerManaged=!empty($e['checkout_url']) || !empty($e['contact_kind']); ?>
<?php if ($admin): ?><p><strong>Hosted by:</strong> <?= h($e['host_organization'] ?? 'Waterfront') ?>
<?php if ($sponsorHosted && $e['status']==='draft'): ?> · <?= h(match($e['host_review_state']) {
    'submitted'=>'Awaiting Waterfront review', 'changes'=>'Changes requested', default=>'Not submitted',
}) ?><?php endif; ?></p>
<?php if ($sponsorHosted && $e['status']==='draft'): ?>
<?php if (!empty($e['host_review_note'])): ?><p><strong>Waterfront feedback:</strong> <?= h($e['host_review_note']) ?></p><?php endif; ?>
<?php endif; endif; ?>
<p class="wf-event-full"><?= h($e['location']) ?> · <?= h(Club::CATEGORIES[$e['category']] ?? '') ?> · <?= (int)$e['capacity'] ?> places</p>
<?php require dirname(__DIR__) . '/src/experience-journal.php'; ?>
<?php if ($admin && $organizerManaged): ?>
<section class="wf-invite-panel wf-event-full" aria-label="Organizer registration review">
<h4>Organizer registration</h4>
<p>Review the destination and public business contact before publishing. Waterfront does not process the organizer’s payments.</p>
<?php if (!empty($e['checkout_url'])): ?><p><a href="<?= h($e['checkout_url']) ?>" target="_blank" rel="noopener noreferrer">Open checkout at <?= h(parse_url($e['checkout_url'],PHP_URL_HOST)) ?> ↗</a></p><?php else: ?><p>Contact only; no checkout link.</p><?php endif; ?>
<?php if (!empty($e['contact_kind'])): ?><p><strong><?= $e['contact_kind']==='email'?'Business email':'WhatsApp' ?>:</strong> <?= h($e['contact_value']) ?></p><?php endif; ?>
</section>
<?php endif; ?>
<div class="wf-experience-actions">
<?php if ($admin && $showArchive): startForm('restore-experience',['experience'=>$e['id']]); button('Restore to active list'); endif; ?>
<?php if ($admin && !$showArchive): startForm('duplicate-experience',['experience'=>$e['id']]); button($sponsorHosted?'Duplicate as Waterfront draft':'Duplicate as draft'); endif; ?>
<?php if ($admin && !$showArchive && ($e['status']!=='published' || (int)$e['ends_at']<=time())): startForm('archive-experience',['experience'=>$e['id']]); button('Archive experience'); endif; ?>
<?php if (!$showArchive): ?>
<?php if ($admin && $e['status']==='draft' && (!$sponsorHosted || $submitted)): $draftTickets=$club->ticketConfiguration($u,$e['id']);
if ($organizerManaged) {
    startForm('publish-organizer-experience',['experience'=>$e['id'],'organizer_revision'=>Club::organizerChannelsRevision($e)]); button('Publish with organizer registration');
} elseif (!$draftTickets['types']) { startForm('publish-experience',['experience'=>$e['id']]); button('Publish free RSVP'); }
elseif (array_filter($draftTickets['inventory'],static fn($row)=>(int)$row['quantity']>0)) {
    if (!$sponsorHosted && !$mobilePanel && !PlayReview::enabled()) {
        startForm('publish-paid-experience',['experience'=>$e['id']]); button('Publish & sell tickets');
    }
    startForm('publish-manual-experience',['experience'=>$e['id']]); button('Publish for manual admissions');
} endif; ?>
<?php if ($u['role']==='admin' && $e['status']==='published' && $e['method']!=='paid'): startForm('cancel-experience',['experience'=>$e['id']]); button('Cancel experience'); endif; ?>
<?php endif; ?></div>
<?php if (!$showArchive): ?>
<?php if ($admin && $e['status']==='draft' && $submitted): ?><details class="wf-invite-panel"><summary>Return for changes</summary>
<?php startForm('host-experience-return',['experience'=>$e['id']]); ?><label>Feedback for the sponsor<textarea name="reason" required minlength="5" maxlength="500" rows="3"></textarea></label>
<?php button('Return proposal'); ?></details><?php endif; ?>
<?php if ($admin && $e['status']==='draft'): $draftFailed=!empty($error) && inputText($_POST,'action')==='update-experience' && inputText($_POST,'experience')===$e['id']; ?>
<details class="wf-invite-panel"<?= $draftFailed || inputText($_GET,'edit')===$e['id'] ? ' open' : '' ?>><summary>Edit draft</summary>
<?php startForm('update-experience',['experience'=>$e['id']],true); $draftExperience=$e;$draftInput=$draftFailed?$_POST:[];
require dirname(__DIR__) . '/src/experience-form-fields.php';
if ($sponsorHosted) require dirname(__DIR__) . '/src/experience-organizer-fields.php';
unset($draftInput); button('Save draft'); ?></details><?php endif; ?>
<?php if ($admin && $sponsorHosted && $e['host_review_state']==='approved' && $e['status']==='published' && (int)$e['starts_at']>time() && in_array($e['method'],['free','manual','organizer'],true)):
$publishedEditFailed=!empty($error) && inputText($_POST,'action')==='update-published-host-experience' && inputText($_POST,'experience')===$e['id'];
$staleEdit=$publishedEditFailed && inputText($_POST,'revision')!==Club::experienceRevision($e);
?>
<details class="wf-invite-panel wf-event-full" id="edit-published-experience"<?= $publishedEditFailed ? ' open' : '' ?>><summary>Edit published experience</summary>
<p>Existing reservations and tickets stay in place. If you change the venue or time, we notify the host and affected guests in the club.</p>
<?php if ($publishedEditFailed): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<?php startForm('update-published-host-experience',['experience'=>$e['id'],'revision'=>Club::experienceRevision($e)],true);
$draftExperience=$e; $draftInput=$publishedEditFailed && !$staleEdit ? $_POST : []; require dirname(__DIR__) . '/src/experience-form-fields.php'; unset($draftInput); ?>
<label class="choice"><input type="checkbox" name="confirm_logistics" value="1"> Confirm any changes to the venue or time.</label>
<?php button('Save published experience'); ?></details>
<?php endif; ?>
<?php if ($u['role']==='admin' && Community::enabled() && $e['status']==='published' && (int)$e['ends_at']<time()):
startForm('gallery-toggle',['experience'=>$e['id'],'enabled'=>empty($e['gallery_enabled'])?1:0]); button(empty($e['gallery_enabled'])?'Open private album':'Close private album'); endif; ?>
<?php if ($admin && $e['status']!=='cancelled'): $eventStaff=$club->staffDirectory($u); $eventAssignments=$club->staffAssignments($u); ?><details><summary>Event staff</summary>
<?php if (!$eventStaff): ?><p>No active staff accounts are available.</p><?php endif; foreach ($eventStaff as $person):
$assigned=(bool)array_filter($eventAssignments, static fn($row) => $row['experience_id']===$e['id'] && $row['user_id']===$person['id']); ?>
<p><?= h($person['name']) ?> · <?= h($person['email']) ?></p>
<?php startForm('staff-assignment',['experience'=>$e['id'],'staff'=>$person['id'],'assigned'=>$assigned?0:1]); button($assigned?'Remove assignment':'Assign to experience'); endforeach; ?>
</details><?php endif; ?>
<?php endif; if ($admin && $sponsorHosted): $eventHistory=$club->experienceHistory($u,$eventId); ?>
<details class="wf-invite-panel wf-event-full"><summary>Experience history</summary>
<?php if (!$eventHistory): ?><p>No review or publication activity yet.</p><?php else: ?>
<ul class="wf-experience-history"><?php foreach ($eventHistory as $entry): ?>
<li><strong><?= h(match($entry['action']) {
    'host_experience_submitted'=>'Submitted for review', 'host_experience_changes_requested'=>'Returned for changes',
    'experience_updated'=>'Draft edited', 'experience_published'=>'Published', 'experience_details_updated'=>'Published details edited',
    'experience_logistics_updated'=>'Logistics updated and in-app notices sent', default=>'Cancelled'
}) ?></strong> · <?= h(eastern($entry['created_at'])) ?> ET<?= $entry['actor']!=='' ? ' · '.h($entry['actor']) : '' ?></li>
<?php endforeach; ?></ul><?php endif; ?>
</details><?php endif; endif; ?>
<?php if ($guestTab && !$showArchive && $admin && $e['status']==='published' && time()<(int)$e['starts_at']): $members=$club->applicants($u); ?>
<?php if ($u['role']==='admin' && $e['status']==='published' && $e['method']==='free' && time() < (int)$e['deadline']): ?>
<details><summary>Issue complimentary invitation</summary><?php startForm('invite',['experience'=>$e['id']]); ?>
<label>Approved member<select name="member" required><option value="">Choose member</option>
<?php foreach ($members as $m): if ($m['access_status']==='active'): ?><option value="<?= h($m['id']) ?>"><?= h($m['name']) ?> · <?= h($m['email']) ?></option><?php endif; endforeach; ?>
</select></label><?php button('Invite'); ?></details><?php endif; ?>
<?php if ($u['role']==='admin' && $e['status']==='published' && in_array($e['method'],['free','manual'],true) && time() < (int)$e['starts_at']): ?>
<details class="wf-event-full" id="complimentary-ticket"><summary>Confirm a complimentary ticket</summary><p>Reserve one available place for an approved member. No payment is recorded.</p>
<?php startForm('complimentary-ticket',['experience'=>$e['id']]); ?>
<div class="wf-invite-fields wf-complimentary-fields">
<label>Approved member<select name="member" required><option value="">Choose member</option>
<?php foreach ($members as $m): if ($m['access_status']==='active'): ?><option value="<?= h($m['id']) ?>"><?= h($m['name']) ?> · <?= h($m['email']) ?></option><?php endif; endforeach; ?>
</select></label>
<?php if ($e['method']==='manual'): $config=$club->ticketConfiguration($u,$e['id']); $names=array_column($config['types'],'name','id'); $stages=array_column($config['stages'],'name','id'); ?>
<label>Ticket type and stage<select name="allocation" required><option value="">Choose allocation</option>
<?php foreach ($config['inventory'] as $i): if ((int)$i['quantity']>0): ?>
<option value="<?= h($i['ticket_type_id'].':'.$i['stage_id']) ?>"><?= h($names[$i['ticket_type_id']].' · '.$stages[$i['stage_id']].' ('.(int)$i['quantity'].' allocated)') ?></option>
<?php endif; endforeach; ?></select></label><?php endif; ?>
</div><?php button('Confirm complimentary ticket'); ?></details><?php endif; ?>
<?php endif; ?></article><?php endif; endif; ?></section>
<?php else: http_response_code(404); ?><section class="narrow"><h1>Page not found</h1><a href="index.php">Back to the club</a></section>
<?php endif; ?>
<?php if ($u): ?>
<?php if ($reportEvent): require dirname(__DIR__).'/src/experience-report-dialog.php'; endif; ?>
<dialog id="wf-photo-viewer" class="wf-journal-lightbox" aria-label="Photo viewer">
    <figure>
        <button type="button" data-close aria-label="Close photo" autofocus>×</button>
        <img alt="">
        <p data-photo-error hidden>Photo unavailable.</p>
        <figcaption class="wf-journal-navigation">
            <button type="button" data-slide="-1" aria-label="Previous photo">←</button>
            <span aria-live="polite"></span>
            <button type="button" data-slide="1" aria-label="Next photo">→</button>
        </figcaption>
    </figure>
</dialog>
<?php closePanel(); else: ?></main>
<footer class="wf-public-footer"><a class="brand" href="https://waterfront.vnvevents.com/"><span>The Waterfront</span><small>Mom Club</small></a><p>A VNV Events experience in South Florida.</p><nav aria-label="Support"><a href="?view=privacy">Privacy</a><a href="?view=terms">Terms</a><a href="?view=guidelines">Community guidelines</a><a href="?view=delete">Account deletion</a><a href="mailto:contact@vnvevents.com">Contact</a></nav></footer>
<?php endif; ?>
</body></html>
