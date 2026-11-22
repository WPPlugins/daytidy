<?php
namespace DayTidy\Sessions\Adapters;

use DayTidy\Interfaces\Offering\SessionsAdapter;
use DayTidy\Sessions\Session;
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
                'start' => Session::recordTime($record, 'starts_at', $this->offering->getTimeZone()),
                'end' => Session::recordTime($record, 'ends_at', $this->offering->getTimeZone())
            ];
        }

        return $sessions;
    }
}
