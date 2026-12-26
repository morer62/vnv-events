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
    public const INSIGHT_PERIODS = ['30'=>'Last 30 days','90'=>'Last 90 days','all'=>'All time'];
    public const PARTNER_INTERESTS = [
        'wellness' => 'Wellness & movement',
        'beauty' => 'Beauty & self-care',
        'food' => 'Food & hospitality',
        'family' => 'Family experiences',
        'creative' => 'Creative workshops',
        'other' => 'Something else',
    ];
    public const PARTNER_FORMATS = ['paid'=>'Paid tickets','complimentary'=>'Complimentary','discuss'=>'Let’s discuss'];
    public const SIGNUP_COOKIE = 'wf_interest_signup';
    private const SIGNUP_WINDOW = 1800;

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function contact(array $data): array
    {
        $name = self::field($data, 'name');
        $email = strtolower(self::field($data, 'email'));
        $interests = $data['interests'] ?? [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || preg_match('/[\p{C}]/u', $name) || !preg_match('/\p{L}/u', $name)) {
            throw new ClubError('Enter your full name (2 to 120 characters).');
        }
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ClubError('Enter a valid email address.');
        $phone = self::normalizePhone(self::field($data, 'phone'));
        if (!is_array($interests) || count($interests) > count(self::INTERESTS)) throw new ClubError('Choose interests from the list.');
        foreach ($interests as $interest) {
            if (!is_string($interest) || !isset(self::INTERESTS[$interest])) throw new ClubError('Choose interests from the list.');
        }
        if (($data['consent'] ?? null) !== '1') throw new ClubError('Please allow the club team to contact you about this request.');
        return ['name'=>$name, 'email'=>$email, 'phone'=>$phone, 'interests'=>array_values(array_unique($interests))];
    }

    public static function normalizePhone(string $raw): string
    {
        $phone = trim($raw);
        if ($phone === '') throw new ClubError('Enter your phone number so the club team can call you.');
        $invalidPhone = 'Enter a valid 10-digit US phone number.';
        if (strlen($phone) > 32 || !preg_match('/^(?:\+1)?[0-9(). \-]+$/D', $phone)) throw new ClubError($invalidPhone);
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) $digits = substr($digits, 1);
        if (!preg_match('/^[2-9][0-9]{2}[2-9][0-9]{6}$/D', $digits)) throw new ClubError($invalidPhone);
        return '+1 (' . substr($digits, 0, 3) . ') ' . substr($digits, 3, 3) . '-' . substr($digits, 6);
    }

    private static function field(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    public static function partnerDraft(array $data): array
    {
        $summary = [];
        foreach (['name'=>120,'email'=>190,'phone'=>32,'organization'=>140,'proposal'=>1600,'format'=>24,'location_proof'=>32] as $field=>$length) {
            $summary[$field] = mb_substr(self::field($data,$field),0,$length);
        }
        $summary['interests'] = self::partnerInterests($data) ?? [];
        $summary['consent'] = ($data['consent'] ?? '')==='1';
        $summary['commitment'] = ($data['commitment'] ?? '')==='1';
        return $summary;
    }

    private static function partnerInterests(array $data): ?array
    {
        $choices = $data['partner_interests'] ?? [];
        if (!is_array($choices) || count($choices)>count(self::PARTNER_INTERESTS)) return null;
        foreach ($choices as $choice) if (!is_string($choice) || !isset(self::PARTNER_INTERESTS[$choice])) return null;
        return array_values(array_unique($choices));
    }

    public function submitPartner(string $id, array $location, array $data): void
    {
        $contact = self::contact(array_replace($data,['interests'=>[]]));
        $organization = self::field($data,'organization');
        $proposal = self::field($data,'proposal');
        $format = self::field($data,'format');
        $interests = self::partnerInterests($data);
        if (mb_strlen($organization)<2 || mb_strlen($organization)>140 || preg_match('/[\\p{C}]/u',$organization)) throw new ClubError('Enter your organization name (2 to 140 characters).');
        if (mb_strlen($proposal)<15 || mb_strlen($proposal)>1600) throw new ClubError('Describe your first experience in 15 to 1,600 characters.');
        if (!$interests) throw new ClubError('Choose at least one experience category from the list.');
        if (!isset(self::PARTNER_FORMATS[$format])) throw new ClubError('Choose how you’d like to offer the experience.');
        if (($data['commitment'] ?? '')!=='1') throw new ClubError('Please confirm the monthly experience and member pricing commitment.');
        $contact['interests'] = ['type'=>'partner_proposal_v1','organization'=>$organization,'proposal'=>$proposal,'format'=>$format,'categories'=>$interests];
        $this->submit($id,$location,$contact);
    }

    public static function partnerProposal(array $value): ?array
    {
        return ($value['type'] ?? '')==='partner_proposal_v1' ? $value : null;
    }

    public function submit(string $id, array $location, array $contact): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !in_array($location['county'], $this->club->serviceArea()->enabled(), true) || $location['city'] === '') {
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
        $query = $this->db->prepare("SELECT name,email,county,interests,CASE WHEN phone<>'' THEN 1 ELSE 0 END AS phone_provided
            FROM club_website_requests WHERE id=? AND received_at>=?");
        $query->execute([$id,time()-self::SIGNUP_WINDOW]);
        $row = $query->fetch();
        if (!$row) return [];
        $partner = self::partnerProposal(json_decode($row['interests'],true) ?: []);
        unset($row['interests']);
        return $row + ['program'=>$partner ? 'sponsor' : 'member'];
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
        $query = $this->db->prepare("SELECT w.*,u.id AS account_id,u.status AS account_status,p.program,
            r.state AS application_state,o.state AS offer_state,v.verified_at AS payment_verified, reviewer.name AS reviewer_name,
            pub.approved_at AS published_at
            FROM club_website_requests w
            LEFT JOIN club_users u ON u.email=w.email AND u.role='member' AND u.verified_at IS NOT NULL
            LEFT JOIN club_membership_paths p ON p.user_id=u.id
            LEFT JOIN club_membership_requests r ON r.id=(SELECT mr.id FROM club_membership_requests mr
                WHERE mr.user_id=u.id AND mr.kind='initial' ORDER BY mr.created_at DESC,mr.id DESC LIMIT 1)
            LEFT JOIN club_membership_offers o ON o.request_id=r.id
            LEFT JOIN club_sponsor_publications pub ON pub.request_id=r.id AND pub.user_id=u.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            LEFT JOIN club_users reviewer ON reviewer.id=w.updated_by
            WHERE w.status=? ORDER BY w.received_at DESC,w.id DESC LIMIT 25 OFFSET $offset");
        $query->execute([$tab]);
        return ['items'=>$query->fetchAll(), 'counts'=>$counts, 'tab'=>$tab, 'page'=>$page, 'pages'=>$pages,
            'checkout_open'=>$this->club->billing()->gate()['open'],
            'sponsor_rate_set'=>isset($this->club->billing()->configuration()['sponsor_cents'])];
    }

    /** Only staff reviewing a verified account may join its public intake. */
    public function accountIntake(array $admin, string $id): array
    {
        $this->club->staffOnly($admin, true);
        $query = $this->db->prepare("SELECT w.city,w.county,w.received_at,w.interests
            FROM club_website_requests w JOIN club_users u ON u.email=w.email
            WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL
            ORDER BY w.received_at DESC,w.id DESC LIMIT 20");
        $query->execute([$id]);
        $intakes=[];
        foreach ($query as $row) {
            $value=json_decode($row['interests'],true);
            if (!is_array($value)) continue;
            $partner=self::partnerProposal($value);
            $program=$partner ? 'sponsor' : 'member';
            if (isset($intakes[$program])) continue;
            $choices=$partner ? ($partner['categories'] ?? []) : $value;
            $labels=[];
            foreach (is_array($choices)?$choices:[] as $key) {
                if (!is_string($key)) continue;
                $label=$partner ? (self::PARTNER_INTERESTS[$key] ?? null) : (self::INTERESTS[$key][0] ?? null);
                if ($label!==null) $labels[$key]=$label;
            }
            unset($row['interests']);
            $intakes[$program]=$row+['labels'=>array_values($labels),'partner'=>$partner];
        }
        return $intakes;
    }

    /** Aggregate explicitly submitted intake only. Never return a contact or a private profile field. */
    public function interestInsights(array $admin,string $period,string $county,?int $now=null): array
    {
        $this->club->staffOnly($admin,true);
        $period=isset(self::INSIGHT_PERIODS[$period])?$period:'90';
        $counties=array_keys($this->club->serviceArea()->configured());
        sort($counties,SORT_NATURAL | SORT_FLAG_CASE);
        if (!in_array($county,$counties,true) && $county!=='unassigned') $county='';
        $now ??= time();
        $from=$period==='all'?0:max(0,$now-(int)$period*86400);
        $window=$this->db->prepare("SELECT email,county,interests FROM club_website_requests
            WHERE status IN ('new','reviewed') AND received_at>=? AND received_at<=? ORDER BY received_at DESC,id DESC");
        $window->execute([$from,$now]);
        $newGroup=static fn(array $labels):array=>[
            'responses'=>0,'answered'=>0,'selections'=>0,'labels'=>$labels,'counts'=>array_fill_keys(array_keys($labels),0),
        ];
        $memberLabels=array_map(static fn(array $item):string=>$item[0],self::INTERESTS);
        $groups=['member'=>$newGroup($memberLabels),'sponsor'=>$newGroup(self::PARTNER_INTERESTS)];
        $areas=[];
        $seen=['member'=>[],'sponsor'=>[]];
        while ($row=$window->fetch()) {
            $entry=json_decode($row['interests'],true,8);
            if (!is_array($entry)) continue;
            $partner=self::partnerProposal($entry);
            if (!$partner && !array_is_list($entry)) continue;
            $group=$partner?'sponsor':'member';
            $email=mb_strtolower(trim($row['email']));
            if ($email==='' || isset($seen[$group][$email])) continue;
            $seen[$group][$email]=true;
            $area=in_array($row['county'],$counties,true)?$row['county']:'unassigned';
            $areas[$area] ??= ['member'=>0,'sponsor'=>0];
            ++$areas[$area][$group];
            if ($county!=='' && $area!==$county) continue;
            ++$groups[$group]['responses'];
            $choices=$partner?($partner['categories'] ?? []):$entry;
            $selected=[];
            foreach (is_array($choices)?$choices:[] as $choice) {
                if (is_string($choice) && isset($groups[$group]['labels'][$choice])) $selected[$choice]=true;
            }
            if ($selected) ++$groups[$group]['answered'];
            foreach (array_keys($selected) as $choice) {
                ++$groups[$group]['counts'][$choice];
                ++$groups[$group]['selections'];
            }
        }
        foreach ($groups as &$group) arsort($group['counts'],SORT_NUMERIC);
        unset($group);
        ksort($areas,SORT_NATURAL | SORT_FLAG_CASE);
        return ['period'=>$period,'county'=>$county,'counties'=>$counties,'areas'=>$areas,'groups'=>$groups];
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
