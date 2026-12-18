<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$mail=[];
$club=new Club($db,static function($email,$purpose,$token) use (&$mail) { $mail[$email][$purpose]=$token; });
$checks=0;
$assert=static function(bool $ok,string $name) use (&$checks):void {
    if (!$ok) throw new RuntimeException("FAIL $name");
    ++$checks;
    echo "PASS $name\n";
};
$deny=static function(Closure $f,int $status,string $name) use ($assert):void {
    try { $f(); }
    catch (ClubError $e) { $assert($e->status===$status,$name); return; }
    $assert(false,$name);
};
$create=static function(string $name,string $role='member') use ($club,$db,&$mail):Closure {
    $p=['email'=>strtolower(str_replace(' ','-',$name)).'@example.test','name'=>$name,'password'=>'Highly random synthetic fixture passphrase 622',
        'county'=>'Broward','adult_terms'=>true];
    $club->signup($p);
    $club->confirm(['token'=>$mail[$p['email']]['verify']],true);
    if ($role!=='member') $db->prepare("UPDATE club_users SET role=?,status='active' WHERE email=?")->execute([$role,$p['email']]);
    $token=$club->login($p)['token'];
    return static fn()=>$club->user($token);
};
$admin=$create('Waterfront Admin','admin')();
$staff=$create('Waterfront Staff','staff')();
$zone=new DateTimeZone('America/New_York');
$now=new DateTimeImmutable('now',$zone);
$until=$now->modify('+30 days')->format('Y-m-d');
$addSponsor=static function(string $name,bool $approve) use ($club,$create,$admin,$until):array {
    $user=$create($name);
    $club->sponsors()->save($user(),['organization'=>$name.' Studio','description'=>'Synthetic sponsor test account.']);
    if ($approve) {
        $club->sponsors()->review($admin,$user()['id'],true);
        $club->grantCourtesyTerm($admin,$user()['id'],'sponsor',$until,'Synthetic courtesy access for QA.');
    }
    return $user();
};
$first=$addSponsor('First Sponsor',true);
$other=$addSponsor('Second Sponsor',true);
$pending=$addSponsor('Pending Sponsor',false);
$addMember=static function(string $name) use ($club,$create,$admin,$until):array {
    $user=$create($name);
    $club->grantCourtesyTerm($admin,$user()['id'],'member',$until,'Synthetic member access for QA.');
    return $user();
};
$attending=$addMember('Confirmed Guest');
$waitlisted=$addMember('Queued Guest');
$field=static fn(string $offset)=>$now->modify($offset)->format('Y-m-d\TH:i');
$details=['title'=>'Hosted wellness session','description'=>'Synthetic practice session.','category'=>'solo','location'=>'Test venue',
    'capacity'=>1,'starts'=>$field('+45 minutes'),'ends'=>$field('+3 hours'),'deadline'=>$field('+30 minutes')];
$club->newExperience($admin,array_replace($details,['title'=>'Waterfront brunch']));
$official=(string)$db->query('SELECT id FROM club_experiences')->fetchColumn();
$club->publishExperience($admin,$official,true);
$id=$club->saveHostedExperience($first,$details);
$otherId=$club->saveHostedExperience($other,array_replace($details,['title'=>'Other sponsor event']));
$deny(fn()=>$club->saveHostedExperience($pending,$details),403,'Pending sponsor cannot create experiences');
$deny(fn()=>$club->saveHostedExperience($attending,$details),403,'Regular member cannot create experiences');
$deny(fn()=>$club->saveHostedExperience($other,$details,$id),403,'Another sponsor cannot edit a draft');
$deny(fn()=>$club->submitHostedExperience($other,$id),403,'Another sponsor cannot submit a draft');
$deny(fn()=>$club->publishExperience($first,$id,true),403,'Sponsor cannot publish their proposal');
$deny(fn()=>$club->publishExperience($admin,$id,true),409,'Admin cannot publish an unsubmitted proposal');
$deny(fn()=>$club->rosterContext($first,$id),403,'Draft roster is not available to the sponsor');
$deny(fn()=>$club->staffEvents($first),403,'Sponsor cannot open the admin list');
$assert(array_column($club->staffEvents($admin,'waterfront'),'id')===[$official]
    && count($club->staffEvents($admin,'sponsors'))===2
    && array_column($club->staffEvents($admin,$first['id']),'id')===[$id],'Admin filters by Waterfront or individual sponsor');
