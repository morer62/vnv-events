<?php
declare(strict_types=1);

function clubAccess(Club $club, string $token): array
{
    return $club->user($token) ?? throw new ClubError('Please sign in to continue.', 401);
}

function inputText(array $data, string $key): string
{
    return is_string($data[$key] ?? null) ? $data[$key] : '';
}

function noticeLabel(string $kind): string
{
    return match ($kind) {
        'access_approved' => 'Access approved',
        'rsvp_confirmed' => 'RSVP confirmed',
        'joined_waitlist' => 'Waiting list',
        'club_invitation' => 'Complimentary invitation',
        'waitlist_promoted' => 'A spot is yours',
        'experience_cancelled' => 'Experience cancelled',
        default => 'Club update',
    };
}

function clubHome(Club $club, ?array $u): array
{
    $enabled = Editorial::enabled();
    $active = ($u['status'] ?? null) === 'active';
    $member = $active && $u['role'] === 'member';
    return [
        'user' => $u ? Club::profile($u) : null,
        'categories' => Club::CATEGORIES,
        'tip' => $enabled ? Editorial::today() : null,
        'activities' => $enabled ? Editorial::activities() : [],
        'marks' => $enabled && $member ? $club->marks($u) : [],
        'experiences' => $active ? $club->experiences() : [],
        'reservations' => $member ? $club->myExperiences($u) : [],
        'notices' => $member ? $club->notices($u) : [],
    ];
}

function clubAction(Club $club, string $action, array $data, string $token): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'local';
    $club->rate('write-ip', $ip, 120, 300);
    $mailMessage = 'If eligible, you will receive an email with the next step.';
    if (in_array($action, ['signup', 'resend', 'forgot', 'login', 'verify', 'reset'], true)) {
        $club->rate('auth-ip', $ip, 24, 900);
        $data = array_filter($data, 'is_scalar');
    }
    switch ($action) {
        case 'signup': $club->signup($data); return ['message' => $mailMessage];
        case 'resend':
        case 'forgot': $club->recovery($data, $action === 'resend'); return ['message' => $mailMessage];
        case 'verify':
        case 'reset':
            $club->confirm($data, $action === 'verify');
            return ['message' => $action === 'verify' ? 'Email verified. You can now sign in.' : 'Password updated. Please sign in again.'];
        case 'login': return $club->login($data);
        case 'logout': $club->logout($token); return ['message'=>'Signed out.'];
    }
    $u = clubAccess($club, $token);
    switch ($action) {
        case 'profile':
            return ['user' => $club->updateProfile($u, ['name' => inputText($data, 'name')]), 'message' => 'Profile saved.'];
        case 'delete':
            $club->rate('deletion-user', $u['id'], 5, 900);
            if (($data['confirm'] ?? null) !== true && ($data['confirm'] ?? null) !== '1') throw new ClubError('Please confirm permanent deletion.');
            $club->deleteAccount($u, inputText($data, 'password'));
            return ['message'=>'Your Waterfront account has been deleted.'];
        case 'reserve':
            $state = $club->reserve($u, inputText($data, 'experience'));
            return ['status'=>$state, 'message'=>$state === 'confirmed' ? 'Your RSVP is confirmed.' : 'You are on the waiting list.'];
        case 'cancel-rsvp':
            $club->cancel($u, inputText($data, 'experience'));
            return ['message' => 'Reservation cancelled.'];
        case 'invite':
            $club->invite($u, inputText($data, 'member'), inputText($data, 'experience'));
            return ['message' => 'Complimentary invitation issued.'];
        case 'read-notices':
            $club->readNotices($u);
            return ['message' => 'Notifications marked as read.'];
        case 'mark':
            if (!Editorial::enabled()) throw new ClubError('Editorial activity is not available.', 404);
            $club->mark($u, inputText($data, 'item'), in_array($data['checked'] ?? null, ['1', true], true));
            return ['message'=>'Saved.'];
        case 'new-experience':
            $club->newExperience($u, array_filter($data, 'is_scalar'));
            return ['message'=>'Draft created.'];
        case 'publish-experience':
        case 'cancel-experience':
            $club->publishExperience($u, inputText($data, 'experience'), $action === 'publish-experience');
            return ['message'=>$action === 'publish-experience' ? 'Experience published.' : 'Experience cancelled.'];
        case 'member-status':
            $club->setMember($u, inputText($data, 'member'), inputText($data, 'status'));
            return ['message'=>'Member status updated.'];
        case 'check-in':
            $club->checkIn($u, inputText($data, 'experience'), inputText($data, 'reservation'));
            return ['message'=>'Arrival recorded.'];
        default: throw new ClubError('Unknown action.', 404);
    }
}
