<?php
namespace DayTidy\Entities;

use DayTidy\Config;
use DayTidy\Data\GeneralSettings;
use DayTidy\Sessions\Adapters\Adapter as SessionsAdapter;
use DayTidy\Interfaces\Offering\SessionsAdapter as SessionsAdapterInterface;
use DayTidy\TimeZone;
use DateInterval;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\Entities\Post;
use DayTidy\Interfaces\Advent as AdventInterface;

/**
 * Class Advent Entity
 * It is parent of bookable post entities.
 *
 * @package DayTidy\Entities
 */
class Advent extends Post implements AdventInterface
{
    protected GeneralSettings $settings;

    /**
     * Constructor
     * @param int $id
     * @param GeneralSettings $settings
     */
    public function __construct(int $id, GeneralSettings $settings)
    {
        parent::__construct($id);

        // General Settings
        $this->settings = $settings;
    }

    /**
     * Return Advent Instance by ID
     *
     * @param int $id
     * @return Advent
     */
    public static function getInstanceById(int $id): Advent
    {
        return new self($id, Config::general());
    }

    public function sessions(): SessionsAdapterInterface
    {
        return SessionsAdapter::get($this);
    }

    public function getTimeZone(): DateTimeZone
    {
        return TimeZone::entity($this->id());
    }

    /**
     * @param string $datetime
     * @param string $format
     * @return string
     */
    public function date(string $datetime, string $format = ''): string
    {
        // Format
        if (!$format) $format = $this->settings->datetimeFormat();

        // Timestamp
        if (!is_numeric($datetime)) $datetime = strtotime($datetime);

        // DateTime
        return (new DateTime())
            ->setTimestamp($datetime)
            ->setTimezone($this->getTimeZone())
            ->format($format);
    }

    public function getInterval(): DateInterval
    {
        // Get Duration in ISO format
        $duration = trim((string) $this->meta_get('daytidy_schedule_duration_iso', ''));
        if ($duration === '') $duration = 'PT2H';

        // Return DateInterval Object
        try
        {
            return new DateInterval($duration);
        }
        catch (Exception $e)
        {
            return new DateInterval('PT2H');
        }
    }
}
