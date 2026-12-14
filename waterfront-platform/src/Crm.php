<?php
declare(strict_types=1);

/** Waterfront-only CRM, using the VNV category/lead/status-history workflow. */
final class Crm
{
    private const TYPES = ['category'=>'club_crm_categories','stage'=>'club_crm_stages','status'=>'club_crm_statuses'];
    private const LANGUAGES = ['english','spanish','portuguese','french','other'];
    public const GROUPS = ['partners'=>'Sponsors & Media','members'=>'Members'];
    public const PROFILES = ['sponsor'=>'Sponsor','media'=>'Media','member'=>'Member'];
    public const STATUS_DEFAULTS = ['To Be Contacted','Contacted','Follow-up','Responded','Interested','Not interested','Closed'];
    private const PROFILE_FIELDS = [
        'sponsor'=>[
            'priority'=>['Priority','text',40],
            'organization'=>['Business','text',150], 'website'=>['Website / booking','url',300],
            'instagram'=>['Instagram','text',160], 'experience'=>['Proposed experience','textarea',900],
            'verification'=>['Verification','textarea',900],
            'follow_up'=>['Follow-up date','date',10],
        ],
        'media'=>[
            'rank'=>['Top 10 rank','number',2],
            'organization'=>['Outlet','text',150], 'contact_role'=>['Role','text',120],
            'direct_contact'=>['Direct contact','text',300], 'pitch'=>['Pitch angle','textarea',900],
            'verification'=>['Verification note','textarea',900],
            'last_contact'=>['Date contacted','date',10], 'follow_up'=>['Follow-up date','date',10],
        ],
        'member'=>[
            'city_county'=>['City / county','text',150], 'referral'=>['Referral / source','text',160],
            'consented_contact'=>['Public handle or consented contact','text',300],
            'prospect_type'=>['Prospect type','text',100], 'priority'=>['Priority','text',40],
            'invitation_type'=>['Invitation type','text',100],
            'rsvp'=>['RSVP','select',30,['Pending','Accepted','Declined','Attended','No show']],
            'membership_status'=>['Membership status (CRM only)','select',30,['Prospect','Invited','Application pending','Approved','Active','Not pursuing']],
            'last_contact'=>['Last contact','date',10], 'follow_up'=>['Follow-up date','date',10],
        ],
    ];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $args=[]): PDOStatement
    {
        $statement=$this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    public static function group(?string $profile): string
    {
        return match($profile) { 'sponsor','media'=>'partners','member'=>'members',default=>'' };
    }

    public static function fields(?string $profile): array
    {
        return self::PROFILE_FIELDS[$profile] ?? [];
    }

    /** Seed starting lists once, retaining IDs, custom options and all leads. */
    public static function install(PDO $db): void
    {
        $prefix = $db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
        $id = static fn(string $type,string $name): string => substr(hash('sha256','waterfront-crm:'.$type.':'.$name),0,32);
        foreach (['category'=>['Sponsors','Media','Founding Mom Prospects'], 'stage'=>['Outreach','Conversation','Decision'], 'status'=>self::STATUS_DEFAULTS] as $type=>$labels) {
            $table = self::table($type);
            // A renamed/default entry must never be re-inserted on later deployments.
            $lookup = $db->prepare('SELECT id FROM '.$table.' WHERE id=? OR LOWER(name)=LOWER(?) ORDER BY CASE WHEN id=? THEN 0 ELSE 1 END');
            foreach ($labels as $i=>$name) {
                $key = $id($type,$name);
                $checked = $db->prepare('SELECT 1 FROM club_crm_defaults WHERE default_id=?');
                $checked->execute([$key]);
                if ($checked->fetchColumn()) continue;
                $lookup->execute([$key,$name,$key]);
                $existing = $lookup->fetchColumn();
                if ($existing===false) {
                    $db->prepare("$prefix INTO $table (id,name,created_at".($type==='stage'?',sort_order':'').') VALUES (?,?,?'.($type==='stage'?',?':'').')')
                        ->execute($type==='stage'?[$key,$name,time(),10+10*$i]:[$key,$name,time()]);
                    $lookup->execute([$key,$name,$key]);
                    $existing = $lookup->fetchColumn();
                }
                if ($type==='category' && $existing) {
                    $db->prepare("$prefix INTO club_crm_category_profiles (category_id,profile) VALUES (?,?)")
                        ->execute([$existing,['sponsor','media','member'][$i]]);
                }
                if ($existing) $db->prepare("$prefix INTO club_crm_defaults (default_id) VALUES (?)")->execute([$key]);
            }
        }
    }

    private static function value(mixed $input, int $max, string $label, bool $required=false): string
    {
        if (!is_string($input)) throw new ClubError('Enter a valid '.$label.'.');
        $value=trim($input);
        if (($required && $value==='') || strlen($value)>$max || str_contains($value,"\0"))
            throw new ClubError('Enter a valid '.$label.'.');
        return $value;
    }

    private static function table(string $type): string
    {
        return self::TYPES[$type] ?? throw new ClubError('Choose category, stage or status.');
    }

    public function options(array $actor): array
    {
        $this->club->staffOnly($actor);
        $result=[];
        foreach (self::TYPES as $type=>$table)
            $result[$type]=$this->query($type==='category'
                ? 'SELECT c.id,c.name,COALESCE(p.profile,\'\') AS profile FROM club_crm_categories c LEFT JOIN club_crm_category_profiles p ON p.category_id=c.id ORDER BY c.name'
                : 'SELECT id,name'.($type==='stage'?',sort_order':'').' FROM '.$table.' ORDER BY '.($type==='stage'?'sort_order,':'').'name')->fetchAll();
        return $result;
    }

    public function saveOption(array $actor, array $data): string
    {
        $this->club->staffOnly($actor);
        $type=self::value($data['type'] ?? '',20,'CRM type',true);
        $table=self::table($type);
        $id=self::value($data['id'] ?? '',32,'CRM option ID');
        $name=self::value($data['name'] ?? '',120,$type.' name',true);
        $profile = $type==='category' ? self::value($data['profile'] ?? '',12,'contact profile') : '';
        if ($profile!=='' && !isset(self::PROFILES[$profile])) throw new ClubError('Choose a valid contact profile.');
        $order=0;
        if ($type==='stage') {
            $raw=(string)($data['sort_order'] ?? '0');
            if (!preg_match('/\A[0-9]{1,4}\z/',$raw)) throw new ClubError('Choose a valid stage order.');
            $order=(int)$raw;
        }
        $duplicate=$this->query('SELECT id FROM '.$table.' WHERE LOWER(name)=LOWER(?)',[$name])->fetchColumn();
        if ($duplicate && $duplicate!==$id) throw new ClubError('This '.$type.' already exists.',409);
        $this->db->beginTransaction();
        try {
        $currentProfile = $type==='category' && $id!=='' ? $this->profile($id) : '';
        if ($currentProfile!=='' && $profile!=='' && $currentProfile!==$profile
            && $this->query('SELECT 1 FROM club_crm_leads WHERE category_id=?',[$id])->fetchColumn()) {
            throw new ClubError('Move leads to a different subcategory before changing this form type.',409);
        }
        if ($id==='') {
            $id=Club::issueId();
            $this->query('INSERT INTO '.$table.' (id,name'.($type==='stage'?',sort_order':'').',created_at) VALUES (?,?'.($type==='stage'?',?':'').',?)',
                $type==='stage'?[$id,$name,$order,time()]:[$id,$name,time()]);
        } else {
            if (!preg_match('/\A[a-f0-9]{32}\z/',$id)
                || !$this->query('SELECT 1 FROM '.$table.' WHERE id=?',[$id])->fetchColumn()) throw new ClubError('CRM option not found.',404);
            $this->query('UPDATE '.$table.' SET name=?'.($type==='stage'?',sort_order=?':'').' WHERE id=?',
                $type==='stage'?[$name,$order,$id]:[$name,$id]);
        }
        if ($profile!=='' && $profile!==$currentProfile) {
            if ($currentProfile!=='') $this->query('UPDATE club_crm_category_profiles SET profile=? WHERE category_id=?',[$profile,$id]);
            else $this->query('INSERT INTO club_crm_category_profiles (category_id,profile) VALUES (?,?)',[$id,$profile]);
        }
        $this->club->audit($actor['id'],'crm_'.$type.'_saved',$id);
        $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $id;
    }

    private function profile(string $category): string
    {
        return (string)$this->query('SELECT profile FROM club_crm_category_profiles WHERE category_id=?',[$category])->fetchColumn();
    }

    private static function presentLead(array $lead): array
    {
        // Preserve the legacy non-null unique column; no placeholder is displayed or used for contact.
        if ($lead['email']===$lead['id'].'@crm.invalid') $lead['email']='';
        $lead['fields']=json_decode((string)($lead['detail_fields'] ?? ''),true) ?: [];
        unset($lead['detail_fields']);
        return $lead;
    }

    private function optionName(string $type, string $id): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/',$id)) throw new ClubError('Choose a valid '.$type.'.');
        $name=$this->query('SELECT name FROM '.self::table($type).' WHERE id=?',[$id])->fetchColumn();
        if ($name===false) throw new ClubError('Choose a valid '.$type.'.');
        return (string)$name;
    }

    public function lead(array $actor, string $id): array
    {
        $this->club->staffOnly($actor);
        $lead=$this->query("SELECT l.*,COALESCE(p.profile,'') AS profile,d.fields AS detail_fields FROM club_crm_leads l
            LEFT JOIN club_crm_category_profiles p ON p.category_id=l.category_id
            LEFT JOIN club_crm_lead_details d ON d.lead_id=l.id WHERE l.id=?",[$id])->fetch();
        return $lead ? self::presentLead($lead) : throw new ClubError('CRM lead not found.',404);
    }

    public function leads(array $actor, array $filters=[]): array
    {
        $this->club->staffOnly($actor);
        $archived=($filters['archived'] ?? '')==='1' ? 1 : 0;
        $search=trim((string)($filters['search'] ?? ''));
        if (strlen($search)>120) throw new ClubError('Search is too long.');
        $like='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';
        $conditions=['l.archived=?']; $args=[$archived];
        if ($search!=='') { $conditions[]="(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR d.fields LIKE ?)"; array_push($args,$like,$like,$like,$like); }
        if (($filters['group'] ?? '')==='partners') $conditions[]="p.profile IN ('sponsor','media')";
        if (($filters['group'] ?? '')==='members') $conditions[]="p.profile='member'";
        foreach (['category','stage','status'] as $key) if (!empty($filters[$key])) {
            $conditions[]='l.'.$key.'_id=?'; $args[]=self::value($filters[$key],32,$key);
        }
        return array_map(self::presentLead(...),$this->query("SELECT l.*,c.name AS category_name,s.name AS stage_name,t.name AS status_name,
            COALESCE(p.profile,'') AS profile,d.fields AS detail_fields
            FROM club_crm_leads l JOIN club_crm_categories c ON c.id=l.category_id
            JOIN club_crm_stages s ON s.id=l.stage_id JOIN club_crm_statuses t ON t.id=l.status_id
            LEFT JOIN club_crm_category_profiles p ON p.category_id=c.id
            LEFT JOIN club_crm_lead_details d ON d.lead_id=l.id
            WHERE ".implode(' AND ',$conditions).' ORDER BY l.updated_at DESC,l.id DESC LIMIT 200',$args)->fetchAll());
    }

    public function saveLead(array $actor, array $data): string
    {
        $this->club->staffOnly($actor);
        $id=self::value($data['lead'] ?? '',32,'lead ID');
        $name=self::value($data['name'] ?? '',140,'lead name',true);
        $email=strtolower(self::value($data['email'] ?? '',190,'email'));
        if ($email!=='' && (!filter_var($email,FILTER_VALIDATE_EMAIL) || str_ends_with($email,'@crm.invalid')))
            throw new ClubError('Enter a valid email.');
        $phone=self::value($data['phone'] ?? '',40,'phone');
        $address=self::value($data['address'] ?? '',300,'address');
        $language=self::value($data['language'] ?? 'english',20,'language');
        if (!in_array($language,self::LANGUAGES,true)) throw new ClubError('Choose a valid language.');
        $comments=self::value($data['comments'] ?? '',1000,'notes');
        $note=self::value($data['change_note'] ?? '',1000,'change note');
        $category=self::value($data['category'] ?? '',32,'category',true);
        $stage=self::value($data['stage'] ?? '',32,'stage',true);
        $status=self::value($data['status'] ?? '',32,'status',true);
        $this->optionName('category',$category);
        $profile=$this->profile($category);
        $stageName=$this->optionName('stage',$stage);
        $statusName=$this->optionName('status',$status);
        if ($profile==='' && ($email==='' || $phone==='')) throw new ClubError('Enter an email and phone for an unclassified lead.');
        $now=time();
        $this->db->beginTransaction();
        try {
            if ($id!=='') $this->query('UPDATE club_crm_leads SET id=id WHERE id=?',[$id]);
            $previous=$id!=='' ? $this->lead($actor,$id) : null;
            if (!$previous) $id=Club::issueId();
            $fields=$previous['fields'] ?? [];
            $newFields=$data['profile_fields'][$profile] ?? $data['fields'] ?? [];
            if (!is_array($newFields)) throw new ClubError('Enter valid contact details.');
            foreach (self::fields($profile) as $key=>[$label,$kind,$size]) {
                if (!array_key_exists($key,$newFields)) continue;
                $value=self::value($newFields[$key],$size,$label);
                if ($value!=='') {
                    if ($kind==='date') {
                        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
                        if (!$date || $date->format('Y-m-d')!==$value) throw new ClubError('Enter a valid '.$label.'.');
                    } elseif ($kind==='url' && (!filter_var($value,FILTER_VALIDATE_URL)
                        || !in_array(parse_url($value,PHP_URL_SCHEME),['http','https'],true))) {
                        throw new ClubError('Enter an HTTP or HTTPS website.');
                    } elseif ($kind==='number' && !preg_match('/\A(?:[1-9]|10)\z/',$value)) {
                        throw new ClubError('Use a rank from 1 to 10.');
                    } elseif ($kind==='select' && !in_array($value,self::fields($profile)[$key][3],true)) {
                        throw new ClubError('Choose a valid '.$label.'.');
                    }
                }
                if ($value==='') unset($fields[$key]); else $fields[$key]=$value;
            }
            if ($profile==='member' && array_key_exists('owner_id',$newFields)) {
                $owner=self::value($newFields['owner_id'],32,'CRM contact owner');
                if ($owner!=='' && ($fields['owner_id'] ?? '')!==$owner && !isset($this->owners($actor)[$owner])) {
                    throw new ClubError('Choose an active Waterfront staff owner.');
                }
                if ($owner==='') unset($fields['owner_id']); else $fields['owner_id']=$owner;
            }
            $email=$email!=='' ? $email : $id.'@crm.invalid';
            $duplicate=$this->query('SELECT id FROM club_crm_leads WHERE LOWER(email)=LOWER(?)',[$email])->fetchColumn();
            if ($duplicate && $duplicate!==$id) throw new ClubError('A lead with this email already exists.',409);
            if ($previous) {
                $this->query('UPDATE club_crm_leads SET name=?,email=?,phone=?,address=?,language=?,comments=?,category_id=?,stage_id=?,status_id=?,updated_by=?,updated_at=? WHERE id=?',
                    [$name,$email,$phone,$address,$language,$comments,$category,$stage,$status,$actor['id'],$now,$id]);
            } else {
                $this->query('INSERT INTO club_crm_leads (id,name,email,phone,address,language,comments,category_id,stage_id,status_id,archived,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,?,?,?,?)',
                    [$id,$name,$email,$phone,$address,$language,$comments,$category,$stage,$status,$actor['id'],$actor['id'],$now,$now]);
            }
            if ($fields || !empty($previous['fields'])) {
                $json=json_encode($fields,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if ($this->query('SELECT 1 FROM club_crm_lead_details WHERE lead_id=?',[$id])->fetchColumn())
                    $this->query('UPDATE club_crm_lead_details SET fields=? WHERE lead_id=?',[$json,$id]);
                else $this->query('INSERT INTO club_crm_lead_details (lead_id,fields) VALUES (?,?)',[$id,$json]);
            }
            if (!$previous || $previous['stage_id']!==$stage || $previous['status_id']!==$status || $note!=='') {
                $oldStage=$previous ? $this->optionName('stage',$previous['stage_id']) : '';
                $oldStatus=$previous ? $this->optionName('status',$previous['status_id']) : '';
                $revision=1+(int)$this->query('SELECT MAX(revision) FROM club_crm_history WHERE lead_id=?',[$id])->fetchColumn();
                $this->query('INSERT INTO club_crm_history (id,lead_id,revision,old_stage,new_stage,old_status,new_status,note,actor_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [Club::issueId(),$id,$revision,$oldStage,$stageName,$oldStatus,$statusName,$note,$actor['id'],$now]);
            }
            $this->club->audit($actor['id'],'crm_lead_saved',$id);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
        return $id;
    }

    public function owners(array $actor): array
    {
        $this->club->staffOnly($actor);
        return $this->query("SELECT id,name FROM club_users WHERE role IN ('admin','staff') AND status='active' AND verified_at IS NOT NULL ORDER BY name")
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function archive(array $actor, string $id, bool $archived): void
    {
        $lead=$this->lead($actor,$id);
        $this->query('UPDATE club_crm_leads SET archived=?,updated_by=?,updated_at=? WHERE id=?',[$archived?1:0,$actor['id'],time(),$id]);
        $this->club->audit($actor['id'],$archived?'crm_lead_archived':'crm_lead_restored',$lead['id']);
    }

    public function history(array $actor, string $id): array
    {
        $this->lead($actor,$id);
        return $this->query('SELECT h.*,u.name AS actor_name FROM club_crm_history h JOIN club_users u ON u.id=h.actor_id WHERE h.lead_id=? ORDER BY h.revision DESC',[$id])->fetchAll();
    }
}
