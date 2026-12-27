<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/actions.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
try {
    if (str_starts_with(storefrontUrl(), 'https://') && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
        throw new ClubError('HTTPS is required.', 400);
    }
    $method = $_SERVER['REQUEST_METHOD'];
    $action = inputText($_GET, 'action');
    if (in_array($action,['annual-card-prepare','annual-card-confirm','annual-membership-checkout','membership-phone-payment',
        'ticket-card-prepare','ticket-card-confirm','publish-paid-experience',
        'card-confirm','subscription-card-prepare','subscription-card-confirm',
        'membership-renew-manual','membership-renewal-request','membership-offer-sign','subscription-start','subscription-manage','subscription-cancel','card-add','card-change'],true)) {
        throw new ClubError('This section is unavailable.',403);
    }
    // Some cPanel PHP handlers do not forward the standard Authorization header.
    // Keep the bearer token in an HTTP header (never a URL, cookie or request body).
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($header === '') $header = (string) ($_SERVER['HTTP_X_WATERFRONT_SESSION'] ?? '');
    $authorized = preg_match('/\ABearer ([a-f0-9]{64})\z/i', $header, $m) === 1;
    $token = $authorized ? $m[1] : '';
    $body = null;
    if ($method === 'POST' && $action !== 'photo-upload') {
        if (!str_starts_with(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) throw new ClubError('Use application/json.', 415);
        $input = file_get_contents('php://input', false, null, 0, 20001);
        if ($input === false || strlen($input) > 20000) throw new ClubError('Request too large.', 413);
        $body = json_decode($input, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($body)) throw new ClubError('Expected a JSON object.', 400);
    }
    $login = $action === 'login' ? ($body['email'] ?? null) : null;
    if (PlayReview::isEmail($login) && $header !== '') throw new ClubError('Sign out first.', 403);
    PlayReview::select($token, $login);
    $club = new Club(connectClub(), sendClubLink(...));
    if ($method === 'GET' && $action === 'session') {
        $data = ['user'=>Club::profile(clubAccess($club, $token))];
    } elseif ($method === 'GET' && $action === 'home') {
        $data = clubHome($club, $header === '' ? null : clubAccess($club, $token));
        $data['membership_offers']=[];
        $data['membership_requests']=array_values(array_filter($data['membership_requests'],static fn(array $request):bool=>$request['kind']!=='renewal'));
        if (!$data['user']) $data['counties'] = $club->serviceArea()->enabled();
    } elseif ($method === 'GET' && $action === 'operations') {
        $data = clubOperations($club, clubAccess($club, $token));
    } elseif ($method === 'GET' && $action === 'members') {
        $data = ['members' => $club->applicants(clubAccess($club, $token), inputText($_GET, 'q'))];
    } elseif ($method === 'GET' && $action === 'roster') {
        $data = ['attendees' => $club->roster(clubAccess($club, $token), inputText($_GET, 'experience'))];
    } elseif ($method === 'GET' && $action === 'gallery') {
        $data = $club->community()->gallery(clubAccess($club,$token),inputText($_GET,'experience'));
    } elseif ($method === 'GET' && $action === 'photo') {
        outputClubPhoto($club->community(),clubAccess($club,$token),inputText($_GET,'photo_id'));
    } elseif ($method === 'POST' && $action === 'photo-upload') {
        if (!str_starts_with(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data')) throw new ClubError('Use multipart/form-data.',415);
        $data = clubAction($club,$action,$_POST,$token,$_FILES);
    } elseif ($method === 'POST') {
        $data = clubAction($club, $action, $body, $token);
    } else {
        throw new ClubError('Route not found.', 404);
    }
    echo json_encode($data, JSON_THROW_ON_ERROR);
} catch (ClubError | JsonException $e) {
    http_response_code($e instanceof ClubError ? $e->status : 400);
    echo json_encode(['message' => $e instanceof ClubError ? $e->getMessage() : 'Invalid JSON.']);
} catch (Throwable $e) {
    error_log('Waterfront API request failed: ' . get_class($e));
    http_response_code(503);
    echo '{"message":"The club is temporarily unavailable."}';
}
