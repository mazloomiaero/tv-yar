<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Catalog status that means services are finished (اتمام خدمات).
 * Lookup is by CODE. NAME is only the default display label.
 */
final class ClosedServiceStatus
{
    public const CODE = 'closed';

    public const NAME = 'اتمام خدمات';
}
