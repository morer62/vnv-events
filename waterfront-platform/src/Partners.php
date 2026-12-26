<?php
declare(strict_types=1);

/** Curated member directory; commercial CRM and paid offers stay separate. */
final class Partners
{
    public const SUMMARY_LIMIT = 500;

    public static function suggestedSummary(string $description): string
    {
        $text = str_replace(['<br>', '</p>', '</li>'], ' ', wfRich($description));
        $plain = trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'));
        return mb_strlen($plain) <= self::SUMMARY_LIMIT ? $plain : '';
    }

    public const CATEGORIES = [
        'beauty-wellness' => ['Beauty & Wellness', 'Spas, hair salons, nail studios and aesthetic treatments.'],
        'fitness-lifestyle' => ['Fitness & Lifestyle', 'Yoga, Pilates and boutique fitness studios.'],
        'dining-social' => ['Dining & Social', 'Restaurants, cafés and brunch destinations.'],
        'shopping-lifestyle' => ['Shopping & Lifestyle', 'Fashion boutiques, accessories and personalized lifestyle experiences.'],
    ];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function query(string $sql, array $args=[]): PDOStatement
    {
        $statement=$this->db->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    private function seedCategories(): void
    {
        $insert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'INSERT IGNORE INTO club_partner_categories (slug,description,sort_order) VALUES (?,?,?)'
            : 'INSERT OR IGNORE INTO club_partner_categories (slug,description,sort_order) VALUES (?,?,?)';
        $position=10;
        foreach (self::CATEGORIES as $slug=>[, $description]) {
            $this->query($insert,[$slug,$description,$position]);
            $position+=10;
        }
    }

    private static function short(string $value, int $max, string $label, bool $required=true): string
    {
        $value=trim($value);
        if (($required && $value==='') || strlen($value)>$max || str_contains($value,"\0"))
            throw new ClubError('Enter a valid '.$label.'.');
        return $value;
    }

    private static function url(string $value, bool $image=false): string
    {
        $value=trim($value);
        if ($value==='') return '';
        if (strlen($value)>500 || !filter_var($value,FILTER_VALIDATE_URL) || parse_url($value,PHP_URL_SCHEME)!=='https'
            || parse_url($value,PHP_URL_USER) || parse_url($value,PHP_URL_PASS))
            throw new ClubError('Use a valid HTTPS link.');
        if ($image) {
            $host=strtolower((string)parse_url($value,PHP_URL_HOST));
            $path=(string)parse_url($value,PHP_URL_PATH);
            if (!($host==='res.cloudinary.com' && str_contains($path,'/image/upload/'))
                && !($host==='waterfront.vnvevents.com' && str_starts_with($path,'/media/')))
                throw new ClubError('Images must use the Waterfront media or approved Cloudinary image host.');
        }
        return $value;
    }

    private static function order(mixed $value): int
    {
        if (!is_scalar($value) || !preg_match('/\A[0-9]{1,4}\z/',(string)$value) || (int)$value>1000)
            throw new ClubError('Choose a display order from 0 to 1000.');
        return (int)$value;
    }

    private static function canShowLinkedAccount(): string
    {
        return "(NOT EXISTS (SELECT 1 FROM club_partner_accounts pa WHERE pa.partner_id=p.id)
            OR EXISTS (SELECT 1 FROM club_partner_accounts pa JOIN club_users u ON u.id=pa.user_id
                JOIN club_sponsor_profiles s ON s.user_id=u.id WHERE pa.partner_id=p.id AND u.role='member'
                AND u.verified_at IS NOT NULL AND u.status<>'suspended' AND s.state='approved'))";
    }

