<?php
namespace DayTidy\Sessions\Adapters;

use DayTidy\Interfaces\Offering\SessionsAdapter;
use DateTime;
use Exception;

class Custom extends Adapter implements SessionsAdapter
{
    /**
     * Convert DB Records to appropriate structure
     *
     * @param mixed[] $records
     * @throws Exception
     * @return mixed[]
     */
    public function convert(array $records): array
    {
        $sessions = [];
        foreach ($records as $record)
        {
            $sessions[] = [
                'start' => new DateTime($record->starts_at, $this->offering->getTimeZone()),
                'end' => new DateTime($record->ends_at, $this->offering->getTimeZone())
            ];
        }

        return $sessions;
    }
}
