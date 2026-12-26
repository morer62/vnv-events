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

    public function data(array $viewer,array $directory): array
    {
        $this->requireMember($viewer);
        $id=$viewer['id'];
        $cities=WaterfrontInterestLocation::cities();
        $city=(string)$this->query('SELECT city FROM club_community_locations WHERE user_id=?',[$id])->fetchColumn();
        $center=$city ?: $this->query('SELECT city FROM club_website_requests WHERE email=? ORDER BY received_at DESC LIMIT 1',[$viewer['email']])->fetchColumn();
        if (!isset($cities[$center])) {
            $county=$this->query('SELECT county FROM club_member_regions WHERE user_id=?',[$id])->fetchColumn();
            $center=match($county) { 'Miami-Dade'=>'Miami', 'Palm Beach'=>'Boca Raton', default=>'Fort Lauderdale' };
        }
        $active=MemberAccess::activeSql('u',time());
        $people=$this->query("SELECT u.id,u.name,l.city FROM club_users u
            JOIN club_profile_links p ON p.user_id=u.id JOIN club_community_locations l ON l.user_id=u.id
            WHERE $active AND NOT EXISTS (SELECT 1 FROM club_sponsor_profiles sp WHERE sp.user_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=u.id AND b.blocked_id=?) OR (b.actor_id=? AND b.blocked_id=u.id))
            ORDER BY u.name",[$id,$id])->fetchAll();
        $profiles=[];
        foreach ($people as $person) {
            if (!isset($cities[$person['city']])) continue;
            $profiles[]=['name'=>$person['name'],'city'=>$person['city'],'type'=>'member',
                'url'=>$person['id']===$id?'?view=club-profile':'?view=member-profile&member='.$person['id']];
        }
        $sponsors=array_column($directory,null,'user_id');
        $unplaced=[];
        if ($sponsors) {
            $params=array_keys($sponsors);
            $in=implode(',',array_fill(0,count($params),'?'));
            $locations=$this->query("SELECT u.id,l.city,CASE WHEN d.show_address=1 THEN d.business_address END AS address
                FROM club_users u LEFT JOIN club_community_locations l ON l.user_id=u.id
                LEFT JOIN club_sponsor_details d ON d.user_id=u.id
                WHERE u.id IN ($in)",$params)->fetchAll();
            foreach ($locations as $row) {
                $place=$row['city'];
                // A sponsor can override or hide a pin derived from its shared business address.
                if ($place===null && $row['address']) {
                    foreach (array_reverse(explode(',',$row['address'])) as $part) {
                        $candidate=trim($part);
                        if (isset($cities[$candidate])) { $place=$candidate; break; }
                    }
                }
                if ($row['id']===$id && isset($cities[$place])) $city=$center=$place;
                $entry=['name'=>$sponsors[$row['id']]['organization'],'type'=>'sponsor',
                    'url'=>'?view=sponsors&person='.$row['id']];
                if (isset($cities[$place])) $profiles[]=$entry+['city'=>$place];
                else $unplaced[]=$entry;
            }
        }
        ksort($cities);
        return compact('cities','center','city','profiles','unplaced')+['sponsor'=>isset($sponsors[$id])];
    }
}
