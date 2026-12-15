<?php
declare(strict_types=1);

final class ServiceArea
{
    public const DEFAULTS = ['Broward', 'Miami-Dade', 'Palm Beach'];

    // Florida Department of State: https://dos.fl.gov/library-archives/research/florida-information/government/local-resources/fl-counties
    public const FLORIDA = ['Alachua', 'Baker', 'Bay', 'Bradford', 'Brevard', 'Broward', 'Calhoun', 'Charlotte',
        'Citrus', 'Clay', 'Collier', 'Columbia', 'DeSoto', 'Dixie', 'Duval', 'Escambia', 'Flagler', 'Franklin',
        'Gadsden', 'Gilchrist', 'Glades', 'Gulf', 'Hamilton', 'Hardee', 'Hendry', 'Hernando', 'Highlands',
        'Hillsborough', 'Holmes', 'Indian River', 'Jackson', 'Jefferson', 'Lafayette', 'Lake', 'Lee', 'Leon',
        'Levy', 'Liberty', 'Madison', 'Manatee', 'Marion', 'Martin', 'Miami-Dade', 'Monroe', 'Nassau',
        'Okaloosa', 'Okeechobee', 'Orange', 'Osceola', 'Palm Beach', 'Pasco', 'Pinellas', 'Polk', 'Putnam',
        'Santa Rosa', 'Sarasota', 'Seminole', 'St. Johns', 'St. Lucie', 'Sumter', 'Suwannee', 'Taylor', 'Union',
        'Volusia', 'Wakulla', 'Walton', 'Washington'];

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    public static function install(PDO $db): void
    {
        $suffix = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE county=county' : 'ON CONFLICT(county) DO NOTHING';
        $stmt = $db->prepare("INSERT INTO club_service_counties (county,enabled,updated_at) VALUES (?,1,?) $suffix");
        foreach (self::DEFAULTS as $county) $stmt->execute([$county,time()]);
    }

    public function configured(): array
    {
        $rows = array_fill_keys(self::DEFAULTS, true);
        foreach ($this->db->query('SELECT county,enabled FROM club_service_counties ORDER BY county') as $row) {
            $rows[$row['county']] = (bool)$row['enabled'];
        }
        return $rows;
    }

    public function enabled(): array { return array_keys(array_filter($this->configured())); }

    public static function publicCounties(): array
    {
        try {
            return (new Club(connectClub(), sendClubLink(...)))->serviceArea()->enabled();
        } catch (RuntimeException $e) {
            error_log('Waterfront service area unavailable: ' . get_class($e));
            return [];
        }
    }

    public static function coverageLabel(array $counties): string
    {
        if (!$counties) return 'We are not accepting new locations right now.';
        return 'Currently accepting locations in: ' . implode(', ', $counties) . '.';
    }

    public function save(array $admin, string $county, bool $enabled): void
    {
        $this->club->staffOnly($admin, true);
        if (!in_array($county, self::FLORIDA, true)) throw new ClubError('Choose a valid Florida county.');
        $suffix = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),updated_at=VALUES(updated_at),updated_by=VALUES(updated_by)'
            : 'ON CONFLICT(county) DO UPDATE SET enabled=excluded.enabled,updated_at=excluded.updated_at,updated_by=excluded.updated_by';
        $stmt = $this->db->prepare("INSERT INTO club_service_counties (county,enabled,updated_at,updated_by) VALUES (?,?,?,?) $suffix");
        $stmt->execute([$county,(int)$enabled,time(),$admin['id']]);
        $this->club->audit($admin['id'], $enabled ? 'service_county_enabled' : 'service_county_paused', $county);
    }
}
