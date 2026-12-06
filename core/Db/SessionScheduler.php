<?php
namespace DayTidy\Db;

use DayTidy\Application\ServiceError;
use DayTidy\Booking\CapacityLocks;
use DayTidy\Data\RepeatTypes;
use DayTidy\Sessions;
use DayTidy\Posts\Offering;
use DayTidy\Recurrence\IntradaySchedule;
use Carbon\Carbon;
use DateTimeZone;
use Exception;
use DayTidy\Db;
use Webilia\WP\Formats\DateTime;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Initiable;
use DayTidy\Interfaces\Advent as AdventInterface;

class SessionScheduler implements Initiable
{
    /**
     * Initialize the SessionScheduler
     *
     * @return void
     */
    public function init(): void
    {
        /**
         * Run the scheduler function in cronjob.
         * The cronjob is created during plugin activation
         *
         * @see \DayTidy\Plugin\Hooks
         */
        add_action('DayTidy/C__HourlySchedule', [$this, 'cron']);
    }

    /**
     * DayTidy Function for Session Scheduler Cronjob
     *
     * @return void
     * @throws Exception
     */
    public function cron(): void
    {
        $rolling = (new PostQuery())
            ->postTypes([Offering::PT])
            ->metaQuery([IntradaySchedule::REFILL => ['key' => IntradaySchedule::REFILL, 'compare' => '<=',
                'value' => gmdate('Y-m-d H:i:s'), 'type' => 'DATETIME']])
            ->order(IntradaySchedule::REFILL . ' modified', 'ASC')
            ->limit(20)
            ->entities();
        foreach ($rolling as $entity)
        {
            try { IntradaySchedule::refill($entity); }
            catch (ServiceError $error) { do_action('DayTidy/A__IntradaySchedule__refill_failed', $entity->id(), $error->reason()); }
        }

        /**
         * Get Offerings
         *
         * Only get those posts that do not have any session or
         * their sessions are generated for less than 7 years.
         */
        $entities = (new PostQuery())
            ->postTypes([Offering::PT])
            ->metaQuery([
                'relation' => 'AND',
                ['key' => IntradaySchedule::META, 'compare' => 'NOT EXISTS'],
                [
                    'relation' => 'OR',
                    [
                        'key' => 'daytidy_sessions_generated_until',
                        'compare' => 'NOT EXISTS',
                    ],
                    'daytidy_sessions_generated_until' => [
                        'key' => 'daytidy_sessions_generated_until',
                        'compare' => '<',
                        'value' => Carbon::now('UTC')->addYears(7)->format('Y-m-d H:i:s'),
                        'type' => 'DATETIME',
                    ],
                ],
            ])
            ->order('daytidy_sessions_generated_until modified', 'ASC')
            ->limit(100)
            ->entities();

        // Append New Schedule
        foreach ($entities as $entity)
        {
            $lock = new CapacityLocks();
            if (!$lock->acquireOffering($entity->id(), 0)) continue;
            try
            {
                wp_cache_delete($entity->id(), 'post_meta');
                if ($entity->meta_get(IntradaySchedule::META, null) !== null) continue;
                $this->scheduleLegacy($entity);
            }
            finally { $lock->release(); }
        }
    }

    private function scheduleLegacy(AdventInterface $entity): void
    {
        // Frequency
        $frequency = $entity->meta_get('daytidy_freq', RepeatTypes::CUSTOM);

        // Maximum Sessions to Create
        $maximum = $this->getMaximum($frequency);

        // Reschedule Sessions for Custom Repeats
        if ($frequency === RepeatTypes::CUSTOM) $this->reschedule($entity, $maximum);
        // Append Sessions
        else $this->append($entity, $maximum);
    }

    /**
     * Reschedule Sessions
     *
     * @param AdventInterface $entity
     * @param int $maximum
     * @return void
     * @throws Exception
     */
    public function reschedule(AdventInterface $entity, int $maximum = 200): void
    {
        // Clean Current Schedule
        $this->clean($entity);

        // New Sessions
        $this->schedule($entity, $maximum);
    }