    private function directory(bool $all): array
    {
        $this->seedCategories();
        $categories=$this->query('SELECT slug,description,image_url,sort_order FROM club_partner_categories ORDER BY sort_order,slug')->fetchAll();
        $accountColumns = $all ? ", pa.user_id AS account_id, u.email AS account_email, CASE WHEN ".self::canShowLinkedAccount()." THEN 1 ELSE 0 END AS account_available" : '';
        $accountJoin = $all ? ' LEFT JOIN club_partner_accounts pa ON pa.partner_id=p.id LEFT JOIN club_users u ON u.id=pa.user_id' : '';
        $partners=$this->query('SELECT p.id,p.category_slug,p.name,p.summary,p.area,p.benefit,p.website,p.logo_url,p.status,p.sort_order,
            (SELECT COUNT(*) FROM club_partner_logos l WHERE l.partner_id=p.id) AS uploaded_logo
            '.$accountColumns.' FROM club_partners p'.$accountJoin.($all?'':" WHERE p.status='published' AND ".self::canShowLinkedAccount())
            .' ORDER BY p.sort_order,p.name,p.id')->fetchAll();
        $byCategory=[];
        foreach ($partners as $partner) {
            if ($partner['uploaded_logo']) $partner['logo_url']='?view=partner-logo&id='.rawurlencode($partner['id']);
            $byCategory[$partner['category_slug']][]=$partner;
        }
        foreach ($categories as &$category) {
            $category['title']=self::CATEGORIES[$category['slug']][0];
            $category['partners']=$byCategory[$category['slug']] ?? [];
        }
        return $categories;
    }

    public function publicDirectory(array $user): array
    {
        if ($user['role']!=='member' || $user['status']!=='active') throw new ClubError('Approved membership is required.',403);
        $categories=$this->directory(false);
        foreach ($categories as &$category) foreach ($category['partners'] as &$partner) {
            $partner['member_code']=$this->query('SELECT code FROM club_partner_codes WHERE partner_id=? AND member_id=? AND redeemed_at IS NULL ORDER BY created_at DESC LIMIT 1',
                [$partner['id'],$user['id']])->fetchColumn() ?: '';
        }
        return $categories;
    }

    public function adminDirectory(array $user): array
    {
        $this->club->staffOnly($user,true);
        return $this->directory(true);
    }

