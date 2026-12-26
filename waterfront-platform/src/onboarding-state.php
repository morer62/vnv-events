<?php
declare(strict_types=1);

$annualBilling = $club->billing();
$annualPath = $annualBilling->path($u);
$annualGate = $mobilePanel ? ['open'=>false,'sandbox'=>false,'status'=>'unavailable'] : $annualBilling->gate($u['email']);
$annualStatements = $mobilePanel ? [] : $annualBilling->statements($u);
$initialRequest = null;
foreach ($home['membership_requests'] as $request) {
    if ($request['kind'] === 'initial') { $initialRequest = $request; break; }
}
$annualStatus = $initialRequest['state'] ?? '';
$annualDirect = null;
foreach ($annualStatements as $statement) {
    if ($statement['state'] === 'direct' && $statement['request_state'] === 'offer_pending') {
        $annualDirect = $statement;
        break;
    }
}
$annualSandboxConfirmed = $annualDirect && $annualBilling->sandboxTestConfirmed($u,$annualDirect['id']);
if ($annualDirect && ($annualSandboxConfirmed || $annualDirect['concept']===MembershipBilling::SANDBOX_SPONSOR_CONCEPT)) {
    $annualGate['open']=false;
    if (!$annualGate['sandbox']) $annualGate['status']='unavailable';
}
$program = $annualPath['program'] ?? '';
$initialProfile = $program==='member' && $u['status']==='pending'
    ? $club->applicationProfiles()->details($u,$u['id']) : null;
$editingApplication = $annualStatus==='requested';
$publishedSponsor=$program==='sponsor' && $club->sponsors()->publication($u['id']);
$canApply = $u['status']==='pending' && (!$annualStatus || $editingApplication)
    && !$publishedSponsor
    && ($home['access_term']['state'] ?? '')!=='scheduled';
$mayCompleteProfile = $program==='member' && $canApply;
$business = $program==='sponsor' || ($program==='' && $home['sponsor_profile']) ? $club->sponsors()->details($u,$u['id']) : null;
$applicationStep = match (true) {
    $program === '' => 1,
    $program === 'sponsor' => !$business ? 2 : ($business['categories'] ? 4 : 3),
    !$initialProfile => 2,
    $initialProfile['preferences'] === null => 3,
    default => 4,
};
$state = match (true) {
    $u['status'] === 'active' => ['Membership active','Your club access is active.','View membership', 4],
    $mobilePanel && $u['status'] === 'expired' => ['Membership expired','Contact the club team about your membership status.','View membership',4],
    $u['status'] === 'expired' => ['Membership expired','Review your renewal options to regain club access.','View renewal options', 4],
    ($home['access_term']['state'] ?? '') === 'scheduled' => ['Membership scheduled','Your access will begin on the start date below.','View membership', 4],
    $annualStatus === 'declined' => ['Application reviewed','Contact the Waterfront team if you have questions about your application.','View application', 3],
    $mobilePanel && $annualStatus==='offer_pending' => ['Application approved','Your profile has been reviewed by the club team.','View membership',4],
    !empty($annualDirect['verified_at']) || $annualStatus === 'fulfilled' => ['Awaiting activation','The Waterfront team will confirm when your access begins.','View membership', 4],
    $annualSandboxConfirmed => ['Test payment confirmed','This test did not charge you or activate your membership.','View test result', 4],
    $annualDirect !== null && $annualGate['sandbox'] => ['Approved · Test payment available','You can try secure checkout in test mode. No real charge will be made.','View test checkout', 4],
    $annualDirect !== null && $annualGate['open'] => ['Approved · Ready to pay','Your membership payment is available in your account.','View payment', 4],
    $annualDirect !== null => ['Application approved','Your approved price is reserved. Check your membership for payment availability.','View payment status', 4],
    $annualStatus === 'offer_pending' => ['Application approved','Check your membership agreements for the next step.','View membership', 4],
    $publishedSponsor && $annualStatus==='requested' => ['Profile published','Your organization is visible to club members.','View membership',4],
    $annualStatus === 'requested' && $program==='member' && !$initialProfile => ['Profile incomplete','Add your photo and introduction so the club team can review your application.','Continue my application', 2],
    $annualStatus !== '' => ['In review','You can update your application until the Waterfront team approves it.','Edit application', $applicationStep],
    $program === '' => ['Choose your profile type','Select Member or Vendor / Sponsor to continue.','Continue my application', 1],
    $program === 'sponsor' && $applicationStep===3 => ['Organization saved','Choose your business categories and add your social profiles.','Continue my application',3],
    $program === 'sponsor' && $applicationStep===4 => ['Profile ready','Review your organization and send your application. You can add an experience now or later.','Review my application',4],
    $program === 'sponsor' => ['Sponsor application not submitted','Add your organization details and send your application for review.','Continue my application', 2],
    $applicationStep === 3 => ['Your profile is saved','Choose your interests and the outings you’d love to join.','Continue my application', 3],
    $applicationStep === 4 => ['Ready for review','Check your application before sending it to the club team.','Review my application', 4],
    default => ['Membership application not submitted','Complete your profile and send your application for review.','Continue my application', 2],
};
$onboarding = ['program'=>$program, 'label'=>$state[0], 'next'=>$state[1], 'cta'=>$state[2], 'step'=>$state[3]];
