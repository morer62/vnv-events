<?php
namespace App\Services;

use DomainException;

final class WaterfrontInterestLocation
{
    private const COUNTIES = ['Broward County'=>'Broward','Miami-Dade County'=>'Miami-Dade','Palm Beach County'=>'Palm Beach'];
    private const CITIES = [
        'Fort Lauderdale'=>['Broward',26.1224,-80.1373], 'Weston'=>['Broward',26.1004,-80.3998],
        'Sunrise'=>['Broward',26.1669,-80.2566], 'Hollywood'=>['Broward',26.0112,-80.1495],
        'Plantation'=>['Broward',26.1276,-80.2331], 'Davie'=>['Broward',26.0765,-80.2521],
        'Coral Springs'=>['Broward',26.2712,-80.2706], 'Pembroke Pines'=>['Broward',26.0078,-80.2963],
        'Parkland'=>['Broward',26.3101,-80.2373], 'Pompano Beach'=>['Broward',26.2379,-80.1248],
        'Miami'=>['Miami-Dade',25.7617,-80.1918], 'Miami Beach'=>['Miami-Dade',25.7907,-80.1300],
        'Coral Gables'=>['Miami-Dade',25.7215,-80.2684], 'Doral'=>['Miami-Dade',25.8195,-80.3553],
        'Aventura'=>['Miami-Dade',25.9565,-80.1392], 'Homestead'=>['Miami-Dade',25.4687,-80.4776],
        'West Palm Beach'=>['Palm Beach',26.7153,-80.0534], 'Boca Raton'=>['Palm Beach',26.3683,-80.1289],
        'Delray Beach'=>['Palm Beach',26.4615,-80.0728], 'Boynton Beach'=>['Palm Beach',26.5318,-80.0905],
        'Palm Beach Gardens'=>['Palm Beach',26.8234,-80.1386], 'Jupiter'=>['Palm Beach',26.9342,-80.0942],
        'Wellington'=>['Palm Beach',26.6618,-80.2684],
    ];

    public static function query(mixed $input): string
    {
        $value = is_string($input) ? trim($input) : '';
        if (!preg_match('/^(?:[0-9]{5}|[\p{L}][\p{L} .,’\x27-]{1,79})$/uD', $value)) {
            throw new DomainException('Enter a Florida city or a five-digit ZIP code, not a street address.');
        }
        return $value;
    }

    public static function verify(string $value): array
    {
        $city = trim((string)preg_replace('/\s*,\s*(?:FL|Florida)$/i', '', $value));
        foreach (self::CITIES as $name => [$county,$lat,$lng]) {
            if (strcasecmp($city, $name) === 0) return ['city'=>$name,'county'=>$county,'lat'=>$lat,'lng'=>$lng];
        }
        $key = $_ENV['GOOGLE_MAPS_API_KEY'] ?? $_ENV['GOOGLE_KEY'] ?? '';
        if (!is_string($key) || trim($key) === '') throw new DomainException('ZIP lookup is unavailable right now. Try entering your Florida city instead.');
        $url = 'https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query([
            'address'=>$value,'components'=>'country:US|administrative_area:FL','key'=>$key,
        ], '', '&', PHP_QUERY_RFC3986);
        $context = stream_context_create(['http'=>['timeout'=>4,'follow_location'=>0]]);
        $raw = @file_get_contents($url, false, $context);
        $response = is_string($raw) ? json_decode($raw, true) : null;
        if (($response['status'] ?? null) === 'ZERO_RESULTS') throw new DomainException('We couldn’t find that location. Try a Florida city or a nearby ZIP code.');
        if (($response['status'] ?? null) !== 'OK') throw new DomainException('Location lookup is temporarily unavailable. Try entering your Florida city.');
        $matches = [];
        foreach (($response['results'] ?? []) as $result) {
            $location = self::parse($result, $value);
            if ($location !== null) $matches[$location['county'] . '|' . $location['city']] = $location;
        }
        if (count($matches) === 1) return reset($matches);
        if (count($matches) > 1) throw new DomainException('That location has more than one match. Please enter your city.');
        throw new DomainException('The club currently serves Broward, Miami-Dade and Palm Beach County.');
    }

    public static function parse(array $result, string $query): ?array
    {
        if (!empty($result['partial_match'])) return null;
        $c = [];
        foreach (($result['address_components'] ?? []) as $component) {
            foreach ($component['types'] ?? [] as $type) $c[$type] = $component;
        }
        $county = self::COUNTIES[$c['administrative_area_level_2']['long_name'] ?? ''] ?? null;
        $city = $c['locality']['long_name'] ?? $c['postal_town']['long_name'] ?? $c['sublocality']['long_name'] ?? '';
        if ($city === '' && ctype_digit($query)) $city = 'ZIP ' . $query;
        $lat = $result['geometry']['location']['lat'] ?? null;
        $lng = $result['geometry']['location']['lng'] ?? null;
        $matches = ctype_digit($query) ? ($c['postal_code']['short_name'] ?? '') === $query
            : (bool)array_intersect($result['types'] ?? [], ['locality','sublocality','neighborhood','administrative_area_level_3']);
        if (!$matches || $county === null || ($c['country']['short_name'] ?? '') !== 'US'
            || ($c['administrative_area_level_1']['short_name'] ?? '') !== 'FL' || !is_string($city)
            || $city === '' || mb_strlen($city) > 120 || !is_numeric($lat) || !is_numeric($lng)
            || $lat < 25 || $lat > 27.2 || $lng < -81.2 || $lng > -79.8) return null;
        return ['city'=>$city,'county'=>$county,'lat'=>(float)$lat,'lng'=>(float)$lng];
    }
}
