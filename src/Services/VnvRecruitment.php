<?php

declare(strict_types=1);

namespace App\Services;

use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class VnvRecruitment
{
    public const PATH = '/work-with-us/';
    public const PANEL = 'panel/staff';
    public const COUNTIES = [
        'miami-dade' => 'Miami-Dade',
        'broward' => 'Broward',
        'palm-beach' => 'Palm Beach',
    ];
    public const TRACKS = ['freelance' => 'Freelance roster', 'internship' => 'Internship'];
    private const FOOD_HANDLER_REQUIREMENT = 'A current food handler certification is required. Follow all applicable food safety regulations at every event.';
    public const STAGES = [
        'new' => 'New application',
        'virtual' => 'Virtual interview',
        'onsite' => 'In-person interview',
        'training' => 'Two-day training',
        'approved' => 'Training completed',
        'staff' => 'Active staff',
        'withdrawn' => 'Withdrawn',
        'archived' => 'Archived',
    ];
    public const DEPARTMENTS = [
        'production' => ['label' => 'Event Production', 'image' => 'production4.jpg',
            'description' => 'Coordinate the show, create work worth watching and bring the right partners to the table.',
            'roles' => [
                'production-crew' => ['Production crew & event coordination', 'Support load-in, vendor handoffs, setup and the run of show.'],
                'content-creator' => ['Field content creator', 'Pitch, shoot and edit street interviews and original event stories. Share a reel or finished work.', 'portfolio'],
                'sponsor-outreach' => ['Sponsorship & partnerships', 'Research organizations, start conversations and follow through on sponsor commitments.'],
                'event-sales' => ['Event sales', 'Qualify inquiries, understand the event brief and help move proposals forward.'],
            ],
        ],
        'hospitality' => ['label' => 'Gourmet & Hospitality', 'image' => 'vnv-gourmet-corporate.webp',
            'description' => 'Deliver thoughtful food, beverage and guest service from the kitchen to the floor.',
            'roles' => [
                'kitchen-captain' => ['Kitchen lead / captain', 'Lead prep, coordinate the kitchen team and keep service timing and food safety on track.',
                    'requirements' => self::FOOD_HANDLER_REQUIREMENT],
                'line-cook' => ['Cook & culinary support', 'Prepare menus and run live stations with the catering crew.',
                    'requirements' => self::FOOD_HANDLER_REQUIREMENT],
                'bartender' => ['Bartender', 'Set up and break down the bar, mix drinks and serve guests responsibly.',
                    'requirements' => 'VNV Events bartenders must be 21 or older.'],
                'service-captain' => ['Service captain & event servers', 'Coordinate floor service, support guest needs and keep the team informed.',
                    'requirements' => self::FOOD_HANDLER_REQUIREMENT],
            ],
        ],
        'entertainment' => ['label' => 'Entertainment & Media', 'image' => 'case-studies/victoria-venezuela-2026-P4049.webp',
            'description' => 'Set the energy in the room and capture the moments people will want to keep.',
            'roles' => [
                'dj' => ['DJ', 'Share a portfolio and a performance video. Mix across genres for Miami’s diverse audiences and be able to set up and sound-check your rig. VNV equipment is available, or you can bring your own with approval.', 'both'],
                'photographer' => ['Event photographer', 'Share a gallery that shows how you capture live events, people and details.', 'portfolio'],
                'videographer' => ['Event videographer', 'Share a link to a reel or a finished event video.', 'portfolio'],
                'host' => ['MC & event entertainer', 'Host on the mic, cue activities and adapt to different audiences.'],
                'av-tech' => ['Sound & AV technician', 'Set up, test and strike microphones, speakers and video gear.'],
            ],
        ],
        'visual' => ['label' => 'Visual Experiences', 'image' => 'commitment/reception.webp',
            'description' => 'Build the florals, installations and details that transform a room.',
            'roles' => [
                'floral-designer' => ['Floral designer', 'Share a portfolio of arrangements and installations you’ve made.', 'portfolio'],
                'balloon-designer' => ['Balloon décor artist', 'Share a portfolio of your arches, garlands or installations.', 'portfolio'],
                'decor-installer' => ['Décor & set installer', 'Support installs, scenic pieces and teardown at the venue.'],
            ],
        ],
    ];

    public static function owner(): int
    {
        $owner = (int)($_ENV['VNV_EVENTS_OWNER_ID'] ?? 0);
        return $owner > 0 ? $owner : SiteContext::businessOwnerId();
    }

    public static function roles(): array
    {
        $roles = [];
        foreach (self::DEPARTMENTS as $department => $data) {
            foreach ($data['roles'] as $key => $role) {
                $roles[$key] = ['label' => $role[0], 'department' => $department, 'sample' => $role[2] ?? ''];
            }
        }
        return $roles;
    }

    public static function token(string $scope): string
    {
        return $_SESSION['vnv_recruitment_csrf'][$scope] ??= bin2hex(random_bytes(32));
    }

    public static function requireToken(string $scope, mixed $token): void
    {
        if (!is_string($token) || !hash_equals(self::token($scope), $token)) {
            throw new DomainException('Your session expired. Reload and try again.');
        }
    }

    public static function application(array $post): array
    {
        $text = static fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
        $data = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'county', 'track', 'role_key', 'portfolio_url', 'video_url', 'experience'] as $key) {
            $data[$key] = $text($key);
        }
        $roles = self::roles();
        if (!isset(self::COUNTIES[$data['county']], self::TRACKS[$data['track']], $roles[$data['role_key']])) {
            throw new DomainException('Choose a county we serve, a work option and a role.');
        }
        if ($text('consent') !== '1') {
            throw new DomainException('Confirm that we may contact you about your application.');
        }
        $data['driving_confirmed'] = (int)($data['track'] === 'freelance' && $text('driving_confirmed') === '1');
        if ($data['track'] === 'freelance' && !$data['driving_confirmed']) {
            throw new DomainException('Confirm that you have your own vehicle and a valid driver’s license.');
        }
        $data['bartender_age_confirmed'] = null;
        $data['bartender_guest_capacity'] = null;
        if ($data['role_key'] === 'bartender') {
            if ($text('bartender_age_confirmed') !== '1') {
                throw new DomainException('Confirm that you are 21 or older to apply as a bartender.');
            }
            $capacity = filter_var($text('bartender_guest_capacity'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 65535],
            ]);
            if ($capacity === false) {
                throw new DomainException('Enter how many guests you can comfortably serve without assistance.');
            }
            $data['bartender_age_confirmed'] = 1;
            $data['bartender_guest_capacity'] = $capacity;
        }

        $data['email'] = strtolower($data['email']);
        $digits = preg_replace('/\D/', '', $data['phone']);
        if ($data['first_name'] === '' || mb_strlen($data['first_name']) > 80
            || $data['last_name'] === '' || mb_strlen($data['last_name']) > 80
            || strlen($data['email']) > 254 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)
            || strlen($data['phone']) > 32 || strlen($digits) < 10 || strlen($digits) > 15
            || mb_strlen($data['experience']) > 1600) {
            throw new DomainException('Check your name, email, phone number and experience summary.');
        }
        foreach (['portfolio_url', 'video_url'] as $link) {
            if ($data[$link] !== '' && (strlen($data[$link]) > 500
                || !preg_match('~^https?://~i', $data[$link]) || !filter_var($data[$link], FILTER_VALIDATE_URL))) {
                throw new DomainException('Enter valid public links to your work samples.');
            }
        }
        $requirement = $roles[$data['role_key']]['sample'];
        if (($requirement !== '' && $data['portfolio_url'] === '')
            || ($requirement === 'both' && ($data['video_url'] === '' || $data['video_url'] === $data['portfolio_url']))) {
            throw new DomainException($requirement === 'both'
                ? 'DJ applications require a portfolio and a separate performance video link.'
                : 'Share a link to your portfolio or a work sample for this role.');
        }
        return $data;
    }

    public static function timetable(array $post, object $current): array
    {
        $stages = ['new', 'virtual', 'onsite', 'training', 'approved'];
        $stage = $post['status'] ?? '';
        $old = array_search($current->status, $stages, true);
        $next = array_search($stage, $stages, true);
        if ($old === false || $next === false || $next > $old + 1) {
            throw new DomainException('Proceed through each stage in order.');
        }
        $times = ['virtual_at' => 'Y-m-d\TH:i', 'onsite_at' => 'Y-m-d\TH:i', 'training_date' => 'Y-m-d', 'training_end' => 'Y-m-d'];
        $schedule = [];
        $timezone = new DateTimeZone('America/New_York');
        foreach ($times as $field => $format) {
            $value = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
            if ($value !== '' && (!$date || $date->format($format) !== $value)) {
                throw new DomainException('Enter a valid date or time.');
            }
            $schedule[$field] = $date ? $date->format($format === 'Y-m-d' ? 'Y-m-d' : 'Y-m-d H:i:s') : null;
        }
        if (($next >= 1 && !$schedule['virtual_at']) || ($next >= 2 && !$schedule['onsite_at'])
            || ($next >= 3 && (!$schedule['training_date'] || !$schedule['training_end']))) {
            throw new DomainException('Enter the interview or training date before moving forward.');
        }
        if (($schedule['onsite_at'] && $schedule['virtual_at'] && $schedule['onsite_at'] <= $schedule['virtual_at'])
            || ($schedule['training_date'] && $schedule['onsite_at'] && $schedule['training_date'] < substr($schedule['onsite_at'], 0, 10))
            || ($schedule['training_end'] && $schedule['training_date'] && $schedule['training_end'] <= $schedule['training_date'])) {
            throw new DomainException('Schedule the virtual interview, in-person interview and two days of training in that order.');
        }
        $completed = $current->completed_at;
        if ($stage === 'approved') {
            $secondDay = new DateTimeImmutable($schedule['training_end'], $timezone);
            if ($secondDay > new DateTimeImmutable('today', $timezone)) {
                throw new DomainException('Record completion once both training days have taken place.');
            }
            $completed ??= (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s');
        }
        return $schedule + ['status' => $stage, 'completed_at' => $stage === 'approved' ? $completed : null];
    }
}