$assert(array_column($club->hostedExperiences($first),'id')===[$id],'Sponsor list is scoped to their own experiences');
$club->submitHostedExperience($first,$id);
$assert($club->staffEvents($admin)[0]['id']===$id
    && $club->staffEvents($admin)[0]['host_review_state']==='submitted','Submitted proposal is visible at the top of the admin list');
$assert($club->experienceReviewCount($admin)===1
    && $club->workspaceEvents($admin,false,'sponsors','review',null,1)['items'][0]['id']===$id,'Submitted proposal appears in the review counter and dedicated list');
$deny(fn()=>$club->experienceReviewCount($staff),403,'Level 4 cannot read the overall proposal count');
$deny(fn()=>$club->saveHostedExperience($first,$details,$id),409,'Submitted proposal is locked for review');
$deny(fn()=>$club->returnHostedExperience($staff,$id,'Clarify parking.'),403,'Level 4 cannot return a proposal');
$club->returnHostedExperience($admin,$id,'Please clarify parking.');
$assert($club->hostedExperiences($first)[0]['review_note']==='Please clarify parking.','Sponsor sees review feedback');
$assert($club->experienceReviewCount($admin)===0 && in_array('experience_changes_requested',array_column($club->notices($first),'kind'),true),
    'Returning a proposal removes it from the queue and notifies its host');
$club->saveHostedExperience($first,array_replace($details,['description'=>'Parking is at the test venue.']),$id);
$club->submitHostedExperience($first,$id);
$club->publishExperience($admin,$id,true);
$assert($club->hostedExperiences($first)[0]['review_state']==='approved'
    && $club->hostedExperiences($first)[0]['status']==='published','Publication approves the proposal and unlocks the host workspace');
$assert($club->experienceReviewCount($admin)===0 && in_array('experience_published',array_column($club->notices($first),'kind'),true),
    'Publishing clears the proposal counter and notifies the host');
$deny(fn()=>$club->saveHostedExperience($first,$details,$id),409,'Sponsor cannot edit a published experience');
$assert($club->reserve($attending,$id)==='confirmed' && $club->reserve($waitlisted,$id)==='waitlist'
    && $club->reserve($attending,$official)==='confirmed','Existing member reservation and capacity rules are unchanged');
$roster=$club->rosterContext($first,$id);
$assert($roster['state']==='open' && array_column($roster['arrivals'],'name')===['Confirmed Guest']
    && $roster['waiting']===[['name'=>'Queued Guest','status'=>'waitlist']]
    && !array_key_exists('email',$roster['arrivals'][0]) && !array_key_exists('phone',$roster['arrivals'][0]),'Sponsor sees operational guest names and queue, not contact details');
$ticket=$roster['arrivals'][0]['id'];
$update=array_replace($details,['description'=>'Updated parking details.','revision'=>Club::experienceRevision($club->workspaceEvent($admin,$id))]);
$deny(fn()=>$club->updatePublishedHostedExperience($first,$id,$update),403,'Sponsor cannot change a published event');
$deny(fn()=>$club->updatePublishedHostedExperience($staff,$id,$update),403,'Level 4 cannot change a published event');
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$official,$update),409,'Live sponsor editor does not change Waterfront-hosted events');
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$id,array_replace($update,['location'=>'New venue'])),422,'Venue changes require explicit confirmation');
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$id,array_replace($update,['capacity'=>2])),409,'Capacity changes cannot let new RSVPs skip a waitlist');
$assert($club->updatePublishedHostedExperience($admin,$id,$update),'Level 1 can update published details');
$assert(!in_array('experience_updated',array_column($club->notices($attending),'kind'),true),'Description adjustments do not alert guests');
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$id,$update),409,'An outdated editor cannot overwrite a newer change');
$update['revision']=Club::experienceRevision($club->workspaceEvent($admin,$id));
$assert($club->updatePublishedHostedExperience($admin,$id,array_replace($update,['location'=>'New venue','confirm_logistics'=>'1'])),
    'Level 1 can change a published venue after confirmation');
$memberEvents=array_column($club->myExperiences($attending),null,'experience_id');
$assert($club->rosterContext($first,$id)['arrivals'][0]['id']===$ticket
    && $memberEvents[$id]['location']==='New venue','Venue changes preserve the ticket and update the guest presentation');
