<?php
declare(strict_types=1);

/** Curated member directory; commercial CRM and paid offers stay separate. */
final class Partners
{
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

    private function directory(bool $all): array
    {
        $this->seedCategories();
        $categories=$this->query('SELECT slug,description,image_url,sort_order FROM club_partner_categories ORDER BY sort_order,slug')->fetchAll();
        $partners=$this->query('SELECT id,category_slug,name,summary,area,benefit,website,logo_url,status,sort_order
            FROM club_partners '.($all?'':"WHERE status='published'").' ORDER BY sort_order,name,id')->fetchAll();
        $byCategory=[];
        foreach ($partners as $partner) $byCategory[$partner['category_slug']][]=$partner;
        foreach ($categories as &$category) {
            $category['title']=self::CATEGORIES[$category['slug']][0];
            $category['partners']=$byCategory[$category['slug']] ?? [];
        }
        return $categories;
    }

    public function publicDirectory(array $user): array
    {
        if ($user['role']!=='member' || $user['status']!=='active') throw new ClubError('Approved membership is required.',403);
        return $this->directory(false);
    }

    public function adminDirectory(array $user): array
    {
        $this->club->staffOnly($user,true);
        return $this->directory(true);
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
        $slug=(string)($data['category'] ?? '');
        if (!isset(self::CATEGORIES[$slug])) throw new ClubError('Choose an approved category.');
        $name=self::short((string)($data['name'] ?? ''),140,'partner name');
        $summary=self::short((string)($data['summary'] ?? ''),500,'partner description');
        $area=self::short((string)($data['area'] ?? ''),120,'area',false);
        $benefit=self::short((string)($data['benefit'] ?? ''),250,'member benefit',false);
        $website=self::url((string)($data['website'] ?? ''));
        $logo=self::url((string)($data['logo_url'] ?? ''),true);
        $status=(string)($data['status'] ?? 'draft');
        if (!in_array($status,['draft','published'],true)) throw new ClubError('Choose draft or published.');
        $order=self::order($data['sort_order'] ?? '0');
        $id=(string)($data['partner'] ?? '');
        $this->seedCategories();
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
        $this->club->audit($user['id'],'partner_saved',$id);
        return $id;
    }
}
