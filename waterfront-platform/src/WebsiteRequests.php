<?php
declare(strict_types=1);

final class WebsiteRequests
{
    public const INTERESTS = [
        'waterfront-brunch' => ['Brunch on the water', 'Yacht brunches and relaxed waterfront tables.'],
        'move-together' => ['Move together', 'Pickleball, walking groups and gentle yoga.'],
        'fresh-air' => ['Fresh air & water', 'Paddle outings, coastal walks and time outside.'],
        'with-the-kids' => ['With the kids', 'Family outings and little adventures together.'],
        'time-for-me' => ['A little time for me', 'Wellness, creative workshops and meeting other moms.'],
        'night-out' => ['A night out', 'A dress-up dinner or an evening with your partner.'],
    ];
    public const TABS = ['new' => 'Pending review', 'reviewed' => 'Pending follow-up', 'archived' => 'Archived'];
    public const SIGNUP_COOKIE = 'wf_interest_signup';
    private const SIGNUP_WINDOW = 1800;

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function contact(array $data): array
    {
        $name = self::field($data, 'name');
        $email = strtolower(self::field($data, 'email'));
        $phone = self::field($data, 'phone');
        $interests = $data['interests'] ?? [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || preg_match('/[\p{C}]/u', $name) || !preg_match('/\p{L}/u', $name)) {
            throw new ClubError('Enter your full name (2 to 120 characters).');
        }
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ClubError('Enter a valid email address.');
        if ($phone !== '') {
            if (strlen($phone) > 32 || !preg_match('/^[0-9+(). \-]+$/D', $phone)) throw new ClubError('Enter a valid phone number or leave it blank.');
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) === 11 && str_starts_with($digits, '1')) $digits = substr($digits, 1);
            if (!preg_match('/^[2-9][0-9]{2}[2-9][0-9]{6}$/D', $digits)) throw new ClubError('Enter a valid US phone number or leave it blank.');
            $phone = '+1 (' . substr($digits, 0, 3) . ') ' . substr($digits, 3, 3) . '-' . substr($digits, 6);
        }
        if (!is_array($interests) || count($interests) > count(self::INTERESTS)) throw new ClubError('Choose interests from the list.');
        foreach ($interests as $interest) {
            if (!is_string($interest) || !isset(self::INTERESTS[$interest])) throw new ClubError('Choose interests from the list.');
        }
        if (($data['consent'] ?? null) !== '1') throw new ClubError('Please allow the club team to contact you about this request.');
        return ['name'=>$name, 'email'=>$email, 'phone'=>$phone, 'interests'=>array_values(array_unique($interests))];
    }

    private static function field(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    public function submit(string $id, array $location, array $contact): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !isset(Club::COUNTIES[$location['county']]) || $location['city'] === '') {
            throw new ClubError('Confirm your city or ZIP code again.');
        }
        $duplicate = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE id = id' : 'ON CONFLICT(id) DO NOTHING';
        $this->db->prepare("INSERT INTO club_website_requests (id,name,email,phone,city,county,interests,status,received_at,updated_at)
            VALUES (?,?,?,?,?,?,?,'new',?,?) $duplicate")
            ->execute([$id,$contact['name'],$contact['email'],$contact['phone'],$location['city'],$location['county'],
                json_encode($contact['interests'], JSON_THROW_ON_ERROR),time(),time()]);
    }

    public static function signupCookieOptions(bool $secure, bool $clear = false): array
    {
        return ['expires'=>time() + ($clear ? -3600 : self::SIGNUP_WINDOW), 'path'=>'/club/index.php',
            'secure'=>$secure, 'httponly'=>true, 'samesite'=>'Lax'];
    }

    /** This short-lived handoff only fills editable fields; it never verifies identity or grants access. */
    public function signupPrefill(string $id): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id)) return [];
        $query = $this->db->prepare('SELECT name,email,county FROM club_website_requests WHERE id=? AND received_at>=?');
        $query->execute([$id,time()-self::SIGNUP_WINDOW]);
        return $query->fetch() ?: [];
    }

    public function board(array $user, string $tab, int $page): array
    {
        $this->club->staffOnly($user, true);
        $tab = isset(self::TABS[$tab]) ? $tab : 'new';
        $counts = array_fill_keys(array_keys(self::TABS), 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS total FROM club_website_requests GROUP BY status') as $row) {
            if (isset($counts[$row['status']])) $counts[$row['status']] = (int)$row['total'];
        }
        $pages = max(1, (int)ceil($counts[$tab] / 25));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * 25;
        $query = $this->db->prepare("SELECT * FROM club_website_requests WHERE status=? ORDER BY received_at DESC,id DESC LIMIT 25 OFFSET $offset");
        $query->execute([$tab]);
        return ['items'=>$query->fetchAll(), 'counts'=>$counts, 'tab'=>$tab, 'page'=>$page, 'pages'=>$pages];
    }

    public function transition(array $user, string $id, string $action): string
    {
        $this->club->staffOnly($user, true);
        [$to, $from] = match ($action) {
            'review' => ['reviewed', ['new']],
            'archive' => ['archived', ['new','reviewed']],
            'restore' => ['reviewed', ['archived']],
            default => throw new ClubError('Choose a valid request action.'),
        };
        $placeholders = implode(',', array_fill(0, count($from), '?'));
        $query = $this->db->prepare("UPDATE club_website_requests SET status=?,updated_at=?,updated_by=? WHERE id=? AND status IN ($placeholders)");
        $query->execute([$to,time(),$user['id'],$id,...$from]);
        if (!$query->rowCount()) throw new ClubError('This request changed. Reload the dashboard and try again.', 409);
        return $to;
    }
}
