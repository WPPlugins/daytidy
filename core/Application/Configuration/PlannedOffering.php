<?php

namespace DayTidy\Application\Configuration;

use DateTimeZone;
use DayTidy\Config;
use DayTidy\Entities\Offering;
use DayTidy\Modules\Offering\Core\Module;
use DayTidy\TimeZone;

final class PlannedOffering extends Offering
{
    /** @var array<mixed> */
    private array $payload;

    /** @param array<mixed> $payload */
    public function __construct(int $id, array $payload)
    {
        parent::__construct($id, Config::general());
        $this->payload = $payload;
    }

    public function meta_get(string $key, $default, bool $single = true)
    {
        $fields = [Module::OFFERING_TYPE_META => 'type', 'daytidy_booking' => 'booking', 'daytidy_offering_options' => 'options'];
        return $this->payload[$fields[$key] ?? ''] ?? $default;
    }

    public function getTimeZone(): DateTimeZone
    {
        $zone = $this->payload['schedule']['timezone'] ?? 'global';
        return $zone === 'global' ? TimeZone::global() : new DateTimeZone($zone);
    }
}
