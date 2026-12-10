<?php
declare(strict_types=1);

/** Waterfront-only CRM, using the VNV category/lead/status-history workflow. */
final class Crm
{
    private const TYPES = ['category'=>'club_crm_categories','stage'=>'club_crm_stages','status'=>'club_crm_statuses'];
    private const LANGUAGES = ['english','spanish','portuguese','french','other'];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $args=[]): PDOStatement
    {
        $statement=$this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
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
            $result[$type]=$this->query('SELECT id,name'.($type==='stage'?',sort_order':'').' FROM '.$table.' ORDER BY '.($type==='stage'?'sort_order,':'').'name')->fetchAll();
        return $result;
    }

    public function saveOption(array $actor, array $data): string
    {
        $this->club->staffOnly($actor);
        $type=self::value($data['type'] ?? '',20,'CRM type',true);
        $table=self::table($type);
        $id=self::value($data['id'] ?? '',32,'CRM option ID');
        $name=self::value($data['name'] ?? '',120,$type.' name',true);
        $order=0;
        if ($type==='stage') {
            $raw=(string)($data['sort_order'] ?? '0');
            if (!preg_match('/\A[0-9]{1,4}\z/',$raw)) throw new ClubError('Choose a valid stage order.');
            $order=(int)$raw;
        }
        $duplicate=$this->query('SELECT id FROM '.$table.' WHERE LOWER(name)=LOWER(?)',[$name])->fetchColumn();
        if ($duplicate && $duplicate!==$id) throw new ClubError('This '.$type.' already exists.',409);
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
        $this->club->audit($actor['id'],'crm_'.$type.'_saved',$id);
        return $id;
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
        $lead=$this->query('SELECT * FROM club_crm_leads WHERE id=?',[$id])->fetch();
        return $lead ?: throw new ClubError('CRM lead not found.',404);
    }

    public function leads(array $actor, array $filters=[]): array
    {
        $this->club->staffOnly($actor);
        $archived=($filters['archived'] ?? '')==='1' ? 1 : 0;
        $search=trim((string)($filters['search'] ?? ''));
        if (strlen($search)>120) throw new ClubError('Search is too long.');
        $like='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';
        $conditions=['l.archived=?']; $args=[$archived];
        if ($search!=='') { $conditions[]="(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)"; array_push($args,$like,$like,$like); }
        foreach (['category','stage','status'] as $key) if (!empty($filters[$key])) {
            $conditions[]='l.'.$key.'_id=?'; $args[]=self::value($filters[$key],32,$key);
        }
        return $this->query('SELECT l.*,c.name AS category_name,s.name AS stage_name,t.name AS status_name
            FROM club_crm_leads l JOIN club_crm_categories c ON c.id=l.category_id
            JOIN club_crm_stages s ON s.id=l.stage_id JOIN club_crm_statuses t ON t.id=l.status_id
            WHERE '.implode(' AND ',$conditions).' ORDER BY l.updated_at DESC,l.id DESC LIMIT 200',$args)->fetchAll();
    }

    public function saveLead(array $actor, array $data): string
    {
        $this->club->staffOnly($actor);
        $id=self::value($data['lead'] ?? '',32,'lead ID');
        $name=self::value($data['name'] ?? '',140,'lead name',true);
        $email=strtolower(self::value($data['email'] ?? '',190,'email',true));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new ClubError('Enter a valid email.');
        $phone=self::value($data['phone'] ?? '',40,'phone',true);
        $address=self::value($data['address'] ?? '',300,'address');
        $language=self::value($data['language'] ?? 'english',20,'language');
        if (!in_array($language,self::LANGUAGES,true)) throw new ClubError('Choose a valid language.');
        $comments=self::value($data['comments'] ?? '',1000,'notes');
        $note=self::value($data['change_note'] ?? '',1000,'change note');
        $category=self::value($data['category'] ?? '',32,'category',true);
        $stage=self::value($data['stage'] ?? '',32,'stage',true);
        $status=self::value($data['status'] ?? '',32,'status',true);
        $this->optionName('category',$category);
        $stageName=$this->optionName('stage',$stage);
        $statusName=$this->optionName('status',$status);
        $previous=$id!=='' ? $this->lead($actor,$id) : null;
        $duplicate=$this->query('SELECT id FROM club_crm_leads WHERE LOWER(email)=LOWER(?)',[$email])->fetchColumn();
        if ($duplicate && $duplicate!==$id) throw new ClubError('A lead with this email already exists.',409);
        $now=time();
        $this->db->beginTransaction();
        try {
            if ($previous) {
                $this->query('UPDATE club_crm_leads SET name=?,email=?,phone=?,address=?,language=?,comments=?,category_id=?,stage_id=?,status_id=?,updated_by=?,updated_at=? WHERE id=?',
                    [$name,$email,$phone,$address,$language,$comments,$category,$stage,$status,$actor['id'],$now,$id]);
            } else {
                $id=Club::issueId();
                $this->query('INSERT INTO club_crm_leads (id,name,email,phone,address,language,comments,category_id,stage_id,status_id,archived,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,?,?,?,?)',
                    [$id,$name,$email,$phone,$address,$language,$comments,$category,$stage,$status,$actor['id'],$actor['id'],$now,$now]);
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
