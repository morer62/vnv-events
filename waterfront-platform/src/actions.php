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

function isChecked(array $data, string $key): bool
{
    return in_array($data[$key] ?? null, ['1',true], true);
}

function postedPhoto(array $files): string
{
    $photo = $files['photo'] ?? [];
    $path = $photo['tmp_name'] ?? null;
    $size = $photo['size'] ?? null;
    if (($photo['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_int($size) || !is_uploaded_file($path)) {
        throw new ClubError('Choose an image to upload.');
    }
    if ($size > 6 * 1024 * 1024) throw new ClubError('Choose an image smaller than 6 MB.',413);
    $bytes = file_get_contents($path,false,null,0,6 * 1024 * 1024 + 1);
    if ($bytes === false) throw new ClubError('That image could not be opened.');
    return $bytes;
}

function postedExperienceMedia(array $data,array $files): array
{
    $media=['remove'=>$data['remove_experience_photo'] ?? [],'gallery'=>[]];
    $cover=$files['experience_cover'] ?? [];
    $gallery=$files['experience_gallery'] ?? [];
    $batch=[];
    if (($cover['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) $batch['cover']=$cover;
    $errors=$gallery['error'] ?? [];
    if (!is_array($errors) || count($errors)>Club::GALLERY_LIMIT) throw new ClubError('Choose up to ten gallery photos.');
    foreach ($errors as $index=>$error) {
        if ($error===UPLOAD_ERR_NO_FILE) continue;
        $batch[]=['error'=>$error, 'tmp_name'=>$gallery['tmp_name'][$index] ?? null, 'size'=>$gallery['size'][$index] ?? null];
    }
    if (array_sum(array_column($batch,'size'))>6*1024*1024) {
        throw new ClubError('Upload up to 6 MB at a time. Save and edit again to add more photos.',413);
    }
    foreach ($batch as $kind=>$photo) {
        if (in_array($photo['error'] ?? null,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)) {
            throw new ClubError('Choose a smaller photo and try again.',413);
        }
        $bytes=postedPhoto(['photo'=>$photo]);
        if ($kind==='cover') $media['cover']=$bytes;
        else $media['gallery'][]=$bytes;
    }
    return $media;
}

function postedSignature(array $files): ?string
{
    $image = $files['signature_image'] ?? [];
    if (($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $path = $image['tmp_name'] ?? null;
    $size = $image['size'] ?? null;
    if (($image['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_int($size)
        || $size > 1024 * 1024 || !is_uploaded_file($path)) {
        throw new ClubError('Choose a PNG or JPEG signature image smaller than 1 MB.', 413);
    }
    $bytes = file_get_contents($path, false, null, 0, 1024 * 1024 + 1);
    if ($bytes === false) throw new ClubError('The signature image could not be read.');
    return $bytes;
}

function outputClubPhoto(Community $community, array $user, string $id): never
{
    $bytes = $community->image($user,$id);
    header('Content-Type: image/jpeg');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Cache-Control: private, no-store');
    echo $bytes;
    exit;
}

function noticeLabel(string $kind): string
{
    return match ($kind) {
        'access_approved' => 'Access approved',
        'rsvp_confirmed' => 'RSVP confirmed',
        'organizer_attendance_confirmed' => 'Attendance confirmed by the organizer',
        'host_invitation' => 'Invitation from an organizer',
        'host_payment_reported' => 'A guest reported payment',
        'sponsor_event' => 'New experience from a connection',
        'host_payment_verified' => 'External payment verified by the organizer',
        'host_photo' => 'Your organizer shared a new photo',
        'organizer_experience_cancelled' => 'Experience cancelled. Contact the organizer about any payment.',
        'joined_waitlist' => 'Waiting list',
        'club_invitation' => 'Complimentary invitation',
        'waitlist_promoted' => 'A spot is yours',
        'experience_cancelled' => 'Experience cancelled',
        'experience_updated' => 'Experience details changed',
        'experience_changes_requested' => 'Waterfront requested changes',
        'experience_published' => 'Your experience was published',
        'photo_tag' => 'Photo tag request',
        'connection_request' => 'Connection request',
        'connection_accepted' => 'Connection accepted',
        default => 'Club update',
    };
}

function clubHome(Club $club, ?array $u, bool $webDiscovery=false): array
{
    $enabled = Editorial::enabled();
    $active = ($u['status'] ?? null) === 'active';
    $member = $active && $u['role'] === 'member';
    $preview = $webDiscovery && $u && $club->billing()->discoveryPreview($u);
    $community = $member || ($preview && $club->paidPreview($u)) ? $club->community() : null;
    $profileOwner = ($u['role'] ?? '') === 'member' && !empty($u['verified_at']) && in_array($u['status'], ['pending','active'], true);
    $reviewHost=$webDiscovery && $profileOwner && $club->sponsors()->canReviewHosted($u);
    return [
        'user' => $u ? Club::profile($u) : null,
        'categories' => Club::CATEGORIES,
        'tip' => $enabled ? Editorial::today() : null,
        'activities' => $enabled ? Editorial::activities() : [],
        'marks' => $enabled && $member ? $club->marks($u) : [],
        'discovery_preview' => $preview,
        'experiences' => $preview || $member || ($active && $u['role'] === 'admin') ? $club->experiences($member && $club->memberAccess()->active($u['id']),$u['id'],showCover:$preview) : [],
        'external_tickets' => $member ? $club->externalTickets($u) : [],
        'calendar_plans' => $member || $preview ? $club->calendarPlans($u) : [],
        'reservations' => $member ? $club->myExperiences($u) : [],
        'notices' => $member ? $club->notices($u) : [],
        'community_enabled' => Community::enabled(),
        'member_profile' => $profileOwner ? $club->community()->profile($u) : null,
        'galleries' => $member && Community::enabled() ? $community->galleries($u) : [],
        'blocked_members' => $community ? $community->blockedMembers($u) : [],
        'connections' => $community && Community::connectionsEnabled() ? $community->connections($u) : null,
        'sponsor_profile' => ($u['role'] ?? '') === 'member' && !empty($u['verified_at']) ? $club->sponsors()->profile($u) : null,
        'sponsor_active' => $member ? $club->sponsors()->active($u) : false,
        'sponsor_review' => $reviewHost,
        'host_crm' => ($member || ($reviewHost && $preview)) && $club->hostCrm()->available($u),
        'host_invitations' => $member ? $club->hostInvitations($u) : [],
        'access_term' => ($u['role'] ?? '') === 'member' ? $club->memberAccess()->term($u['id']) : null,
        'sponsor_term' => ($u['role'] ?? '') === 'member' ? $club->memberAccess()->term($u['id'],true) : null,
        'sponsor_directory' => ($member && $club->memberAccess()->active($u['id'])) || ($preview && $club->paidPreview($u)) ? $club->sponsors()->directory($u) : [],
        'member_region' => $profileOwner ? $club->memberRegion($u) : null,
        'partner_categories' => $member ? $club->partners()->publicDirectory($u) : [],
        'membership_requests' => ($u['role'] ?? '') === 'member' ? $club->membership()->memberRequests($u) : [],
        'membership_offers' => MembershipRequests::enabled() && ($u['role'] ?? '') === 'member' ? $club->membershipOffers()->forMember($u) : [],
        'membership_term' => MembershipRequests::enabled() && ($u['role'] ?? '') === 'member' ? $club->membership()->latestTerm($u) : null,
    ];
}

function clubOperations(Club $club, array $user): array
{
    $club->staffOnly($user);
    return [
        'overview' => $user['role'] === 'admin' ? $club->overview($user) : null,
        'experiences' => $club->staffEvents($user),
        'archived_experiences' => $user['role'] === 'admin' ? $club->archivedEvents($user) : [],
        'staff' => $user['role'] === 'admin' ? $club->staffDirectory($user) : [],
        'assignments' => $user['role'] === 'admin' ? $club->staffAssignments($user) : [],
        'capacities' => $user['role'] === 'admin' ? $club->capacities($user) : null,
        'partners' => $user['role'] === 'admin' ? $club->partners()->adminDirectory($user) : [],
        'membership_queue' => $club->membership()->queue($user),
    ];
}

function clubAction(Club $club, string $action, array $data, string $token, array $files = []): array
{
    PlayReview::guard($action, $data);
    if ($action==='signup' && $club->user($token)) {
        throw new ClubError('You’re already signed in. Sign out before creating another account.',409);
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'local';
    $club->rate('write-ip', $ip, 120, 300);
    $mailMessage = 'If eligible, you will receive an email with the next step.';
    if (in_array($action, ['signup', 'resend', 'forgot', 'login', 'verify', 'reset', 'confirm-email', 'activate-admin', 'activate-staff','activate-member'], true)) {
        $club->rate('auth-ip', $ip, 24, 900);
        $data = array_filter($data, 'is_scalar');
    }
    switch ($action) {
        case 'signup':
            throw new ClubError('Complete your registration at waterfront.vnvevents.com to confirm your area and interests.');
        case 'resend':
        case 'forgot': $club->recovery($data, $action === 'resend'); return ['message' => $mailMessage];
        case 'verify':
        case 'reset':
            $club->confirm($data, $action === 'verify');
            return ['message' => $action === 'verify' ? 'Email verified. You can now sign in.' : 'Password updated. Please sign in again.'];
        case 'confirm-email':
            $club->confirmEmailChange(inputText($data,'token'),inputText($data,'email'));
            return ['message'=>'Email updated. Sign in with your new email address.'];
        case 'activate-admin': $club->activateAdmin($data); return ['message' => 'Administrator access activated. You can now sign in.'];
        case 'activate-staff': $club->activateOperator($data, 'staff'); return ['message' => 'Team access activated. You can now sign in.'];
        case 'activate-member': $club->activateMemberAccount($data); return ['message' => 'Account confirmed. Sign in to complete your membership application.'];
        case 'login': return $club->login($data);
        case 'logout': $club->logout($token); return ['message'=>'Signed out.'];
    }
    $u = clubAccess($club, $token);
    switch ($action) {
        case 'ticket-card-prepare':
        case 'ticket-card-confirm':
            try {
                return $action==='ticket-card-prepare' ? $club->ticketSales()->prepare($u,$data)
                    : $club->ticketSales()->confirm($u,inputText($data,'reference'));
            } catch (\Stripe\Exception\ApiErrorException $error) {
                error_log('Waterfront ticket payment failed ('.get_class($error).').');
                throw new ClubError('Please check your ticket status before trying again.',503);
            }
        case 'club-event-message':
            $club->sendEventMessage($u,inputText($data,'experience'),inputText($data,'member'),inputText($data,'body'));
            return ['message'=>'Message sent.'];
        case 'website-interest-transition':
            $tab = $club->websiteRequests()->transition($u, inputText($data,'request'), inputText($data,'transition'));
            return ['message'=>'Website request updated.', 'request_tab'=>$tab];
        case 'operator-invite':
            $club->inviteOperator($u, inputText($data, 'email'), inputText($data, 'name'), inputText($data, 'role'));
            return ['message'=>'Invitation sent. The recipient sets their own password.'];
        case 'member-invite':
            $club->inviteMember($u,$data);
            return ['message'=>'Invitation sent. No payment or club access has been activated.'];
        case 'member-invite-resend':
            $club->resendMemberInvite($u,inputText($data,'member'));
            return ['message'=>'Invitation resent. The previous link is no longer valid.'];
        case 'change-password':
            $club->changePassword($u,inputText($data,'current_password'),inputText($data,'new_password'),inputText($data,'confirm_password'));
            return ['message'=>'Password updated. Sign in again on each device.'];
        case 'change-email':
            $club->requestEmailChange($u,inputText($data,'current_password'),inputText($data,'email'));
            return ['message'=>'We sent a link to your new email address. Confirm it within one hour. Until then, use your current email to sign in.'];
        case 'profile':
            return ['user' => $club->updateProfile($u, ['name' => inputText($data, 'name')]), 'message' => 'Profile saved.'];
        case 'member-profile':
            if (MemberProfiles::enabled() && isChecked($data,'community_profile')) {
                $club->memberProfiles()->save($u,inputText($data,'bio'),inputText($data,'area'),isChecked($data,'tag_opt_in'),$data);
            } else $club->community()->saveProfile($u,inputText($data,'bio'),inputText($data,'area'),isChecked($data,'tag_opt_in'));
            return ['message'=>'Profile saved.'];
        case 'photo-tag-preference':
            $club->community()->saveTagPreference($u,isChecked($data,'tag_opt_in'));
            return ['message'=>'Photo tag preference saved.'];
        case 'profile-image-save':
            $club->memberProfiles()->upload($u,MemberProfiles::slot(inputText($data,'slot')),postedPhoto($files));
            return ['message'=>'Profile photo saved.'];
        case 'profile-avatar-sharing':
            $club->memberProfiles()->shareAvatar($u,isChecked($data,'shared'));
            return ['message'=>'Profile photo visibility saved.'];
        case 'profile-image-remove':
            $club->memberProfiles()->remove($u,MemberProfiles::slot(inputText($data,'slot')));
            return ['message'=>'Profile photo removed.'];
        case 'host-question':
            $host=$club->memberChat()->askHost($u,inputText($data,'experience'),inputText($data,'question'));
            return ['message'=>'Question sent to the host.','host'=>$host];
        case 'chat-send':
            $club->memberChat()->send($u,inputText($data,'member'),inputText($data,'message'),inputText($data,'photo_id'),inputText($data,'experience'));
            return ['message'=>'Message sent.'];
        case 'chat-read':
            $club->memberChat()->markRead($u,inputText($data,'member'),inputText($data,'latest'));
            return ['message'=>'Messages marked as read.'];
        case 'sponsor-profile-save':
            if ($u['status']==='pending' && $club->sponsors()->details($u,$u['id'])) {
                throw new ClubError('Edit your application in Profile & Membership.',409);
            }
            if (isset($data['business_address'])) {
                $image=($files['photo']['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE ? null : postedPhoto($files);
                $club->sponsors()->saveOrganization($u,$data,$image,false);
                return ['message'=>'Organization details saved.'];
            }
            $updated = $club->sponsors()->save($u,$data);
            return ['message'=>$updated ? 'Sponsor profile sent for review.' : 'No changes were made to your sponsor profile.'];
        case 'sponsor-profile-review':
            $club->sponsors()->review($u,inputText($data,'member'),isChecked($data,'approve'));
            return ['message'=>'Sponsor profile review saved. Level 1 can now grant courtesy access for an approved profile.'];
        case 'courtesy-term-grant':
            $club->grantCourtesyTerm($u,inputText($data,'member'),inputText($data,'program'),inputText($data,'valid_through'),inputText($data,'reason'),
                isChecked($data,'review_sponsor'),isChecked($data,'vendor_verified'));
            return ['message'=>'Complimentary access recorded. No payment or agreement was created.'];
        case 'member-county':
            $club->setCounty($u,inputText($data,'member'),inputText($data,'county'));
            return ['message'=>'Member county saved.'];
        case 'capacity-update':
            $club->setCapacity($u,inputText($data,'scope'),(int)inputText($data,'limit'));
            return ['message'=>'Club capacity saved.'];
        case 'partner-category-save':
            $club->partners()->saveCategory($u,$data);
            return ['message'=>'Partner category saved.'];
        case 'partner-save':
            $preparedLogo=null;
            if (($files['logo']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                $logo=$files['logo'];
                if (($logo['error'] ?? null)!==UPLOAD_ERR_OK || !is_uploaded_file((string)($logo['tmp_name'] ?? ''))
                    || (int)($logo['size'] ?? 0)>2*1024*1024) throw new ClubError('Choose a logo smaller than 2 MB.',413);
                $bytes=file_get_contents($logo['tmp_name'],false,null,0,2*1024*1024+1);
                if ($bytes===false) throw new ClubError('The logo could not be opened.');
                $preparedLogo=Partners::prepareLogo($bytes);
            }
            $partner=$club->partners()->savePartner($u,$data);
            if ($preparedLogo!==null) $club->partners()->saveLogo($u,$partner,$preparedLogo);
            return ['partner'=>$partner,'message'=>'Partner saved.'];
        case 'partner-code-issue':
            $club->partners()->issueCode($u,inputText($data,'partner'));
            return ['message'=>'Your private benefit code is ready below. Show it when you use the offer.'];
        case 'partner-code-redeem':
            $club->partners()->redeemCode($u,inputText($data,'code'));
            return ['message'=>'Benefit code marked as used.'];
        case 'crm-option-save':
            $club->crm()->saveOption($u,$data);
            return ['message'=>'CRM '.inputText($data,'type').' saved.'];
        case 'crm-lead-save':
            return ['lead'=>$club->crm()->saveLead($u,$data),'message'=>'CRM lead saved.'];
        case 'crm-lead-archive':
            $club->crm()->archive($u,inputText($data,'lead'),isChecked($data,'archived'));
            return ['message'=>isChecked($data,'archived')?'Lead archived.':'Lead restored.'];
        case 'community-location':
            $club->communityMap()->save($u,inputText($data,'city'));
            return ['message'=>'Your community map preference has been saved.'];
        case 'profile-link':
            $club->memberProfiles()->shareLink($u,isChecked($data,'enabled'));
            return ['message'=>'Club profile link updated.'];
        case 'connection-visibility':
            $club->community()->setConnectionVisibility($u,isChecked($data,'enabled'));
            return ['message'=>'Connection preference saved.'];
        case 'connection-request':
            $club->community()->requestConnection($u,inputText($data,'member'),false,isChecked($data,'enable_connections'));
            return ['message'=>'Private connection request sent.'];
        case 'connection-response':
            $club->community()->respondConnection($u,inputText($data,'member'),isChecked($data,'accept'));
            return ['message'=>isChecked($data,'accept')?'Connection accepted.':'Request declined.'];
        case 'connection-remove':
            $club->community()->removeConnection($u,inputText($data,'member'),isChecked($data,'cancel_only'));
            return ['message'=>'Connection removed.'];
        case 'connection-block':
            $club->community()->blockMember($u,inputText($data,'member'));
            return ['message'=>'Member blocked.'];
        case 'gallery-toggle':
            $club->community()->setGallery($u,inputText($data,'experience'),isChecked($data,'enabled'));
            return ['message'=>isChecked($data,'enabled')?'Private gallery opened.':'Private gallery closed.'];
        case 'photo-upload':
            $id = $club->community()->upload($u,inputText($data,'experience'),postedPhoto($files),isChecked($data,'photo_consent'),
                isChecked($data,'share_on_profile'),inputText($data,'caption'));
            return ['id'=>$id,'message'=>'Photo submitted for review.'];
        case 'photo-remove':
            $club->community()->removeOwn($u,inputText($data,'photo_id'));
            return ['message'=>'Photo removed.'];
        case 'photo-tag':
            $club->community()->tag($u,inputText($data,'photo_id'),inputText($data,'recipient'));
            return ['message'=>'Tag request saved. It is visible only after acceptance.'];
        case 'tag-response':
            $club->community()->tagResponse($u,inputText($data,'photo_id'),isChecked($data,'accept'));
            return ['message'=>isChecked($data,'accept')?'Tag accepted.':'Tag declined or removed.'];
        case 'photo-report':
        case 'member-report':
            $club->community()->report($u,inputText($data,'photo_id'),inputText($data,'reason'),$action==='member-report');
            return ['message'=>'Report sent privately to club staff.'];
        case 'photo-block':
            $club->community()->blockUploader($u,inputText($data,'photo_id'));
            return ['message'=>'Member blocked. Their photos and tags are hidden.'];
        case 'unblock-member':
            $club->community()->unblock($u,inputText($data,'member'));
            return ['message'=>'Member unblocked.'];
        case 'photo-moderate':
            $club->community()->moderate($u,inputText($data,'photo_id'),inputText($data,'decision'));
            return ['message'=>'Photo review saved.'];
        case 'delete':
            $club->rate('deletion-user', $u['id'], 5, 900);
            if (($data['confirm'] ?? null) !== true && ($data['confirm'] ?? null) !== '1') throw new ClubError('Please confirm permanent deletion.');
            $club->deleteAccount($u, inputText($data, 'password'), isChecked($data,'retain_records'));
            return ['message'=>'Your Waterfront account has been deleted.'];
        case 'reserve':
            $state = $club->reserve($u, inputText($data, 'experience'));
            return ['status'=>$state, 'message'=>$state === 'confirmed' ? 'Your RSVP is confirmed.' : 'You are on the waiting list.'];
        case 'host-contact-save':
            $club->hostCrm()->save($u,$data);
            return ['message'=>'Guest contact saved.'];
        case 'host-contact-remove':
            $club->hostCrm()->remove($u,inputText($data,'contact'));
            return ['message'=>'Guest contact removed.'];
        case 'invite-previous-guests':
            $targets=$data['guests'] ?? [];
            $count=$club->inviteGuests($u,inputText($data,'experience'),inputText($data,'source'),is_array($targets)?$targets:[]);
            return ['message'=>$count===1?'Invitation sent in the club.':$count.' invitations sent in the club.'];
        case 'report-external-payment':
        case 'request-organizer-confirmation':
            $paid=$action==='report-external-payment';
            $state=$club->requestOrganizerConfirmation($u,inputText($data,'experience'),$paid);
            if ($paid && $state==='requested') return ['status'=>$state,'message'=>'Payment reported. The organizer will verify it before confirming your place.'];
            return ['status'=>$state,'message'=>$state==='confirmed'?'The organizer already confirmed your place.':'Request sent. Your place is not confirmed yet.'];
        case 'verify-organizer-payment':
            $club->confirmOrganizerGuest($u,inputText($data,'experience'),inputText($data,'reservation'),true);
            return ['message'=>'External payment verified. Guest confirmed.'];
        case 'confirm-organizer-guest':
            $club->confirmOrganizerGuest($u,inputText($data,'experience'),inputText($data,'reservation'));
            return ['message'=>'Attendance confirmed. No payment was recorded.'];
        case 'cancel-rsvp':
            $club->cancel($u, inputText($data, 'experience'));
            return ['message' => 'Reservation cancelled.'];
        case 'invite':
            $club->invite($u, inputText($data, 'member'), inputText($data, 'experience'));
            return ['message' => 'Complimentary invitation issued.'];
        case 'complimentary-ticket':
            $club->grantComplimentaryTicket($u, inputText($data, 'member'), inputText($data, 'experience'), inputText($data,'allocation'));
            return ['message' => 'Complimentary ticket confirmed and recorded for the member.'];
        case 'read-notices':
            $club->readNotices($u);
            return ['message' => 'Notifications marked as read.'];
        case 'mark':
            if (!Editorial::enabled()) throw new ClubError('Editorial activity is not available.', 404);
            $club->mark($u, inputText($data, 'item'), in_array($data['checked'] ?? null, ['1', true], true));
            return ['message'=>'Saved.'];
        case 'experience-report-dismiss':
            $club->dismissExperiencePrompt($u,inputText($data,'experience'));
            return [];
        case 'experience-report':
            $club->submitExperienceReport($u,inputText($data,'experience'),inputText($data,'response'),inputText($data,'message'));
            return ['message'=>'Thank you for sharing this privately with the Waterfront team.'];
        case 'experience-case':
            $club->changeExperienceCase($u,inputText($data,'report'),inputText($data,'from'),inputText($data,'to'));
            return ['message'=>inputText($data,'to')==='open'?'Case opened.':'Case closed.'];
        case 'experience-calendar':
            if (!in_array($data['checked'] ?? null,['1','0'],true)) throw new ClubError('Choose whether to add or remove this date.');
            $club->setCalendarPlan($u,inputText($data,'experience'),isChecked($data,'checked'));
            return ['message'=>isChecked($data,'checked') ? 'Added to your calendar. Save your spot separately if registration is required.' : 'Removed from your calendar.'];
        case 'experience-interest':
            $club->interest($u, inputText($data,'experience'), isChecked($data,'checked'));
            return ['message'=>isChecked($data,'checked') ? 'Saved to your interests. No place has been reserved.' : 'Removed from your interests.'];
        case 'external-ticket':
            if (!in_array($data['checked'] ?? null,['1','0',true,false],true)) throw new ClubError('Choose whether to save or remove your ticket note.');
            $club->setExternalTicket($u,inputText($data,'experience'),isChecked($data,'checked'));
            return ['message'=>isChecked($data,'checked')
                ? 'Added to your calendar. Keep your ticket from the organizer. This note is private and does not confirm admission.'
                : 'Your ticket note was removed. This does not cancel any purchase.'];
        case 'new-experience':
            return ['message'=>'Draft created.','experience'=>$club->newExperience($u,array_filter($data,'is_scalar'),postedExperienceMedia($data,$files))];
        case 'host-experience-save':
            $id = $club->saveHostedExperience($u,array_filter($data,'is_scalar'),inputText($data,'experience'),postedExperienceMedia($data,$files));
            if ($u['status']==='pending') return ['message'=>'Experience saved. Your proposal stays private until the club approves it.','experience'=>$id];
            return ['message'=>'Draft saved. Send it to Waterfront when it is ready for review.','experience'=>$id];
        case 'host-experience-submit':
            $id = inputText($data,'experience');
            $club->submitHostedExperience($u,$id);
            return ['message'=>'Proposal sent for review. It is not published yet.','experience'=>$id];
        case 'host-experience-return':
            $id = inputText($data,'experience');
            $club->returnHostedExperience($u,$id,inputText($data,'reason'));
            return ['message'=>'The host can now make the requested changes and resubmit.','experience'=>$id];
        case 'ticket-draft-configure':
            $club->saveTicketConfiguration($u,inputText($data,'experience'),inputText($data,'kind'),$data);
            return ['message'=>'Ticket draft saved.'];
        case 'update-experience':
            $club->updateExperience($u, inputText($data, 'experience'), array_filter($data, 'is_scalar'),postedExperienceMedia($data,$files));
            return ['message'=>'Draft updated.'];
        case 'update-published-host-experience':
            $updated=$club->updatePublishedHostedExperience($u,inputText($data,'experience'),array_filter($data,'is_scalar'),postedExperienceMedia($data,$files));
            return ['message'=>$updated?'Published experience updated.':'No changes to save.'];
        case 'duplicate-experience':
            $id = $club->duplicateExperience($u, inputText($data, 'experience'));
            return ['message'=>'A separate draft was created. Review its dates before publishing.', 'experience'=>$id];
        case 'archive-experience':
        case 'restore-experience':
            $archive = $action === 'archive-experience';
            $club->archiveExperience($u, inputText($data, 'experience'), $archive);
            return ['message'=>$archive ? 'Experience moved to the archive.' : 'Experience restored to the active list.'];
        case 'staff-assignment':
            $club->assignStaff($u, inputText($data, 'experience'), inputText($data, 'staff'), isChecked($data, 'assigned'));
            return ['message' => isChecked($data, 'assigned') ? 'Staff member assigned.' : 'Staff member unassigned.'];
        case 'publish-experience':
        case 'publish-manual-experience':
        case 'publish-paid-experience':
        case 'publish-organizer-experience':
        case 'cancel-experience':
            $club->publishExperience($u, inputText($data, 'experience'), $action !== 'cancel-experience', $action === 'publish-manual-experience',
                $action==='publish-organizer-experience'?inputText($data,'organizer_revision'):null,$action==='publish-paid-experience');
            return ['message'=>match($action) {
                'publish-manual-experience'=>'Experience published for complimentary admissions only.',
                'publish-paid-experience'=>'Club experience published with online ticket sales.',
                'publish-experience'=>'Experience published.',
                'publish-organizer-experience'=>'Experience published with organizer registration.',
                default=>'Experience cancelled.',
            }];
        case 'member-status':
            $club->setMember($u, inputText($data, 'member'), inputText($data, 'status'));
            return ['message'=>'Member status updated.'];
        case 'member-restore':
            $club->restoreSuspendedMember($u,inputText($data,'member'));
            return ['message'=>'Member restored. A new membership review may be required before event access.'];
        case 'operator-status':
            $club->setOperatorStatus($u,inputText($data,'operator'),inputText($data,'status'));
            return ['message'=>'Team access updated. Event assignments must be reviewed after a suspension.'];
        case 'user-rename':
            // Legacy mobile callers may still submit a name-only update.
            $club->renameUser($u,inputText($data,'user'),inputText($data,'name'));
            return ['message'=>'User name updated.'];
        case 'user-contact-save':
            $club->updateManagedAccount($u,inputText($data,'user'),$data);
            return ['message'=>'Account details saved.'];
        case 'card-add':
            if (!isChecked($data,'save_card')) throw new ClubError('Confirm that you want to save this card.');
            $result=$club->paymentMethods()->add($u,isChecked($data,'renewal_consent'),isChecked($data,'phone_consent'));
            return $result['status']==='confirmed' ? $club->paymentMethods()->confirm($u,$result['setup']) : $result;
        case 'card-confirm':
            return $club->paymentMethods()->confirm($u,inputText($data,'setup'));
        case 'card-change':
            $change=inputText($data,'change');
            if ($change==='authorize' && !isChecked($data,'renewal_consent')) throw new ClubError('Authorize this card for renewals first.');
            if ($change==='authorize-phone' && !isChecked($data,'phone_consent')) throw new ClubError('Confirm permission for phone payments.');
            $club->paymentMethods()->change($u,inputText($data,'method'),$change);
            return ['message'=>match($change) {
                'default'=>'Default card updated.', 'remove'=>'Card removed.',
                'authorize'=>'Renewal authorization enabled.', 'revoke'=>'Renewal authorization revoked.',
                'authorize-phone'=>'Phone payments authorized.', 'revoke-phone'=>'Phone payment authorization revoked.',
            }];
        case 'subscription-start':
            return ['billing_url'=>$club->subscriptions()->start($u,inputText($data,'interval'),
                inputText($data,'price'),inputText($data,'due'),isChecked($data,'automatic_renewal'))];
        case 'subscription-manage':
            return ['billing_url'=>$club->subscriptions()->manage($u)];
        case 'subscription-card-prepare':
        case 'subscription-card-confirm':
            return $club->subscriptions()->cardSetup($u,inputText($data,'enrollment'),$action==='subscription-card-confirm');
        case 'subscription-cancel':
            $club->subscriptions()->cancel($u);
            return ['message'=>'Automatic renewal is off. Your current paid membership remains valid through its end date.'];
        case 'membership-renew-manual':
            $club->billing()->manualRenewal($u,inputText($data,'member'),inputText($data,'environment'),inputText($data,'due'));
            return ['message'=>'Choose your plan and payment method to complete the renewal.'];
        case 'membership-renewal-request':
            $club->membership()->requestRenewal($u);
            return ['message'=>'Your renewal request is ready for the club team to review. No payment has been taken.'];
        case 'membership-path-save':
            $club->billing()->profile($u,inputText($data,'program'),isChecked($data,'change_requested'));
            return ['message'=>'Your profile type has been saved.'];
        case 'annual-membership-request':
            $club->billing()->request($u,$data);
            return ['message'=>'Membership request received. No payment was taken.'];
        case 'application-organization-save':
            $club->billing()->request($u,$data,true);
            return ['message'=>'Your organization details have been updated.'];
        case 'application-sponsor-save':
            $image=($files['photo']['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE ? null : postedPhoto($files);
            $club->sponsors()->saveOrganization($u,$data,$image);
            return ['message'=>'Organization saved.'];
        case 'application-sponsor-preferences':
            $club->sponsors()->savePreferences($u,$data);
            return ['message'=>'Categories and social profiles saved.'];
        case 'application-sponsor-submit':
            $club->billing()->submitSponsor($u);
            return ['message'=>'Sponsor application received. No payment was taken.'];
        case 'sponsor-service-save':
        case 'sponsor-service-remove':
            $remove=$action==='sponsor-service-remove';
            $image=$remove || ($files['photo']['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE ? null : postedPhoto($files);
            $club->sponsors()->saveService($u,$data,$image,$remove);
            return ['message'=>$remove?'Service removed.':'Service saved to your portfolio.'];
        case 'application-profile-save':
            $image = (($files['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) ? null : postedPhoto($files);
            $club->applicationProfiles()->save($u,inputText($data,'introduction'),inputText($data,'phone'),$image,$data);
            return ['message'=>'Application profile saved. The club team can review it with your application.'];
        case 'application-preferences-save':
            $club->applicationProfiles()->savePreferences($u, $data);
            return ['message'=>'Your preferences have been saved.'];
        case 'sponsor-follow':
            $club->sponsors()->follow($u,inputText($data,'sponsor'),isChecked($data,'enabled'));
            return ['message'=>isChecked($data,'enabled')?'Connection request sent.':'Connection request cancelled.'];
        case 'sponsor-publication':
            $authorize=isChecked($data,'authorize');
            $club->sponsors()->approvePublication($u,inputText($data,'request'),isChecked($data,'vendor_verified'),$authorize);
            return ['message'=>$authorize?'Profile published and payment authorized.':'Profile published. Membership access is still pending.'];
        case 'annual-membership-approve':
            $club->billing()->approve($u,inputText($data,'request'),isChecked($data,'vendor_verified'));
            return ['message'=>'Payment authorized in the applicant’s account. No charge was made.'];
        case 'membership-phone-payment':
            $club->staffOnly($u,true);
            [$interval,$amount]=array_pad(explode(':',inputText($data,'plan'),2),2,'');
            $result=$club->annualCards()->chargeByPhone($u,inputText($data,'offer'),inputText($data,'member'),
                inputText($data,'method'),$interval,inputText($data,'environment'),$amount,isChecked($data,'phone_confirmation'));
            return ['message'=>$result['status']==='confirmed'
                ? 'Payment submitted. Review the membership details below.'
                : 'Payment pending. Check the membership status before trying again.'];
        case 'annual-card-prepare':
            if (isset($data['environment']) && inputText($data,'environment')!==($club->paymentProviders()->annualPublicConfig($u['email'])['environment'] ?? '')) {
                throw new ClubError('Please refresh Membership & Payments and review your payment options.',409);
            }
            return $club->annualCards()->prepare($u,inputText($data,'offer'),inputText($data,'interval'),inputText($data,'saved_method'),
                isChecked($data,'save_card'),isChecked($data,'renewal_consent'),isChecked($data,'phone_consent'));
        case 'annual-card-confirm':
            return $club->annualCards()->confirm($u,inputText($data,'offer'),inputText($data,'reference'),inputText($data,'square_token'));
        case 'annual-membership-checkout':
            throw new ClubError('Refresh My Membership to use the secure card form.',409);
        case 'annual-membership-activate':
            $club->staffOnly($u,true);
            $club->verifyMembershipOffer($u,inputText($data,'offer'));
            $club->manualMemberships()->grant($u,inputText($data,'offer'),'verified_checkout','','Membership payment reviewed and activated.','');
            return ['message'=>'Payment verified and membership activated.'];
        case 'annual-membership-email':
            $club->billing()->notify($u,inputText($data,'offer'));
            return ['message'=>'The email service accepted the private membership notice. No payment was initiated.'];
        case 'membership-billing-save':
            $club->billing()->save($u,inputText($data,'member_price'),inputText($data,'sponsor_price'),
                isset($data['member_monthly_price'])?inputText($data,'member_monthly_price'):null,
                isset($data['sponsor_monthly_price'])?inputText($data,'sponsor_monthly_price'):null);
            return ['message'=>'Membership rates saved.'];
        case 'membership-billing-toggle':
            $club->billing()->toggle($u,isChecked($data,'enabled'));
            return ['message'=>'Membership checkout switch updated.'];
        case 'membership-review':
            $club->membership()->review($u,inputText($data,'member'),inputText($data,'kind'),inputText($data,'decision'));
            return ['message'=>'Review saved. No access or payment link was issued.'];
        case 'membership-offer-save':
            $club->membershipOffers()->saveDraft($u,inputText($data,'request'),inputText($data,'concept'),inputText($data,'amount'),inputText($data,'agreement'),inputText($data,'program') ?: 'member');
            return ['message'=>'Agreement draft saved. The member cannot see it yet.'];
        case 'membership-offer-issue':
            $club->membershipOffers()->issue($u,inputText($data,'request'));
            return ['message'=>'Agreement issued in the member account. Signing does not activate access or take payment.'];
        case 'membership-offer-sign':
            $club->membershipOffers()->sign($u,inputText($data,'offer'),inputText($data,'signature_name'),isChecked($data,'esign_consent'),postedSignature($files));
            return ['message'=>'Your signed agreement is saved. Payment and membership activation are still pending.'];
        case 'membership-manual-grant':
            if (inputText($data,'grant_type') === 'verified_checkout') {
                $provider = $club->paymentProviders()->activeCredentials();
                $club->membershipPayments($provider)->verifyOffer($u,inputText($data,'offer'));
            }
            $club->manualMemberships()->grant($u,inputText($data,'offer'),inputText($data,'grant_type'),
                inputText($data,'external_reference'),inputText($data,'reason'),inputText($data,'expiry_date'));
            return ['message'=>'Level 1 activated the annual membership. The signed agreement, payment evidence and audit record remain available.'];
        case 'membership-payment-verify':
            $club->verifyMembershipOffer($u,inputText($data,'offer'));
            return ['message'=>'Provider payment verified. Level 1 must still activate the annual membership.'];
        case 'service-county-save':
            $club->serviceArea()->save($u,inputText($data,'county'),isChecked($data,'enabled'));
            return ['message'=>'Service area updated. Existing requests and memberships were not changed.'];
        case 'payment-settings-save':
            $club->paymentSettings()->save($u,inputText($data,'stripe_account'),isChecked($data,'test_checkout_enabled'));
            return ['message'=>'Test payment destination saved. Live payments remain disabled.'];
        case 'payment-provider-key-init':
            $club->paymentProviders()->initializeKey($u);
            return ['message'=>'Private payment storage is ready. Include its key in your secure server backup.'];
        case 'payment-provider-save':
            $club->paymentProviders()->save($u,$data);
            return ['message'=>'Payment provider saved. Verify its credentials before activation.'];
        case 'payment-provider-verify':
            $club->paymentProviders()->verify($u,inputText($data,'provider_id'));
            return ['message'=>PlayReview::enabled() ? 'Sample provider validated locally. No payment service was contacted.' : 'Payment provider credentials verified.'];
        case 'payment-provider-activate':
            $club->paymentProviders()->activate($u,inputText($data,'provider_id'));
            return ['message'=>'Payment provider activated.'];
        case 'payment-provider-deactivate':
            $club->paymentProviders()->deactivate($u,inputText($data,'provider_id'));
            return ['message'=>'Payment provider deactivated.'];
        case 'smtp-settings-save':
            $club->smtpSettings()->saveAndTest($u,$data);
            return ['message'=>PlayReview::enabled() ? 'Sample SMTP settings verified locally. No email was sent.' : 'SMTP provider accepted the test email and settings were saved. Confirm receipt in your inbox.'];
        case 'smtp-key-init':
            $club->smtpSettings()->initializeKey($u);
            return ['message'=>'Private SMTP storage is ready. Back up the private key file before entering credentials.'];
        case 'membership-test-link':
        case 'membership-payment-link':
            $provider = $club->paymentProviders()->activeCredentials();
            if ($provider) $club->paymentProviders()->activeForCheckout();
            $account = $provider ? 'platform' : $club->paymentSettings()->activeTestAccount();
            $club->membershipPayments($provider)->createLink($u,inputText($data,'offer'),$account);
            return ['message'=>'The private payment link is ready in the offer.'];
        case 'check-in':
            $club->checkIn($u, inputText($data, 'experience'), inputText($data, 'reservation'));
            return ['message'=>'Arrival recorded.'];
        default: throw new ClubError('Unknown action.', 404);
    }
}
