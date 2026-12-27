<?php declare(strict_types=1);

/** Organizer contacts are private to the paid sponsor. The club's staff CRM is independent. */
final class HostCrm
{
    public const CATEGORIES = ['guests'=>'Guest list','attendees'=>'Attendees','connections'=>'Connections'];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql,array $params): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function available(array $actor): bool
    {
        if ($this->club->sponsors()->canReviewHosted($actor)) {
            return $this->club->billing()->discoveryPreview($actor);
        }
        if (!$this->club->sponsors()->active($actor) || !$this->club->memberAccess()->active($actor['id'])) return false;
        $now=time();
        return (bool)$this->query("SELECT 1 FROM club_sponsor_terms s
            JOIN club_membership_terms t ON t.offer_id=s.offer_id AND t.user_id=s.user_id
            WHERE s.user_id=? AND s.starts_at<=? AND s.ends_at>? AND t.amount_cents>0
            AND NOT EXISTS (SELECT 1 FROM club_manual_membership_grants g WHERE g.offer_id=s.offer_id AND g.grant_type='complimentary')",
            [$actor['id'],$now,$now])->fetchColumn();
    }

    private function requireAccess(array $actor): void
    {
        if (!$this->available($actor)) throw new ClubError('Guest CRM requires a paid, active sponsor membership.',403);
    }

    public function events(array $actor): array
    {
        $this->requireAccess($actor);
        return $this->query("SELECT e.id,e.title,e.starts_at,e.ends_at,e.method,e.deadline FROM club_experiences e
            JOIN club_experience_hosts h ON h.experience_id=e.id
            WHERE h.user_id=? AND h.review_state='approved' AND e.status='published'
            ORDER BY e.starts_at DESC,e.id",[$actor['id']])->fetchAll();
    }

    /** One row per club account. Removing a connection removes its chat access, not an event registration. */
    public function contacts(array $actor,string $search='',string $category='',string $source=''): array
    {
        $this->requireAccess($actor);
        $id=$actor['id'];
        $rows=$this->query("SELECT u.id,u.name,e.id AS source_id,e.title,e.starts_at,r.checked_in_at,r.status,
            g.reported_at,g.verified_at
            FROM club_experience_hosts h JOIN club_experiences e ON e.id=h.experience_id
            JOIN club_reservations r ON r.experience_id=e.id JOIN club_users u ON u.id=r.user_id
            LEFT JOIN club_host_guests g ON g.experience_id=e.id AND g.user_id=u.id
            WHERE h.user_id=? AND h.review_state='approved' AND e.status='published' AND r.status IN ('confirmed','requested')
            AND u.role='member' AND u.status<>'suspended' AND u.id<>?
            AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=u.id) OR (b.actor_id=u.id AND b.blocked_id=?))
            ORDER BY e.starts_at DESC,e.id",[$id,$id,$id,$id])->fetchAll();
        $contacts=[];
        foreach ($rows as $r) {
            $key=$r['id'];
            if ($source!=='' && $r['source_id']!==$source) continue;
            $contacts[$key] ??= ['id'=>$key,'name'=>$r['name'],'email'=>'','phone'=>'','notes'=>'','category'=>'guests',
                'manual'=>false,'sources'=>[],'payment'=>'','source_id'=>$r['source_id']];
            if ($r['checked_in_at']) $contacts[$key]['category']='attendees';
            $contacts[$key]['sources'][]=$r['title'].' · '.ExperienceCalendar::localDate($r['starts_at']);
            if ($contacts[$key]['source_id']===$r['source_id']) {
                $contacts[$key]['payment']=$r['verified_at']?'Verified by organizer':($r['reported_at']?'Reported by guest':'');
            }
        }
        if (Community::connectionsEnabled() && MemberProfiles::enabled()) {
            $connections=$this->club->community()->connections($actor,false,true);
            foreach (['incoming','accepted','outgoing'] as $state) {
                foreach ($connections[$state] as $person) {
                    $key=$person['id'];
                    if ($source!=='' && !isset($contacts[$key])) continue;
                    $contacts[$key] ??= ['id'=>$key,'name'=>$person['name'],'email'=>'','phone'=>'','notes'=>'',
                        'category'=>'connections','manual'=>false,'sources'=>[],'payment'=>'','source_id'=>null];
                    $contacts[$key]['connection']=$state;
                    $contacts[$key]['has_messages']=$person['has_messages'];
                    $contacts[$key]['avatar']=$person['avatar']??false;
                }
            }
        }
        $manual=$this->query("SELECT c.id,c.name,c.email,c.phone,c.notes,c.category,c.source_id,e.title,e.starts_at
            FROM club_host_contacts c LEFT JOIN club_experience_hosts h ON h.experience_id=c.source_id AND h.user_id=c.owner_id
            LEFT JOIN club_experiences e ON e.id=h.experience_id WHERE c.owner_id=?",[$id])->fetchAll();
        foreach ($manual as $row) {
            if ($source!=='' && $row['source_id']!==$source) continue;
            $row['manual']=true;
            $row['payment']='';
            $row['sources']=$row['title'] ? [$row['title'].' · '.ExperienceCalendar::localDate($row['starts_at'])] : [];
            $contacts[]=$row;
        }
        $results=array_filter($contacts,static function(array $row) use($search,$category):bool {
            if ($category==='connections' && empty($row['connection'])) return false;
            if ($category!=='' && $category!=='connections' && $row['category']!==$category) return false;
            return $search==='' || mb_stripos($row['name'].' '.$row['email'].' '.$row['phone'],$search)!==false;
        });
        usort($results,static fn($a,$b)=>strcasecmp($a['name'],$b['name']));
        return $results;
    }

    public function save(array $actor,array $data): void
    {
        $this->requireAccess($actor);
        $owner=$actor['id'];
        $this->club->rate('host-contact',$owner,80,3600);
        $id=inputText($data,'contact');
        $fields=[];
        foreach (['name'=>140,'email'=>190,'phone'=>40,'notes'=>1000] as $key=>$limit) {
            $value=trim(inputText($data,$key));
            if (mb_strlen($value)>$limit || str_contains($value,"\0") || ($key!=='notes' && preg_match('/\p{C}/u',$value))) {
                throw new ClubError('Check the contact details.');
            }
            $fields[]=$value;
        }
        [$name,$email,$phone]=$fields;
        if ($name==='' || ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL))
            || ($phone!=='' && !preg_match('/\A[0-9+(). -]{7,40}\z/D',$phone))) throw new ClubError('Enter a name and check the email and phone.');
        $category=inputText($data,'category');
        if (!in_array($category,['guests','attendees'],true)) throw new ClubError('Choose a guest category.');
        $source=inputText($data,'source');
        if ($source!=='' && !$this->query("SELECT 1 FROM club_experience_hosts h JOIN club_experiences e ON e.id=h.experience_id
            WHERE h.user_id=? AND e.id=? AND e.status='published' AND e.starts_at<=?",[$owner,$source,time()])->fetchColumn()) {
            throw new ClubError('Choose one of your own previous experiences.',403);
        }
        $values=[...$fields,$category,$source ?: null,time()];
        if ($id==='') {
            $id=Club::issueId();
            $this->query('INSERT INTO club_host_contacts (name,email,phone,notes,category,source_id,updated_at,id,owner_id) VALUES (?,?,?,?,?,?,?,?,?)',
                [...$values,$id,$owner]);
        } else {
            if (!$this->query('SELECT 1 FROM club_host_contacts WHERE id=? AND owner_id=?',[$id,$owner])->fetchColumn()) throw new ClubError('Contact not found.',404);
            $this->query('UPDATE club_host_contacts SET name=?,email=?,phone=?,notes=?,category=?,source_id=?,updated_at=? WHERE id=? AND owner_id=?',
                [...$values,$id,$owner]);
        }
        $this->club->audit($owner,'host_contact_saved',$id);
    }

    public function remove(array $actor,string $id): void
    {
        $this->requireAccess($actor);
        if (!$this->query('DELETE FROM club_host_contacts WHERE id=? AND owner_id=?',[$id,$actor['id']])->rowCount()) throw new ClubError('Contact not found.',404);
        $this->club->audit($actor['id'],'host_contact_removed',$id);
    }

    public function csv(array $actor,string $search,string $category,string $source): string
    {
        $contacts=$this->contacts($actor,$search,$category,$source);
        $out=fopen('php://temp','w+');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['Name','Category','Email','Phone','Experiences','External payment','Notes'],',','"','');
        foreach ($contacts as $row) {
            $values=[$row['name'],self::CATEGORIES[$row['category']],$row['email'],$row['phone'],implode(' | ',$row['sources']),$row['payment'],$row['notes']];
            $safe=array_map(static fn($v)=>preg_match('/\A[\s\x00-\x1f]*[=+@-]/u',$v) ? "'".$v : $v,$values);
            fputcsv($out,$safe,',','"','');
        }
        rewind($out);
        $csv=stream_get_contents($out);
        fclose($out);
        $this->club->audit($actor['id'],'host_contacts_exported',null);
        return $csv;
    }
}
