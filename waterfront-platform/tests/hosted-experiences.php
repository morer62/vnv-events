<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
$_ENV['WATERFRONT_ENV']='local';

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
    'street_address'=>'10 Example Street, Test City, FL',
    'capacity'=>1,'starts'=>$field('+45 minutes'),'ends'=>$field('+3 hours'),'deadline'=>$field('+30 minutes')];
$club->newExperience($admin,array_replace($details,['title'=>'Waterfront brunch']));
$official=(string)$db->query('SELECT id FROM club_experiences')->fetchColumn();
$club->publishExperience($admin,$official,true);
$deny(fn()=>$club->saveHostedExperience($first,array_replace($details,['street_address'=>"Two\nlines"])),422,'Venue addresses stay on a single line');
$deny(fn()=>$club->saveHostedExperience($first,array_replace($details,['street_address'=>str_repeat('a',241)])),422,'Venue addresses respect the storage limit');
$deny(fn()=>$club->saveHostedExperience($first,$details,'',['cover'=>'<svg/>']),422,'Invalid images are rejected');
$canvas=imagecreatetruecolor(16,16);
ob_start();
imagepng($canvas);
$png=ob_get_clean();
$id=$club->saveHostedExperience($first,$details,'',['cover'=>$png,'gallery'=>array_fill(0,10,$png)]);
$media=$club->experienceMedia($first,$id);
$assert($media['address']===$details['street_address'] && $media['slots']===range(0,10),'The host can upload a cover and ten gallery images');
$assert(str_starts_with($club->experiencePhoto($admin,$id,'0'),"\xff\xd8"),'Only normalized JPEG is served');
$deny(fn()=>$club->experiencePhoto($attending,$id,'0'),404,'Members cannot view unpublished photos');
$deny(fn()=>$club->experienceMedia($other,$id),404,'Another sponsor cannot inspect draft addresses or photos');
$deny(fn()=>$club->experiencePhoto($staff,$id,'1'),404,'Unassigned staff cannot view draft photos');
$deny(fn()=>$club->saveHostedExperience($first,$details,$id,['gallery'=>[$png]]),422,'Cannot overflow the gallery');
$club->saveHostedExperience($first,$details,$id,['remove'=>['1']]);
$deny(fn()=>$club->experiencePhoto($first,$id,'1'),404,'Removed photo is no longer available');
$deny(fn()=>$club->saveHostedExperience($first,$details+['media_revision'=>$media['revision']],$id,['gallery'=>[$png]]),409,'Stale media edits cannot overwrite newer changes');
$club->saveHostedExperience($first,$details,$id,['gallery'=>[$png]]);
$assert($club->experienceMedia($first,$id)['slots']===range(0,10),'New uploads reuse open slots');
$otherId=$club->saveHostedExperience($other,array_replace($details,['title'=>'Other sponsor event','street_address'=>'']));
$assert($club->experienceMedia($other,$otherId)['address']==='','A venue can be saved without a separate street address');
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
$assert($club->proposalCounts($admin)===['submitted'=>1,'draft'=>1,'changes'=>0]
    && count($club->workspaceEvents($admin,false,'sponsors','proposals',null,1)['items'])===2,'Sponsor proposals include private drafts while the review count stays separate');
$deny(fn()=>$club->workspaceEvents($staff,false,'sponsors','proposals',null,1),403,'Only Level 1 can see all sponsor proposals');
$deny(fn()=>$club->totalRecords($staff,'registered',1),403,'Only Level 1 can open club totals');
$deny(fn()=>$club->experienceReviewCount($staff),403,'Level 4 cannot read the overall proposal count');
$deny(fn()=>$club->saveHostedExperience($first,$details,$id),409,'Submitted proposal is locked for review');
$deny(fn()=>$club->returnHostedExperience($staff,$id,'Clarify parking.'),403,'Level 4 cannot return a proposal');
$club->returnHostedExperience($admin,$id,'Please clarify parking.');
$assert($club->hostedExperiences($first)[0]['review_note']==='Please clarify parking.','Sponsor sees review feedback');
$assert($club->experienceReviewCount($admin)===0 && in_array('experience_changes_requested',array_column($club->notices($first),'kind'),true),
    'Returning a proposal removes it from the queue and notifies its host');
$club->saveHostedExperience($first,array_replace($details,['description'=>'Parking is at the test venue.']),$id);
$club->submitHostedExperience($first,$id);
$assert(!$club->experiences(true,$attending['id'],$first['id']),'A sponsor profile excludes unapproved drafts');
$club->sponsors()->follow($attending,$first['id'],true);
$club->sponsors()->follow($attending,$first['id'],true);
$assert(count($club->community()->connections($first)['incoming'])===1
    && !$club->community()->connections($attending)['accepted'],'A request cannot create a unilateral connection');
$club->community()->respondConnection($first,$attending['id'],true);
$club->publishExperience($admin,$id,true);
$published=$club->experiences(true,$attending['id'],$first['id']);
$assert(array_column($published,'id')===[$id] && $published[0]['published_at']>0
    && !$club->experiences(true,$attending['id'],$other['id']),'Profile activity uses the publishing date and stays scoped to its host');
