<?php declare(strict_types=1);

use App\Services\WaterfrontInterestLocation;

require_once dirname(__DIR__,2).'/src/Services/WaterfrontInterestLocation.php';

final class CommunityMap
{
    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql,array $params): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private function requireMember(array $viewer): void
    {
        if (!MemberProfiles::enabled() || $viewer['role']!=='member' || !$this->club->memberAccess()->active($viewer['id'])) {
            throw new ClubError('An active club membership is required.',403);
        }
    }

    public function save(array $viewer,string $city): void
    {
        $this->requireMember($viewer);
        $id=$viewer['id'];
        $this->club->rate('community-location',$id,20,3600);
        $sponsor=$this->club->sponsors()->profile($viewer);
        if ($city==='' && !$sponsor) {
            $this->query('DELETE FROM club_community_locations WHERE user_id=?',[$id]);
            return;
        }
        if ($city!=='' && !isset(WaterfrontInterestLocation::cities()[$city])) throw new ClubError('Choose a city in South Florida.');
        if ($city!=='' && $sponsor && !$this->club->sponsors()->active($viewer)) throw new ClubError('Your organization needs approval first.',403);
        $this->db->beginTransaction();
        try {
            if (!$sponsor) $this->club->memberProfiles()->shareLink($viewer,true);
            $suffix=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
                ? 'ON DUPLICATE KEY UPDATE city=VALUES(city)' : 'ON CONFLICT(user_id) DO UPDATE SET city=excluded.city';
            $this->query('INSERT INTO club_community_locations (user_id,city) VALUES (?,?) '.$suffix,[$id,$city]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Only share a known city center. Venue names and private addresses are never coordinates. */
    private static function cityFor(string $address, array $cities): ?string
    {
        $parts=array_reverse(explode(',',$address));
        foreach ($parts as $part) {
            $part=trim($part);
            foreach ($cities as $city=>$_) {
                if (strcasecmp($city,$part)===0) return $city;
            }
        }
        return null;
    }

    public function data(array $viewer,array $directory,array $experiences=[],bool $preview=false): array
    {
        if (!$preview) {
            $this->requireMember($viewer);
        } elseif (!MemberProfiles::enabled() || !$this->club->billing()->discoveryPreview($viewer)) {
            throw new ClubError('An active club membership is required.',403);
        }
        $id=$viewer['id'];
        $cities=WaterfrontInterestLocation::cities();
        $city=(string)$this->query('SELECT city FROM club_community_locations WHERE user_id=?',[$id])->fetchColumn();
        $center=$city ?: $this->query('SELECT city FROM club_website_requests WHERE email=? ORDER BY received_at DESC LIMIT 1',[$viewer['email']])->fetchColumn();
        if (!isset($cities[$center])) {
            $county=$this->query('SELECT county FROM club_member_regions WHERE user_id=?',[$id])->fetchColumn();
            $center=match($county) { 'Miami-Dade'=>'Miami', 'Palm Beach'=>'Boca Raton', default=>'Fort Lauderdale' };
        }
        $active=MemberAccess::activeSql('u',time());
        $people=$preview?[]:$this->query("SELECT u.id,u.name,l.city,
            EXISTS (SELECT 1 FROM club_profile_details d JOIN club_profile_images i ON i.user_id=d.user_id
                WHERE d.user_id=u.id AND d.share_with_attendees=1 AND i.slot=0) AS shared_avatar
            FROM club_users u
            JOIN club_profile_links p ON p.user_id=u.id JOIN club_community_locations l ON l.user_id=u.id
            WHERE $active AND NOT EXISTS (SELECT 1 FROM club_sponsor_profiles sp WHERE sp.user_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))
            ORDER BY u.name",[$id,$id])->fetchAll();
        $profiles=[];
        foreach ($people as $person) {
            if (!isset($cities[$person['city']])) continue;
            $profiles[]=['name'=>$person['name'],'city'=>$person['city'],'type'=>'member',
                'photo'=>$person['shared_avatar'] ? '?view=profile-photo&id='.$person['id'].'&slot=0' : '',
                'url'=>MemberProfiles::url($person['id'])];
        }
        $sponsors=$preview?[]:array_column($directory,null,'user_id');
        $unplaced=[];
        $events=[];
        $hostCategories=[];
        if ($experiences) {
            // Limit the lookup to the member's published discovery feed, never the host's drafts.
            $ids=array_column($experiences,'id');
            $in=implode(',',array_fill(0,count($ids),'?'));
            $addresses=$this->query("SELECT e.id,a.address FROM club_experiences e
                LEFT JOIN club_experience_addresses a ON a.experience_id=e.id
                LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id
                WHERE e.id IN ($in) AND e.status='published' AND e.ends_at>? AND ar.experience_id IS NULL",
                [...$ids,time()])->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($experiences as $event) {
                $eventId=$event['id'];
                if (!array_key_exists($eventId,$addresses)) continue;
                $place=self::cityFor((string)$addresses[$eventId],$cities) ?? self::cityFor($event['location'],$cities);
                $host=$sponsors[$event['host_id']??'']??null;
                if ($host) $hostCategories[$host['user_id']][$event['category']]=true;
                $entry=['name'=>$event['title'],'type'=>'experience','category'=>$event['category'],
                    'photo'=>!empty($event['has_cover']) ? '?view=experience-photo&id='.$eventId.'&slot=0' : '',
                    'day'=>ExperienceCalendar::localTime($event['starts_at'])->format('Y-m-d'),
                    'date'=>ExperienceCalendar::localDate($event['starts_at']),
                    'following'=>(bool)($host['following']??false),
                    'url'=>'?view=experiences&details='.$eventId.'#discover-details'];
                $events[]=$event;
                if ($place) $profiles[]=$entry+['city'=>$place];
                else $unplaced[]=$entry;
            }
        }
        if ($sponsors) {
            $params=array_keys($sponsors);
            $in=implode(',',array_fill(0,count($params),'?'));
            $locations=$this->query("SELECT u.id,l.city,CASE WHEN d.show_address=1 THEN d.business_address END AS address,
                CASE WHEN d.show_photo=1 AND d.photo IS NOT NULL THEN 1 ELSE 0 END AS shared_photo
                FROM club_users u LEFT JOIN club_community_locations l ON l.user_id=u.id
                LEFT JOIN club_sponsor_details d ON d.user_id=u.id
                WHERE u.id IN ($in)",$params)->fetchAll();
            foreach ($locations as $row) {
                $place=$row['city'];
                // A sponsor can override or hide a pin derived from its shared business address.
                if ($place===null && $row['address']) $place=self::cityFor($row['address'],$cities);
                if ($row['id']===$id && isset($cities[$place])) $city=$center=$place;
                $entry=['name'=>$sponsors[$row['id']]['organization'],'type'=>'sponsor',
                    'photo'=>$row['shared_photo'] ? '?view=sponsor-photo&id='.$row['id'] : '',
                    'following'=>(bool)$sponsors[$row['id']]['following'],
                    'categories'=>array_keys($hostCategories[$row['id']]??[]),
                    'url'=>MemberProfiles::url($row['id'])];
                if (isset($cities[$place])) $profiles[]=$entry+['city'=>$place];
                else $unplaced[]=$entry;
            }
        }
        ksort($cities);
        return compact('cities','center','city','profiles','unplaced','events','preview')+['sponsor'=>isset($sponsors[$id])];
    }
}
