<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use App\Entity\UserPermissions;
use App\Repositories\InstitutionProfileRepository;
use App\Repositories\UserInstitutionsRepository;
use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class VnvRecruitment
{
    public const PATH = '/work-with-us/';
    public const PANEL = 'panel/staff';
    public const MAX_RESUME_BYTES = 2 * 1024 * 1024;
    public const COUNTIES = [
        'miami-dade' => 'Miami-Dade',
        'broward' => 'Broward',
        'palm-beach' => 'Palm Beach',
    ];
    public const TRACKS = ['freelance' => 'Freelance roster', 'internship' => 'Internship'];
    public const WEEKDAYS = [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];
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
                'content-creator' => ['Field content creator', 'Pitch, shoot and edit street interviews and original event stories. Share a reel or a finished video.', 'video'],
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
                'dj' => ['DJ', 'Share a performance video. Mix across genres for Miami’s diverse audiences and be able to set up and sound-check your rig. VNV equipment is available, or you can bring your own with approval.', 'video'],
                'photographer' => ['Event photographer', 'Share a gallery that shows how you capture live events, people and details.', 'portfolio'],
                'videographer' => ['Event videographer', 'Share a link to a reel or a finished event video.', 'video'],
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

    public static function canManageStaff(?User $user): bool
    {
        return $user && $user->getLevel() === 1 && (int)$user->getOwner() === self::owner()
            && SiteContext::siteKey() === SiteContext::DEFAULT_SITE_KEY;
    }

    public static function canLookUpInterviews(?User $user): bool
    {
        if (!$user || $user->getLevel() !== 4 || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY
            || !User::hasPermission($user, UserPermissions::STAFF_INTERVIEWS, 'feature_full')) {
            return false;
        }
        $institution = (new InstitutionProfileRepository())->getByOwner(self::owner());
        $selectedInstitution = (int)($_SESSION['current_institution_id'] ?? 0);
        if (!$institution || ($selectedInstitution && $selectedInstitution !== (int)$institution->id)) {
            return false;
        }
        return (new UserInstitutionsRepository())->getUsersForInstitution((int)$institution->id, [
            'level' => 4, 'user_id' => $user->getId(),
        ]) !== [];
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
            throw new DomainException('Choose a county we serve, a work option and a primary role.');
        }
        $additionalRoles = self::additionalRoles($post['additional_roles'] ?? [], $data['role_key']);
        $selectedRoles = [$data['role_key'], ...$additionalRoles];
        $data['additional_roles'] = json_encode($additionalRoles, JSON_THROW_ON_ERROR);
        if ($text('english_confirmed') !== '1') {
            throw new DomainException('Confirm that you can communicate effectively in English.');
        }
        $data['english_confirmed'] = 1;
        if ($text('consent') !== '1') {
            throw new DomainException('Confirm that we may contact you about your application.');
        }
        $data['driving_confirmed'] = (int)($data['track'] === 'freelance' && $text('driving_confirmed') === '1');
        if ($data['track'] === 'freelance' && !$data['driving_confirmed']) {
            throw new DomainException('Confirm that you have your own vehicle and a valid driver’s license.');
        }
        $data['bartender_age_confirmed'] = null;
        $data['bartender_guest_capacity'] = null;
        if (in_array('bartender', $selectedRoles, true)) {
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
            || strlen($data['phone']) > 32 || strlen($digits) < 10 || strlen($digits) > 15) {
            throw new DomainException('Check your name, email and phone number.');
        }
        if ($data['experience'] === '' || mb_strlen($data['experience']) > 1600) {
            throw new DomainException('Describe your experience or relevant skills in up to 1,600 characters.');
        }
        foreach (['expected_hourly_min', 'expected_hourly_max'] as $field) {
            $amount = $text($field);
            if (!preg_match('/\A(?:[0-9]{1,6}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z/', $amount)) {
                throw new DomainException('Enter both hourly pay amounts in US dollars with up to two decimal places.');
            }
            $data[$field] = number_format((float)$amount, 2, '.', '');
        }
        if ((float)$data['expected_hourly_min'] > (float)$data['expected_hourly_max']) {
            throw new DomainException('The maximum hourly amount must be at least the minimum.');
        }
        $data['availability_schedule'] = self::weeklySchedule($post['availability'] ?? []);
        $samples = array_map(static fn(string $key): string => $roles[$key]['sample'], $selectedRoles);
        foreach (['portfolio', 'video'] as $kind) {
            $field = $kind . '_url';
            if (!in_array($kind, $samples, true)) {
                $data[$field] = '';
                continue;
            }
            $sampleUrl = $data[$field];
            if (strlen($sampleUrl) > 500 || !preg_match('~^https?://~i', $sampleUrl)
                || !filter_var($sampleUrl, FILTER_VALIDATE_URL)) {
                throw new DomainException($kind === 'video'
                    ? 'Enter a valid link to a video sample.' : 'Enter a valid link to your portfolio or gallery.');
            }
        }

        $references = self::referenceFields($post['references'] ?? []);
        $phoneKey = static function (string $phone): string {
            $digits = preg_replace('/\D/', '', $phone);
            return strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;
        };
        $previousReference = null;
        foreach ($references as $index => $reference) {
            $number = $index + 1;
            $phone = $reference['phone'];
            $phoneDigits = $phoneKey($phone);
            if ($reference['name'] === '' || mb_strlen($reference['name']) > 120
                || $reference['relationship'] === '' || mb_strlen($reference['relationship']) > 120
                || strlen($phone) > 32 || !preg_match('/\A\+?[0-9(). -]+\z/', $phone)
                || strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
                throw new DomainException("Provide a name, work relationship and valid phone number for reference $number.");
            }
            $identity = [mb_strtolower($reference['name']), $phoneDigits];
            if ($identity === $previousReference) {
                throw new DomainException('Provide two different people as references.');
            }
            $previousReference = $identity;
        }
        $data['reference_contacts'] = json_encode($references, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        return $data;
    }

    public static function weeklySchedule(mixed $input): string
    {
        $availability = self::availabilityFields($input);
        foreach (self::WEEKDAYS as $day => $label) {
            $hours = $availability[$day];
            if ($hours['status'] === 'unavailable') {
                $availability[$day] = ['status' => 'unavailable'];
                continue;
            }
            if ($hours['status'] !== 'available') {
                throw new DomainException("Choose whether you are available on $label.");
            }
            if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $hours['start'])
                || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $hours['end'])
                || $hours['start'] === $hours['end']) {
                throw new DomainException("Choose different start and end times for $label.");
            }
        }
        return json_encode($availability, JSON_THROW_ON_ERROR);
    }

    public static function additionalRoles(mixed $input, string $primary): array
    {
        if (!is_array($input)) {
            return [];
        }
        $allowed = array_keys(self::roles());
        return array_values(array_diff(array_intersect(array_unique(array_filter($input, 'is_string')), $allowed), [$primary]));
    }

    public static function referenceFields(mixed $input): array
    {
        $references = [];
        for ($index = 0; $index < 2; $index++) {
            $row = is_array($input) && is_array($input[$index] ?? null) ? $input[$index] : [];
            foreach (['name', 'relationship', 'phone'] as $field) {
                $references[$index][$field] = is_string($row[$field] ?? null) ? trim($row[$field]) : '';
            }
        }
        return $references;
    }

    public static function availabilityFields(mixed $input): array
    {
        $schedule = [];
        foreach (array_keys(self::WEEKDAYS) as $day) {
            $hours = is_array($input) && is_array($input[$day] ?? null) ? $input[$day] : [];
            foreach (['status', 'start', 'end'] as $field) {
                $schedule[$day][$field] = is_string($hours[$field] ?? null) ? trim($hours[$field]) : '';
            }
        }
        return $schedule;
    }

    /** @return array{extension: string, bytes: string} */
    public static function resume(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new DomainException('Attach your résumé as a PDF or DOCX up to 2 MB.');
        }
        $temporary = $file['tmp_name'] ?? null;
        if ($error !== UPLOAD_ERR_OK || !is_string($temporary) || !is_uploaded_file($temporary)) {
            throw new DomainException('Upload a PDF or DOCX résumé up to 2 MB.');
        }
        $size = filesize($temporary);
        if ($size === false || $size < 1 || $size > self::MAX_RESUME_BYTES) {
            throw new DomainException('Upload a PDF or DOCX résumé up to 2 MB.');
        }
        $name = is_string($file['name'] ?? null) ? $file['name'] : '';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        $valid = match ($extension) {
            'pdf' => $mime === 'application/pdf',
            'docx' => in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)
                && self::isWordDocument($temporary),
            default => false,
        };
        if (!$valid) {
            throw new DomainException('Choose a valid PDF or DOCX résumé.');
        }
        $bytes = file_get_contents($temporary);
        if ($bytes === false || strlen($bytes) !== $size) {
            throw new DomainException('The résumé could not be read. Choose the file again.');
        }
        return ['extension' => $extension, 'bytes' => $bytes];
    }

    private static function isWordDocument(string $file): bool
    {
        if (!class_exists(\ZipArchive::class)) {
            return false;
        }
        $archive = new \ZipArchive();
        if ($archive->open($file, \ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            $types = $archive->getFromName('[Content_Types].xml', 32768);
            return is_string($types)
                && str_contains($types, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')
                && $archive->locateName('word/document.xml') !== false
                && $archive->locateName('word/vbaProject.bin', \ZipArchive::FL_NOCASE) === false;
        } finally {
            $archive->close();
        }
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
