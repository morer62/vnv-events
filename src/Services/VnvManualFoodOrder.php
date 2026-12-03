<?php

namespace App\Services;

use App\Utils\SiteContext;

final class VnvManualFoodOrder
{
    public const OWNER = SiteContext::DEFAULT_BUSINESS_OWNER_ID;
    public const SITE = SiteContext::DEFAULT_SITE_KEY;
    public const NAMES = ['GOURMET_TO_GO' => 'Gourmet To Go', 'CORPORATE_BOXED_MEALS' => 'Corporate Boxed Meals'];
}
