<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Config;

class PortalSettings
{
    const PAGE_ID = 'customer_portal_page_id';
    const CANCELLATION_ENABLED = 'customer_portal_cancellation_enabled';
    const CANCELLATION_CUTOFF_HOURS = 'customer_portal_cancellation_cutoff_hours';

    const DEFAULT_CUTOFF_HOURS = 24;
    const CODE_TTL = 900;
    const SESSION_TTL = 43200;

    /**
     * @return mixed[]
     */
    public static function booking(): array
    {
        return Config::module('booking');
    }

    public static function pageId(): int
    {
        return absint(self::booking()[self::PAGE_ID] ?? 0);
    }

    public static function cancellationEnabled(): bool
    {
        return absint(self::booking()[self::CANCELLATION_ENABLED] ?? 0) > 0;
    }

    public static function cancellationCutoffHours(): int
    {
        $hours = absint(self::booking()[self::CANCELLATION_CUTOFF_HOURS] ?? self::DEFAULT_CUTOFF_HOURS);

        return $hours > 0 ? $hours : self::DEFAULT_CUTOFF_HOURS;
    }
}
