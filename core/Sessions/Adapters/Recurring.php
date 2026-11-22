<?php
namespace DayTidy\Sessions\Adapters;

use DayTidy\Interfaces\Offering\SessionsAdapter;
use DayTidy\Sessions\Session;
use Exception;

class Recurring extends Adapter implements SessionsAdapter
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
            $sessions[] = Session::recordTime($record, 'starts_at', $this->offering->getTimeZone());
        }

        return $sessions;
    }
}
