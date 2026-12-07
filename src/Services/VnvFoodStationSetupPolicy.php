<?php

namespace App\Services;

final class VnvFoodStationSetupPolicy
{
    public const LEGACY_SETUP_SENTENCE = 'We require at least 2 hours for setup on the event day.';

    public const PUBLIC_MESSAGE = 'Food stations need at least one hour for setup before service. If you need the station ready earlier so guests do not see setup, extended on-site installer time is quoted separately; service staff arrive for the scheduled service.';

    public const PRODUCT_SLUGS = [
        'pasta-station',
        'taco-station',
        'pizza-station',
        'paella-tapas-station-from-27-77-per-guest-min-25',
        'crepes-station-1999-per-guest-25-guest-minimum-buffet-style',
        'shawarma-station',
        'salad-station-19-77-per-guest-minimum-25-guests',
        'd-e-s-s-e-r-t-s-19-00-per-guest-min-25',
        'hors-doeuvres-21-77-per-guest-min-25',
        'brunch-specials',
        'artisan-burger-station',
        'luxury-caviar-bar-experience',
    ];

    public const COMMERCIAL_OFFER_KEYS = [
        'brunch-stations',
        'artisan-burger-station',
        'salad-station',
        'dessert-station',
    ];

    public static function replaceLegacySetupText(string $description): string
    {
        return str_replace(self::LEGACY_SETUP_SENTENCE, self::PUBLIC_MESSAGE, $description);
    }
}