$assert(count(array_filter($club->notices($first),fn($n)=>$n['kind']==='experience_updated'))===1
    && in_array('experience_updated',array_column($club->notices($attending),'kind'),true)
    && in_array('experience_updated',array_column($club->notices($waitlisted),'kind'),true),'Venue changes notify the host, confirmed and waitlisted guests');
$assert(in_array('experience_logistics_updated',array_column($club->experienceHistory($admin,$id),'action'),true)
    && $club->experienceAdmissions($admin,$id)===['rsvp'=>1,'courtesy'=>0,'invited'=>0,'waiting'=>1,'checked_in'=>0],
    'Level 1 has audit history and actual admissions totals without a paid-sale claim');
$otherTicket=$club->rosterContext($admin,$official)['arrivals'][0]['id'];
$deny(fn()=>$club->rosterContext($other,$id),403,'Another sponsor cannot read a published roster');
$deny(fn()=>$club->rosterContext($first,$official),403,'Sponsor cannot see the Waterfront roster');
$deny(fn()=>$club->checkIn($other,$id,$ticket),403,'Another sponsor cannot record arrival');
$deny(fn()=>$club->checkIn($first,$id,$otherTicket),409,'A ticket from another experience cannot be checked in');
$deny(fn()=>$club->rosterContext($staff,$id),403,'Level 4 must be assigned');
$club->assignStaff($admin,$id,$staff['id'],true);
$club->checkIn($first,$id,$ticket);
$update['revision']=Club::experienceRevision($club->workspaceEvent($admin,$id));
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$id,array_replace($update,['location'=>'Another venue','confirm_logistics'=>'1'])),
    409,'The venue cannot change after an attendee checks in');
$assert(!empty($club->rosterContext($admin,$id)['arrivals'][0]['checked_in_at'])
    && !empty($club->rosterContext($staff,$id)['arrivals'][0]['checked_in_at']),'Sponsor arrival is visible to admin and assigned staff');
$deny(fn()=>$club->checkIn($first,$id,$ticket),409,'Duplicate check-in is rejected');
$db->prepare('UPDATE club_experiences SET starts_at=?,ends_at=? WHERE id=?')->execute([time()-7200,time()-3600,$id]);
$assert($club->rosterContext($first,$id)['state']==='closed','Sponsor can read a completed roster');
$deny(fn()=>$club->checkIn($first,$id,$ticket),409,'Sponsor cannot check in after the event');
$club->archiveExperience($admin,$id,true);
$assert(array_column($club->archivedEvents($admin,$first['id']),'id')===[$id],'Archived events respect the host filter');
$deny(fn()=>$club->rosterContext($first,$id),403,'Archived roster remains staff-only');
$external=array_replace($details,['title'=>'Organizer checkout','organizer_checkout'=>'https://tickets.example.org/book?event=1&offer=2',
    'organizer_contact_kind'=>'whatsapp','organizer_contact'=>'(305) 555-0101']);
foreach (['javascript:alert(1)','http://example.org','https://localhost/pay','https://127.0.0.1/pay',
    'https://example.org@other.example.org/pay','https://pay.example.org:8443/pay','https://my-office.internal/pay','https://pay.example.org\oops'] as $url) {
    $deny(fn()=>Club::organizerChannelsFromInput(array_replace($external,['organizer_checkout'=>$url])),422,'Unsafe checkout: '.$url);
}
$deny(fn()=>Club::organizerChannelsFromInput(['organizer_contact_kind'=>'email','organizer_contact'=>'business@example.org?bcc=other@example.org']),422,'Apply no mailto parameters');
$contactOnly=Club::organizerChannelsFromInput(['organizer_contact_kind'=>'email','organizer_contact'=>'studio+club@example.org']);
$assert($contactOnly['checkout_url']==='' && Club::organizerContactLink($contactOnly)==='mailto:studio%2Bclub@example.org','A public business email works by itself');
$externalId=$club->saveHostedExperience($first,$external);
$club->submitHostedExperience($first,$externalId);
$assert(!isset(array_column($club->experiences(true),null,'id')[$externalId]),'Draft payment and contact links are private');
$deny(fn()=>$club->publishExperience($admin,$externalId,true),409,'External channels cannot publish as free RSVP');
$deny(fn()=>$club->publishExperience($admin,$externalId,true,false,'not-reviewed'),409,'Publication requires the reviewed channels');
$externalRevision=Club::organizerChannelsRevision($club->workspaceEvent($admin,$externalId));
$club->publishExperience($admin,$externalId,true,false,$externalRevision);
$published=array_column($club->experiences(true),null,'id')[$externalId];
$assert($published['method']==='organizer' && $published['checkout_url']===$external['organizer_checkout']
    && Club::organizerContactLink($published)==='https://wa.me/13055550101','Published links point to the organizer');