    public function adminListing(array $user, string $id): ?array
    {
        $this->club->staffOnly($user,true);
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$id)) return null;
        $item=$this->query("SELECT p.*,a.user_id AS account_id,
            (SELECT COUNT(*) FROM club_partner_logos l WHERE l.partner_id=p.id) AS uploaded_logo
            FROM club_partners p LEFT JOIN club_partner_accounts a ON a.partner_id=p.id WHERE p.id=?",[$id])->fetch();
        if (!$item) return null;
        if ($item['uploaded_logo']) $item['logo_url']='?view=partner-logo&id='.rawurlencode($id);
        return $item;
    }

    public function unlinkedListings(array $user): array
    {
        $this->club->staffOnly($user,true);
        return $this->query('SELECT p.id,p.name,p.status,p.category_slug FROM club_partners p
            LEFT JOIN club_partner_accounts a ON a.partner_id=p.id WHERE a.user_id IS NULL ORDER BY p.name,p.id')->fetchAll();
    }

    public function selectableAccounts(array $user, string $partnerId = ''): array
    {
        $this->club->staffOnly($user,true);
        return $this->query("SELECT u.id,u.name,u.email,COALESCE(s.organization,i.organization) AS organization,
            s.description,s.website FROM club_users u
            LEFT JOIN club_sponsor_profiles s ON s.user_id=u.id LEFT JOIN club_membership_paths m ON m.user_id=u.id
            LEFT JOIN club_member_invites i ON i.user_id=u.id LEFT JOIN club_partner_accounts p ON p.user_id=u.id
            WHERE u.role='member' AND (u.status<>'suspended' OR p.partner_id=?)
            AND (m.program='sponsor' OR (m.program IS NULL AND (s.user_id IS NOT NULL OR i.program='sponsor')) OR p.partner_id=?)
            AND (p.user_id IS NULL OR p.partner_id=?)
            ORDER BY COALESCE(s.organization,i.organization,u.name),u.email", [$partnerId,$partnerId,$partnerId])->fetchAll();
    }

    public function saveCategory(array $user, array $data): void
    {
        $this->club->staffOnly($user,true);
        $slug=(string)($data['category'] ?? '');
        if (!isset(self::CATEGORIES[$slug])) throw new ClubError('Choose an approved category.');
        $description=self::short((string)($data['description'] ?? ''),400,'category description');
        $image=self::url((string)($data['image_url'] ?? ''),true);
        $order=self::order($data['sort_order'] ?? '0');
        $this->seedCategories();
        $this->query('UPDATE club_partner_categories SET description=?,image_url=?,sort_order=? WHERE slug=?',
            [$description,$image,$order,$slug]);
        $this->club->audit($user['id'],'partner_category_saved',$slug);
    }

    public function savePartner(array $user, array $data): string
    {
        $this->club->staffOnly($user,true);
        $id=(string)($data['partner'] ?? '');
        $previous=$id!=='' ? $this->query('SELECT logo_url,sort_order FROM club_partners WHERE id=?',[$id])->fetch() : null;
        if ($id!=='' && !$previous) throw new ClubError('Partner not found.',404);
        $slug=(string)($data['category'] ?? '');
        if (!isset(self::CATEGORIES[$slug])) throw new ClubError('Choose an approved category.');
        $name=self::short((string)($data['name'] ?? ''),140,'partner name');
        $summary=self::short((string)($data['summary'] ?? ''),self::SUMMARY_LIMIT,'partner description');
        $area=self::short((string)($data['area'] ?? ''),120,'area',false);
        $benefit=self::short((string)($data['benefit'] ?? ''),250,'member benefit',false);
        $website=self::url((string)($data['website'] ?? ''));
        $logo=self::url((string)($data['logo_url'] ?? ($previous['logo_url'] ?? '')),true);
        $status=(string)($data['status'] ?? 'draft');
        if (!in_array($status,['draft','published'],true)) throw new ClubError('Choose draft or published.');
        if ($status==='published' && $benefit==='') throw new ClubError('Add the confirmed member offer before publishing.');
        $order=self::order($data['sort_order'] ?? ($previous['sort_order'] ?? '0'));
        $current = $id!=='' ? $this->query('SELECT user_id FROM club_partner_accounts WHERE partner_id=?',[$id])->fetch() : null;
        $accountId = is_string($data['account'] ?? null) ? trim($data['account']) : '';
        if ($accountId==='' && $current) $accountId = $current['user_id'] ?? '';
        if (($id==='' || $current) && $accountId==='') throw new ClubError('Select a Vendor / Sponsor account in Users first.');
        if ($accountId!=='' && $accountId!==($current['user_id'] ?? null)) {
            $eligible = array_column($this->selectableAccounts($user,$id),'id');
            if (!in_array($accountId,$eligible,true)) throw new ClubError('Choose an available Vendor / Sponsor account.');
        }
        if ($status==='published' && $accountId!=='' && !$this->query("SELECT 1 FROM club_users u JOIN club_sponsor_profiles s ON s.user_id=u.id
            WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL AND u.status<>'suspended' AND s.state='approved'",[$accountId])->fetchColumn()) {
            throw new ClubError('The linked account must verify email and have an approved organization before publishing.');
        }
        $this->seedCategories();
        $this->db->beginTransaction();
        try {
        if ($id==='') {
            $id=Club::issueId();
            $this->query('INSERT INTO club_partners (id,category_slug,name,summary,area,benefit,website,logo_url,status,sort_order,created_at,updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$slug,$name,$summary,$area,$benefit,$website,$logo,$status,$order,time(),time()]);
        } else {
            if (!preg_match('/\A[a-f0-9]{32}\z/',$id)) throw new ClubError('Partner not found.',404);
            if (!$this->query('UPDATE club_partners SET category_slug=?,name=?,summary=?,area=?,benefit=?,website=?,logo_url=?,status=?,sort_order=?,updated_at=? WHERE id=?',
                [$slug,$name,$summary,$area,$benefit,$website,$logo,$status,$order,time(),$id])->rowCount()
                && !$this->query('SELECT 1 FROM club_partners WHERE id=?',[$id])->fetchColumn()) throw new ClubError('Partner not found.',404);
        }
        if ($accountId!=='' && $accountId!==($current['user_id'] ?? null)) {
            if ($current) $this->query('UPDATE club_partner_accounts SET user_id=? WHERE partner_id=?',[$accountId,$id]);
            else $this->query('INSERT INTO club_partner_accounts (partner_id,user_id) VALUES (?,?)',[$id,$accountId]);
        }
        $this->club->audit($user['id'],'partner_saved',$id);
        $this->db->commit();
        return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Uploaded logos are normalized and kept in the private club database. */
    public static function prepareLogo(string $bytes): string
    {
        if ($bytes==='' || strlen($bytes)>2*1024*1024) throw new ClubError('Choose a logo smaller than 2 MB.',413);
        $info=@getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
            || $info[0]<1 || $info[1]<1 || $info[0]*$info[1]>8000000) throw new ClubError('Choose a JPEG, PNG or WebP logo.');
        $source=@imagecreatefromstring($bytes);
        if (!$source) throw new ClubError('The logo could not be opened.');
        $scale=min(1,800/max($info[0],$info[1]));
        $w=max(1,(int)round($info[0]*$scale)); $h=max(1,(int)round($info[1]*$scale));
        $image=imagecreatetruecolor($w,$h);
        imagefill($image,0,0,imagecolorallocate($image,255,255,255));
        imagecopyresampled($image,$source,0,0,0,0,$w,$h,$info[0],$info[1]);
        ob_start();
        try {
            if (!imagejpeg($image,null,85)) throw new ClubError('The logo could not be prepared.');
            $jpeg=ob_get_contents();
        } finally { ob_end_clean(); imagedestroy($image); imagedestroy($source); }
        if (!is_string($jpeg) || strlen($jpeg)>1000000) throw new ClubError('The logo could not be prepared.');
        return $jpeg;
    }

    public function saveLogo(array $user, string $partnerId, string $bytes): void
    {
        $this->club->staffOnly($user,true);
        if (!preg_match('/\A[a-f0-9]{32}\z/',$partnerId)
            || !$this->query('SELECT 1 FROM club_partners WHERE id=?',[$partnerId])->fetchColumn()) throw new ClubError('Partner not found.',404);
        $jpeg=self::prepareLogo($bytes);
        if (!$this->query('UPDATE club_partner_logos SET jpeg=? WHERE partner_id=?',[$jpeg,$partnerId])->rowCount()) {
            if (!$this->query('SELECT 1 FROM club_partner_logos WHERE partner_id=?',[$partnerId])->fetchColumn())
                $this->query('INSERT INTO club_partner_logos (partner_id,jpeg) VALUES (?,?)',[$partnerId,$jpeg]);
        }
        $this->club->audit($user['id'],'partner_logo_saved',$partnerId);
    }

    public function logo(array $user, string $partnerId): string
    {
        if ($user['status']!=='active') throw new ClubError('Club access is required.',403);
        $sql='SELECT l.jpeg FROM club_partner_logos l JOIN club_partners p ON p.id=l.partner_id WHERE p.id=?';
        if ($user['role']==='member') $sql.=" AND p.status='published' AND ".self::canShowLinkedAccount();
        elseif ($user['role']!=='admin') throw new ClubError('Club access is required.',403);
        return $this->query($sql,[$partnerId])->fetchColumn() ?: throw new ClubError('Logo not found.',404);
    }

    public function issueCode(array $member, string $partnerId): string
    {
        if ($member['role']!=='member' || $member['status']!=='active') throw new ClubError('Active membership is required.',403);
        $partner=$this->query("SELECT p.id,p.benefit FROM club_partners p WHERE p.id=? AND p.status='published' AND ".self::canShowLinkedAccount(),[$partnerId])->fetch();
        if (!$partner || trim($partner['benefit'])==='') throw new ClubError('No confirmed member benefit is available.',404);
        $existing=$this->query('SELECT code FROM club_partner_codes WHERE partner_id=? AND member_id=? AND redeemed_at IS NULL ORDER BY created_at DESC LIMIT 1',
            [$partnerId,$member['id']])->fetchColumn();
        if ($existing) return $existing;
        $this->club->rate('partner-code',$member['id'],10,86400);
        for ($attempt=0;$attempt<4;$attempt++) {
            $code='WM-'.strtoupper(bin2hex(random_bytes(5)));
            try {
                $this->query('INSERT INTO club_partner_codes (code,partner_id,member_id,created_at) VALUES (?,?,?,?)',
                    [$code,$partnerId,$member['id'],time()]);
                $this->club->audit($member['id'],'partner_code_issued',$partnerId);
                return $code;
            } catch (PDOException $e) {
                if (!str_contains(strtolower($e->getMessage()),'unique') && !str_contains(strtolower($e->getMessage()),'duplicate')) throw $e;
            }
        }
        throw new ClubError('A code could not be issued. Please try again.',503);
    }

    public function codes(array $user, string $search=''): array
    {
        $this->club->staffOnly($user);
        $search=strtoupper(trim($search));
        if ($search!=='' && !preg_match('/\AWM-[A-F0-9]{10}\z/',$search)) return [];
        $active=MemberAccess::activeSql('u',time());
        return $this->query('SELECT c.code,c.created_at,c.redeemed_at,p.name AS partner,p.benefit,u.name AS member,u.email AS member_email,p.status AS partner_status,
            CASE WHEN '.$active.' THEN 1 ELSE 0 END AS member_active
            FROM club_partner_codes c JOIN club_partners p ON p.id=c.partner_id JOIN club_users u ON u.id=c.member_id
            WHERE (?=\'\' OR c.code=?) ORDER BY c.created_at DESC LIMIT 100',[$search,$search])->fetchAll();
    }

    public function myCodes(array $member): array
    {
        if (($member['role'] ?? '')!=='member' || ($member['status'] ?? '')!=='active'
            || !$this->club->memberAccess()->active($member['id'])) throw new ClubError('Active membership is required.',403);
        return $this->query("SELECT c.code,c.created_at,c.redeemed_at,p.name AS partner,p.benefit,p.status AS partner_status
            FROM club_partner_codes c JOIN club_partners p ON p.id=c.partner_id WHERE c.member_id=?
            ORDER BY CASE WHEN c.redeemed_at IS NULL AND p.status='published' AND TRIM(p.benefit)<>'' THEN 0 ELSE 1 END,c.created_at DESC,c.code LIMIT 100",
            [$member['id']])->fetchAll();
    }

    public function redeemCode(array $user, string $code): void
    {
        $this->club->staffOnly($user);
        $code=strtoupper(trim($code));
        if (!preg_match('/\AWM-[A-F0-9]{10}\z/',$code)) throw new ClubError('Enter a valid benefit code.');
        $record=$this->query('SELECT c.redeemed_at,u.id AS member_id,p.status AS partner_status,p.benefit FROM club_partner_codes c
            JOIN club_users u ON u.id=c.member_id JOIN club_partners p ON p.id=c.partner_id WHERE c.code=? AND '.self::canShowLinkedAccount(),[$code])->fetch();
        if (!$record) throw new ClubError('Code not found.',404);
        if ($record['redeemed_at']!==null) throw new ClubError('This code has already been used.',409);
        if ($record['partner_status']!=='published' || trim($record['benefit'])==='' || !$this->club->memberAccess()->active($record['member_id']))
            throw new ClubError('This code is not currently valid.',409);
        if (!$this->query('UPDATE club_partner_codes SET redeemed_at=?,redeemed_by=? WHERE code=? AND redeemed_at IS NULL',
            [time(),$user['id'],$code])->rowCount()) throw new ClubError('This code has already been used.',409);
        $this->club->audit($user['id'],'partner_code_redeemed',$code);
    }
}
