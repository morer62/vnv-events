<?php
namespace App\Services;

use DomainException;

final class WaterfrontInterestLocation
{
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

    public static function cities(): array
    {
        return self::CITIES;
    }

    public static function query(mixed $input): string
    {
        $value = is_string($input) ? trim($input) : '';
        if (!preg_match('/^(?:[0-9]{5}|[\p{L}][\p{L} .,’\x27-]{1,119}|[0-9]{1,7}[A-Za-z]?(?:-\d+)?\s+[\p{L}\p{N} .,\x27#\/-]{2,108})$/uD', $value)
            || (preg_match('/^\d+\D/', $value) && !preg_match('/\p{L}/u', $value))) {
            throw new DomainException('Enter a South Florida address, city or five-digit ZIP code.');
        }
        return $value;
    }

    private static function mapsKey(): string
    {
        return trim((string)($_ENV['GOOGLE_MAPS_API_KEY'] ?? $_ENV['GOOGLE_KEY'] ?? ''));
    }

    public static function suggest(mixed $input, array $counties): array
    {
        $value = is_string($input) ? trim($input) : '';
        if (!$counties || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,’\x27#\/-]{1,119}$/uD', $value)) return [];
        if (!preg_match('/^\d/', $value)) {
            $cities = [];
            foreach (self::CITIES as $city => [$county]) {
                if (in_array($county, $counties, true) && stripos($city, $value) !== false) {
                    $cities[] = ['value'=>$city,'label'=>$city . ', ' . $county . ' County'];
                }
            }
            if ($cities || mb_strlen($value) < 4) return array_slice($cities, 0, 5);
        } elseif (!preg_match('/^\d+\s+.{3,}$/uD', $value)) {
            return [];
        }
        return self::suggestAddress($value, $counties, self::mapsKey());
    }

    /** The private portal needs the full address, including for city and neighborhood searches. */
    public static function suggestAddress(string $value, array $counties, string $key): array
    {
        $value = trim($value);
        if (!$counties || $key === '' || preg_match('/[\r\n]/', $key)
            || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,’\x27#\/-]{2,119}$/uD', $value)) return [];
        $expanded = (bool)array_diff($counties, \ServiceArea::DEFAULTS);
        $content = json_encode([
            'input'=>$value,'includedRegionCodes'=>['us'],'languageCode'=>'en',
            'locationRestriction'=>['rectangle'=>$expanded
                ? ['low'=>['latitude'=>24.3,'longitude'=>-87.7],'high'=>['latitude'=>31.1,'longitude'=>-79.8]]
                : ['low'=>['latitude'=>25.1,'longitude'=>-81.05],'high'=>['latitude'=>27.24,'longitude'=>-79.95]]],
        ], JSON_THROW_ON_ERROR);
        $context = stream_context_create(['http'=>[
            'method'=>'POST','header'=>"Content-Type: application/json\r\nX-Goog-Api-Key: $key\r\nX-Goog-FieldMask: suggestions.placePrediction.text.text",
            'content'=>$content,'timeout'=>2.5,'follow_location'=>0,
        ]]);
        $raw = @file_get_contents('https://places.googleapis.com/v1/places:autocomplete', false, $context);
        if (is_string($raw)) {
            $result = json_decode($raw, true);
            return self::suggestionLabels(array_map(static fn ($row) => $row['placePrediction']['text']['text'] ?? '',
                (array)($result['suggestions'] ?? [])));
        }
        // Existing VNV Maps projects may have legacy Places enabled instead.
        $legacy = @file_get_contents('https://maps.googleapis.com/maps/api/place/autocomplete/json?' . http_build_query([
            'input'=>$value,'components'=>'country:us','language'=>'en','key'=>$key,
        ] + ($expanded ? [] : ['location'=>'26.15,-80.24','radius'=>105000,'strictbounds'=>'true']),
            '', '&', PHP_QUERY_RFC3986), false, stream_context_create(['http'=>['timeout'=>2.5,'follow_location'=>0]]));
        $result = is_string($legacy) ? json_decode($legacy, true) : null;
        return self::suggestionLabels(array_column((array)($result['predictions'] ?? []), 'description'));
    }

    private static function suggestionLabels(array $values): array
    {
        $suggestions = [];
        foreach ($values as $label) {
            if (!is_string($label)) continue;
            $value = trim((string)preg_replace('/,\s*(?:United States|USA)$/i', '', $label));
            try { self::query($value); } catch (DomainException) { continue; }
            $suggestions[$value] = ['value'=>$value,'label'=>$value,'google'=>true];
        }
        return array_slice(array_values($suggestions), 0, 5);
    }

    public static function verify(string $value, array $counties): array
    {
        if (!$counties) throw new DomainException(\ServiceArea::coverageLabel($counties));
        $city = trim((string)preg_replace('/\s*,\s*(?:FL|Florida)$/i', '', $value));
        foreach (self::CITIES as $name => [$county,$lat,$lng]) {
            if (strcasecmp($city, $name) !== 0) continue;
            if (!in_array($county, $counties, true)) throw new DomainException(\ServiceArea::coverageLabel($counties));
            return ['city'=>$name,'county'=>$county,'lat'=>$lat,'lng'=>$lng];
        }
        $key = self::mapsKey();
        if ($key === '') throw new DomainException('Address and ZIP lookup are unavailable right now. Try entering your Florida city instead.');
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
            $location = self::parse($result, $value, $counties);
            if ($location !== null) $matches[$location['county'] . '|' . $location['city']] = $location;
        }
        if (count($matches) === 1) return reset($matches);
        if (count($matches) > 1) throw new DomainException('That location has more than one match. Please enter your city.');
        throw new DomainException(\ServiceArea::coverageLabel($counties));
    }

    public static function parse(array $result, string $query, array $counties): ?array
    {
        if (!empty($result['partial_match'])) return null;
        $c = [];
        foreach (($result['address_components'] ?? []) as $component) {
            foreach ($component['types'] ?? [] as $type) $c[$type] = $component;
        }
        $countyName = preg_replace('/\s+County$/i', '', $c['administrative_area_level_2']['long_name'] ?? '');
        $countyName = preg_replace('/^Saint /i', 'St. ', $countyName);
        $county = null;
        foreach ($counties as $name) {
            if (strcasecmp($name, $countyName) === 0) { $county = $name; break; }
        }
        $city = $c['locality']['long_name'] ?? $c['postal_town']['long_name'] ?? $c['sublocality']['long_name'] ?? '';
        if ($city === '' && ctype_digit($query)) $city = 'ZIP ' . $query;
        $lat = $result['geometry']['location']['lat'] ?? null;
        $lng = $result['geometry']['location']['lng'] ?? null;
        $isStreet = preg_match('/^(\d+[A-Za-z]?(?:-\d+)?)\s+/', $query, $street);
        $matches = ctype_digit($query) ? ($c['postal_code']['short_name'] ?? '') === $query
            : ($isStreet ? strcasecmp($c['street_number']['long_name'] ?? '', $street[1]) === 0 && !empty($c['route'])
                : (bool)array_intersect($result['types'] ?? [], ['locality','sublocality','neighborhood','administrative_area_level_3']));
        if (!$matches || $county === null || ($c['country']['short_name'] ?? '') !== 'US'
            || ($c['administrative_area_level_1']['short_name'] ?? '') !== 'FL' || !is_string($city)
            || $city === '' || mb_strlen($city) > 120 || !is_numeric($lat) || !is_numeric($lng)
            || $lat < 24.3 || $lat > 31.1 || $lng < -87.7 || $lng > -79.8) return null;
        // Do not store, return, or show a marker at a house or a provider's coordinates.
        // Use our own city labels/centroids when available; otherwise keep the regional map.
        $center = self::CITIES[$city] ?? null;
        if (($center[0] ?? null) !== $county) $center = null;
        return ['city'=>$city,'county'=>$county,'lat'=>$center[1] ?? null,'lng'=>$center[2] ?? null,'google'=>true];
    }
}