$assert(count(array_filter($club->notices($attending),fn($n)=>$n['kind']==='sponsor_event'))===1,'An accepted connection receives one notification per publication');
$club->community()->removeConnection($attending,$first['id']);
$assert($club->experienceMedia($attending,$id)['address']===$details['street_address'] && $club->experiencePhoto($attending,$id,'0')!==''
    && (int)array_column($club->experiences(true),null,'id')[$id]['has_cover']===1,'Members can see the published venue and gallery');
$deny(fn()=>$club->experiencePhoto($pending,$id,'0'),403,'Pending users cannot view listing photos');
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
$deny(fn()=>$club->updatePublishedHostedExperience($admin,$id,array_replace($update,['street_address'=>'20 Example Street, Test City, FL'])),422,'Address changes require explicit confirmation');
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
$community=$club->community();
$deny(fn()=>$community->upload($other,$id,$png,true,true),404,'Another host cannot post to this event');
$hostPhoto=$community->upload($first,$id,$png,true,true,'A club memory');
$assert(!$community->profilePreviewPosts($admin,$first['id']),'The member preview excludes photos waiting for moderation');
$deny(fn()=>$community->profilePreviewPosts($staff,$first['id']),403,'Level 4 cannot access an administrator preview');
$assert(!$community->timeline($waitlisted) && !$community->gallery($attending,$id)['photos'],'A host post stays private until approved');
$deny(fn()=>$community->image($waitlisted,$hostPhoto),404,'A pending post cannot be opened by ID');
$community->moderate($admin,$hostPhoto,'approve');
$assert(array_column($community->profilePreviewPosts($admin,$first['id']),'id')===[$hostPhoto],'The approved sponsor photo appears in the member preview');
$assert($community->timeline($waitlisted,$first['id'])[0]['caption']==='A club memory'
    && $community->image($waitlisted,$hostPhoto)!=='','Approved club posts are visible to members outside the album');
$deny(fn()=>$community->gallery($waitlisted,$id),404,'A club post does not grant access to the private album');
$privatePhoto=$community->upload($attending,$id,$png,true);
$community->moderate($admin,$privatePhoto,'approve');
$deny(fn()=>$community->image($first,$privatePhoto),404,'A host without check-in cannot open private attendee photos');
$assert(array_column($community->gallery($first,$id)['photos'],'id')===[$hostPhoto],'Private attendee photos stay out of the host view');
$assert(in_array('host_photo',array_column($club->notices($attending),'kind'),true)
    && !in_array('host_photo',array_column($club->notices($waitlisted),'kind'),true),'Only guests who checked in receive the host photo notice');
$deny(fn()=>$community->moderate($admin,$hostPhoto,'approve'),409,'Approval cannot notify the same guest twice');
$community->setGallery($admin,$id,false);
$assert(!$community->timeline($attending),'Closing the album hides its posts');
$deny(fn()=>$community->upload($first,$id,$png,true),404,'An organizer cannot reopen a closed gallery');
$newDate=$field('+2 days');
$repeat=array_replace($details,['repeat_from'=>$id,'event_date'=>substr($newDate,0,10),'start_time'=>substr($newDate,11),'duration_minutes'=>90]);
$deny(fn()=>$club->saveHostedExperience($other,$repeat),403,'Another host cannot copy a listing');
$next=$club->saveHostedExperience($first,$repeat);
$copy=array_column($club->hostedExperiences($first),null,'id')[$next];
$assert($copy['status']==='draft' && (int)$copy['ends_at']-(int)$copy['starts_at']===5400 && $copy['deadline']===$copy['starts_at']
    && $club->experienceMedia($first,$next)['slots']===$club->experienceMedia($admin,$id)['slots']
    && !isset(array_column($club->myExperiences($attending),null,'experience_id')[$next]),'Repeat copies media to a separate date without reservations');
$deny(fn()=>$club->saveHostedExperience($first,array_replace($repeat,['duration_minutes'=>0])),422,'Duration is mandatory');
$assert(!$club->hostCrm()->available($first),'Courtesy sponsor access excludes the paid CRM');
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
$assert(count(array_filter($club->notices($attending),fn($n)=>$n['kind']==='sponsor_event'))===1,'Disconnecting stops future sponsor notifications');
$deny(fn()=>$club->inviteGuests($other,$externalId,$id,[$attending['id']]),403,'Invitations are limited to the host');
$assert($club->inviteGuests($first,$externalId,$id,[$attending['id']])===1
    && array_column($club->hostInvitations($attending),'id')===[$externalId]
    && !$club->rosterContext($first,$externalId)['arrivals'],'Invitation appears in the club without reserving a place');
$deny(fn()=>$club->inviteGuests($first,$externalId,$id,[$attending['id']]),409,'A guest cannot be invited twice');
$published=array_column($club->experiences(true),null,'id')[$externalId];
$assert($published['method']==='organizer' && $published['checkout_url']===$external['organizer_checkout']
    && Club::organizerContactLink($published)==='https://wa.me/13055550101','Published links point to the organizer');