    /** The command caller owns the transaction. Report a failed delete, insert or update. */
    public function rescheduleChecked(AdventInterface $entity, int $maximum, bool $includeStart = false): void
    {
        if ($this->clean($entity) === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $this->schedule($entity, $maximum, null, true, $includeStart);
    }

    /**
     * Append new Sessions to the Existing Ones
     *
     * @param AdventInterface $entity
     * @param int $maximum
     * @return void
     * @throws Exception
     */
    public function append(AdventInterface $entity, int $maximum = 50): void
    {
        $this->extend($entity, $maximum);
    }

    /** True when sessions were added, false at the end, null at the generation ceiling. */
    public function extend(AdventInterface $entity, int $maximum): ?bool
    {
        $start = $this->timeToContinue($entity->id());
        if ($start && strtotime($start) > strtotime('+7 years', current_time('timestamp'))) return null;

        return $this->schedule($entity, $maximum, $start);
    }

    /**
     * Schedule Sessions
     *
     * @param AdventInterface $entity
     * @param int $maximum
     * @param string|null $date
     * @return bool
     * @throws Exception
     */
    public function schedule(AdventInterface $entity, int $maximum = 50, ?string $date = null, bool $checked = false, bool $includeStart = false): bool
    {
        $intraday = IntradaySchedule::read($entity);
        if ($intraday)
        {
            $ranges = $intraday->first($maximum);
            IntradaySchedule::insert($entity, new Db(), $ranges);
            $last = end($ranges);
            if ($last) $entity->meta_save('daytidy_sessions_generated_until', $last[0]);
            return (bool) $ranges;
        }

        // Get Sessions
        $sessions = Sessions::getByRecurrence($entity, $maximum, $date, $includeStart);

        // No new date found
        if (Arr::not($sessions) || !count($sessions))
        {
            // Delete Flag
            $entity->meta_delete('daytidy_sessions_generated_until');

            return false;
        }

        // Database
        $db = new Db();

        // Public Offering
        $visible = (int) $entity->meta_get('daytidy_public', 1);

        // UTC Timezone
        $UTC = new DateTimeZone('UTC');

        // DateTime Format
        $format = DateTime::tech();

        // Default Flag
        $flag = Carbon::now('UTC')->format($format);

        // Create Sessions
        foreach ($sessions as $session)
        {
            // Start & End Datetimes based on entity timezone
            $start = $session->startDateTime($format);
            $end = $session->endDateTime($format);

            // Start & End Datetimes based on UTC timezone
            $startUTC = $flag = $session->setTimeZone($UTC)->startDateTime($format);
            $endUTC = $session->setTimeZone($UTC)->endDateTime($format);

            // Check Session Existence
            $session_id = $db->getVar($db->prepare(
                "SELECT `id`
                FROM `#__daytidy_sessions`
                WHERE `offering_id` = %d
                AND `starts_at` = %s",
                $entity->id(),
                $start
            ));

            // Update if Exists
            if ($checked && $db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($session_id)
            {
                $updated = $db->update('daytidy_sessions', [
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'starts_at_utc' => $startUTC,
                    'ends_at_utc' => $endUTC,
                    'visible' => $visible,
                ], [
                    'id' => (int) $session_id,
                ], [
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%d',
                ], [
                    '%d',
                ]);

                if ($checked && $updated === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
                continue;
            }

            // Create New
            $inserted = $db->insert('daytidy_sessions', [
                'offering_id' => $entity->id(),
                'starts_at' => $start,
                'ends_at' => $end,
                'starts_at_utc' => $startUTC,
                'ends_at_utc' => $endUTC,
                'visible' => $visible,
            ], [
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
            ]);
            if ($checked && $inserted === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        // Update Flag
        $entity->meta_save('daytidy_sessions_generated_until', $flag);

        return true;
    }

    /**
     * Removes all sessions
     *
     * @param AdventInterface $entity
     * @return mixed
     */
    public function clean(AdventInterface $entity)
    {
        // Database
        $db = new Db();

        // Remove Meta
        $entity->meta_delete('daytidy_sessions_generated_until');

        // Remove All Scheduled Sessions
        return $db->delete('daytidy_sessions', [
            'offering_id' => $entity->id(),
        ], [
            '%d',
        ]);
    }

    /**
     * Returns a datetime string to continue scheduling sessions
     * or returns null if nothing already scheduled.
     *
     * @param int $offering_id
     * @return string|null
     */
    public function timeToContinue(int $offering_id): ?string
    {
        // Database
        $db = new Db();

        $starts_at = $db->getVar($db->prepare(
            "SELECT MAX(`starts_at`)
            FROM `#__daytidy_sessions`
            WHERE `offering_id` = %d",
            $offering_id
        ));

        return $starts_at ? (string) $starts_at : null;
    }

    /**
     * Returns maximum amount of sessions that should
     * be created for each post based on frequency.
     *
     * @param string $frequency
     * @return int
     */
    public static function getMaximum(string $frequency): int
    {
        if ($frequency === RepeatTypes::DAILY) return 370;
        else if ($frequency === RepeatTypes::MINUTELY) return 500;
        else if ($frequency === RepeatTypes::HOURLY) return 500;
        else if ($frequency === RepeatTypes::CUSTOM) return 200;
        else if ($frequency === RepeatTypes::WEEKLY) return 100;
        else if ($frequency === RepeatTypes::MONTHLY) return 50;
        else if ($frequency === RepeatTypes::YEARLY) return 20;

        return 50;
    }
}
