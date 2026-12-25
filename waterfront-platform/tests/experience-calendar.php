<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';

$timezone=new DateTimeZone('America/New_York');
$now=new DateTimeImmutable('2026-12-13 23:45:00',$timezone);
$checks=0;
$check=static function(bool $condition,string $description) use (&$checks):void {
    if (!$condition) throw new RuntimeException($description);
    $checks++;
};
$fall=ExperienceCalendar::week('2026-11-01',$now);
$spring=ExperienceCalendar::week('2026-03-08',$now);
$check($fall['date']==='2026-10-26' && $fall['next']==='2026-11-02','Sunday belongs to the current Monday-based week');
$check($fall['until']-$fall['first']===169*3600 && $spring['until']-$spring['first']===167*3600,'Eastern DST bounds do not assume a fixed UTC duration');
$check(ExperienceCalendar::offsetFor($spring['until'],new DateTimeImmutable('2026-03-08 21:00',$timezone))===1
    && ExperienceCalendar::offsetFor($fall['until'],new DateTimeImmutable('2026-11-01 23:30',$timezone))===1,
    'Ticket links go to the correct Monday across both Eastern DST changes');
$listing=['id'=>'test','method'=>'organizer','starts_at'=>101,'ends_at'=>201];
$plans=['experiences'=>[$listing],'external_tickets'=>['test'],'reservations'=>[]];
$check(ExperienceCalendar::upcomingPlans($plans,100)[0]['status']==='personal','Personal notes appear in upcoming plans');
$plans['reservations'][]=['experience_id'=>'test','experience_status'=>'published','status'=>'confirmed','starts_at'=>101,'ends_at'=>201];
$merged=ExperienceCalendar::upcomingPlans($plans,100);
$check(count($merged)===1 && $merged[0]['status']==='confirmed','A real reservation takes precedence over a personal note');
$check(!ExperienceCalendar::upcomingPlans($plans,201),'A finished event is not a future plan');
$check(ExperienceCalendar::week('2026-02-30',$now)['date']==='2026-12-07','Invalid date falls back to the Eastern current week');
$db=new PDO('sqlite::memory:',options:[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$club=new Club($db,static fn()=>null);
$owner=['id'=>str_repeat('a',32),'role'=>'admin','status'=>'active'];
$staff=['id'=>str_repeat('b',32),'role'=>'staff','status'=>'active'];
$sponsor=str_repeat('c',32);
$userInsert=$db->prepare("INSERT INTO club_users (id,email,name,password_hash,role,status,created_at,verified_at,terms_version,terms_at) VALUES (?,?,?,'fixture',?,'active',0,0,'fixture',0)");
foreach ([[$owner['id'],'admin'],[$staff['id'],'staff'],[$sponsor,'member']] as [$id,$role]) $userInsert->execute([$id,$role.'@example.test',$role,$role]);
$ids=['earlier'=>str_repeat('1',32),'later'=>str_repeat('2',32),'next'=>str_repeat('3',32),'draft'=>str_repeat('4',32)];
$at=static fn(string $date)=>(new DateTimeImmutable($date,$timezone))->getTimestamp();
$week=ExperienceCalendar::week('2026-12-14',$now);
$insert=$db->prepare("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
    VALUES (?,?,?,'family','Local venue',?,?,?,20,?,'free')");
foreach ([
    ['later','2026-12-20 23:30:00','published'],
    ['earlier','2026-12-14 00:00:00','published'],
    ['next','2026-12-21 00:00:00','published'],
    ['draft','2026-12-14 08:00:00','draft'],
] as [$key,$stamp,$state]) {
    $time=$at($stamp);
    $insert->execute([$ids[$key],$key,'Fixture experience.',$time,$time+3600,$time-3600,$state]);
}
$db->prepare("INSERT INTO club_experience_hosts (experience_id,user_id,organization,review_state) VALUES (?,?,?,'submitted')")
    ->execute([$ids['draft'],$sponsor,'QA sponsor']);
$db->prepare('INSERT INTO club_staff_assignments (experience_id,user_id) VALUES (?,?)')
    ->execute([$ids['later'],$staff['id']]);
$weekEvents=$club->workspaceEvents($owner,false,'','',$week,1);
$check(array_column($weekEvents['items'],'title')===['earlier','draft','later'],'Weekly query sorts by event start and excludes the next Monday');
$groups=ExperienceCalendar::group($week,$weekEvents['items']);
$check(array_column($groups['2026-12-20']['events'],'title')===['later'],'Late Sunday in Eastern time is grouped under Sunday even though it is Monday UTC');
$check(count($club->workspaceEvents($owner,false,$sponsor,'review',null,1)['items'])===1,'Sponsor and review filters work together across all dates');
$check(count($club->workspaceEvents($owner,false,'waterfront','published',$week,1)['items'])===2,'Waterfront filter excludes sponsor submissions');
$check(array_column($club->workspaceEvents($staff,false,'','',$week,1)['items'],'title')===['later'],'Staff calendar only includes assigned events');
$check($club->workspaceEvent($staff,$ids['later'])['id']===$ids['later'],'Staff can open an assigned event');
try { $club->workspaceEvent($staff,$ids['earlier']); throw new RuntimeException('Unassigned event was visible'); }
catch (ClubError $error) { $check($error->status===404,'Direct experience links do not bypass staff assignment'); }
$db->prepare('INSERT INTO club_archived_experiences (experience_id,actor_id,archived_at) VALUES (?,?,?)')
    ->execute([$ids['earlier'],$owner['id'],time()]);
$check(array_column($club->workspaceEvents($owner,true,'','',$week,1)['items'],'title')===['earlier'],'Archive is kept separate from the schedule');
$check(count($club->workspaceEvents($owner,false,'','',$week,1)['items'])===2,'Archived records do not leak into the active schedule');
echo "$checks calendar and experience-scope checks passed.\n";