$assert(!array_key_exists('checkout_url',array_column($club->experiences(),null,'id')[$externalId]),'Unauthorised feeds never get organizer contact fields');
$deny(fn()=>$club->reserve($attending,$externalId),409,'Free RSVP cannot book an organizer experience');
$deny(fn()=>$club->setExternalTicket($admin,$externalId,true),403,'Administrators cannot mark a personal ticket');
$deny(fn()=>$club->setExternalTicket($pending,$externalId,true),403,'Membership is required for a ticket note');
$deny(fn()=>$club->setExternalTicket($first,$externalId,true),409,'Sponsors cannot mark their own event');
$deny(fn()=>$club->setExternalTicket($attending,$official,true),409,'Free RSVPs cannot be marked as external tickets');
$deny(fn()=>$club->setExternalTicket($attending,$otherId,true),409,'Unpublished experiences cannot be marked as purchased');
$club->setExternalTicket($attending,$externalId,true);
$club->setExternalTicket($attending,$externalId,true);
$assert($club->externalTickets($attending)===[$externalId] && !$club->externalTickets($waitlisted)
    && !$club->marks($attending) && !$club->interests($attending),'External ticket notes are private and idempotent');
$assert(!isset(array_column($club->myExperiences($attending),null,'experience_id')[$externalId])
    && !$club->rosterContext($first,$externalId)['organizer_requests'],'A private note does not create an organizer task or reservation');
$club->setExternalTicket($attending,$externalId,false);
$assert(!$club->externalTickets($attending),'A member can undo a personal ticket note');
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
$club->requestOrganizerConfirmation($attending,$externalId,true);
$club->requestOrganizerConfirmation($attending,$externalId,true);
$assert(count(array_filter($club->notices($first),static fn($n)=>$n['kind']==='host_payment_reported'))===1
    && !$club->hostInvitations($attending) && $club->experienceAdmissions($admin,$externalId)['confirmed']===0,'Reporting payment alerts the host once and holds no seats');
$deny(fn()=>$club->confirmOrganizerGuest($first,$externalId,$externalTicket),409,'External payments require explicit verification');
$club->confirmOrganizerGuest($first,$externalId,$externalTicket,true);
$club->confirmOrganizerGuest($first,$externalId,$externalTicket,true);
$assert(!empty(array_column($club->myExperiences($attending),null,'experience_id')[$externalId]['verified_at']),'The member sees verified payment');
$club->confirmOrganizerGuest($admin,$externalId,$externalTicket);
$deny(fn()=>$club->confirmOrganizerGuest($first,$externalId,$otherRequest,true),409,'Confirmed organizer guests cannot exceed capacity');
$deny(fn()=>$club->cancel($attending,$externalId),409,'Confirmed organizer arrangements are not cancelled as a Waterfront RSVP');
$club->cancel($waitlisted,$externalId);
$assert($club->experienceAdmissions($admin,$externalId)===['confirmed'=>1,'requested'=>0,'checked_in'=>0],'Member can withdraw pending request');
$club->checkIn($first,$externalId,$externalTicket);
$assert($club->experienceAdmissions($admin,$externalId)['checked_in']===1,'Confirmed organizer guest can check in');
$emailOnly=$club->saveHostedExperience($first,array_replace($external,['title'=>'Organizer contact only','organizer_checkout'=>'',
    'organizer_contact_kind'=>'email','organizer_contact'=>'studio@example.org']));
$club->submitHostedExperience($first,$emailOnly);
$club->publishExperience($admin,$emailOnly,true,false,Club::organizerChannelsRevision($club->workspaceEvent($admin,$emailOnly)));
$deny(fn()=>$club->setExternalTicket($attending,$emailOnly,true),409,'Contact-only events do not have external tickets');
$club->requestOrganizerConfirmation($waitlisted,$emailOnly);
$club->publishExperience($admin,$emailOnly,false);
$assert(array_column($club->myExperiences($waitlisted),null,'experience_id')[$emailOnly]['status']==='cancelled','Cancelling organizer experience closes pending requests');
$db->prepare('UPDATE club_complimentary_terms SET starts_at=?,ends_at=? WHERE user_id=?')->execute([time()-7200,time()-3600,$other['id']]);
$deny(fn()=>$club->submitHostedExperience($other,$otherId),403,'Expired sponsor cannot submit with an old session');
$club->setMember($admin,$first['id'],'suspended');
$deny(fn()=>$club->hostedExperiences($first),403,'Suspension removes the sponsor workspace even with stale identity data');
$assert(empty(array_column($club->experiences(true),null,'id')[$externalId]['checkout_url']),'Suspended sponsor checkout is no longer advertised');
$deny(fn()=>$club->setExternalTicket($attending,$externalId,true),409,'Suspended sponsors cannot accept new ticket notes');
echo "$checks hosted experience checks passed. No external data modified.\n";