$assert(!array_key_exists('checkout_url',array_column($club->experiences(),null,'id')[$externalId]),'Unauthorised feeds never get organizer contact fields');
$deny(fn()=>$club->reserve($attending,$externalId),409,'Free RSVP cannot book an organizer experience');
$assert($club->experienceAdmissions($admin,$externalId)===['confirmed'=>0,'requested'=>0,'checked_in'=>0],'Publishing and viewing do not reserve capacity');
$assert($club->requestOrganizerConfirmation($attending,$externalId)==='requested'
    && $club->requestOrganizerConfirmation($attending,$externalId)==='requested','A member request is pending and idempotent');
$assert($club->requestOrganizerConfirmation($waitlisted,$externalId)==='requested','Pending requests do not reserve places');
$queue=array_column($club->rosterContext($first,$externalId)['organizer_requests'],null,'name');
$externalTicket=$queue['Confirmed Guest']['id'];
$otherRequest=$queue['Queued Guest']['id'];
$deny(fn()=>$club->confirmOrganizerGuest($other,$externalId,$externalTicket),403,'Other vendor cannot confirm attendance');
$deny(fn()=>$club->confirmOrganizerGuest($staff,$externalId,$externalTicket),403,'Staff cannot confirm organizer attendance');
$deny(fn()=>$club->checkIn($first,$externalId,$externalTicket),409,'A pending request cannot check in');
$club->confirmOrganizerGuest($first,$externalId,$externalTicket);
$club->confirmOrganizerGuest($admin,$externalId,$externalTicket);
$deny(fn()=>$club->confirmOrganizerGuest($first,$externalId,$otherRequest),409,'Confirmed organizer guests cannot exceed capacity');
$deny(fn()=>$club->cancel($attending,$externalId),409,'Confirmed organizer arrangements are not cancelled as a Waterfront RSVP');
$club->cancel($waitlisted,$externalId);
$assert($club->experienceAdmissions($admin,$externalId)===['confirmed'=>1,'requested'=>0,'checked_in'=>0],'Member can withdraw pending request');
$club->checkIn($first,$externalId,$externalTicket);
$assert($club->experienceAdmissions($admin,$externalId)['checked_in']===1,'Confirmed organizer guest can check in');
$emailOnly=$club->saveHostedExperience($first,array_replace($external,['title'=>'Organizer contact only','organizer_checkout'=>'',
    'organizer_contact_kind'=>'email','organizer_contact'=>'studio@example.org']));
$club->submitHostedExperience($first,$emailOnly);
$club->publishExperience($admin,$emailOnly,true,false,Club::organizerChannelsRevision($club->workspaceEvent($admin,$emailOnly)));
$club->requestOrganizerConfirmation($waitlisted,$emailOnly);
$club->publishExperience($admin,$emailOnly,false);
$assert(array_column($club->myExperiences($waitlisted),null,'experience_id')[$emailOnly]['status']==='cancelled','Cancelling organizer experience closes pending requests');
$db->prepare('UPDATE club_complimentary_terms SET starts_at=?,ends_at=? WHERE user_id=?')->execute([time()-7200,time()-3600,$other['id']]);
$deny(fn()=>$club->submitHostedExperience($other,$otherId),403,'Expired sponsor cannot submit with an old session');
$club->setMember($admin,$first['id'],'suspended');
$deny(fn()=>$club->hostedExperiences($first),403,'Suspension removes the sponsor workspace even with stale identity data');
$assert(empty(array_column($club->experiences(true),null,'id')[$externalId]['checkout_url']),'Suspended sponsor checkout is no longer advertised');
echo "$checks hosted experience checks passed. No external data modified.\n";
