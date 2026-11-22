<?php
namespace DayTidy\SchedulePicker;

use DayTidy\Config;
use DayTidy\Entities\Offering;
use DayTidy\Html;
use DayTidy\Plugin\Profile;
use DayTidy\Sessions\SessionLabel;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use Webilia\WP\Formats\Time as TimeFormat;
use Webilia\WP\Traits\View;

class Renderer
{
    use View;

    private ?Availability $availability;

    public function __construct(?Availability $availability = null)
    {
        $this->availability = $availability;
    }

    /**
     * @param mixed[] $options
     */
    public function render(array $options): string
    {
        $offering = $options['offering'] ?? null;
        if (!$offering instanceof Offering) return '';

        self::$profile = Profile::getInstance();

        $timezone = $offering->getTimeZone();
        $selected = $this->selected($options);
        $selected_date_value = $this->selectedDate($options, $timezone, $selected);
        $selected_time_value = sanitize_text_field((string) ($options['selected_time'] ?? ''));
        $requested_month = (string) ($options['month'] ?? '');
        if ($requested_month === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date_value))
        {
            $requested_month = substr($selected_date_value, 0, 7);
        }

        $available_only = !array_key_exists('available_only', $options) || (bool) $options['available_only'];
        $session_options = isset($options['session_options']) && is_array($options['session_options']) ? $options['session_options'] : [];
        $availability = $this->availability ?? new Availability($offering, $session_options, $available_only);
        $month = $this->month($requested_month, $timezone);
        if ($requested_month === '' && $selected_date_value === '')
        {
            $month = $this->firstAvailableMonth($availability, $month, $timezone);
        }

        $month_end = $month->modify('+1 month');
        $sessions = $availability->month(
            new DateTime($month->format('Y-m-d H:i:s'), $timezone),
            new DateTime($month_end->format('Y-m-d H:i:s'), $timezone)
        );
        $selected = $this->matchDateTimeSelection($selected, $sessions, $options, $timezone);
        $duration = 0;
        if (count($session_options) === 1)
        {
            $option = $offering->getOptions()->get((int) array_key_first($session_options));
            if ($option) $duration = $option->durationMinutes();
        }

        $days = $this->days($sessions, $timezone, $selected, $duration);
        $selected_summary = [];
        foreach ($days as $day)
        {
            foreach ($day['sessions'] as $session)
            {
                if (!$session['selected']) continue;
                $selected_summary[$session['value']] = $day['label'] . ' · ' . $session['time_label'];
            }
        }

        foreach ($selected as $value)
        {
            if (isset($selected_summary[$value])) continue;

            try
            {
                $selected_summary[$value] = SessionLabel::render($value, $offering, $duration);
            }
            catch (Exception $e)
            {
                $selected_summary[$value] = $value;
            }
        }

        $selected_date = $selected_date_value;

        if ($selected_date === '' || !isset($days[$selected_date])) $selected_date = (string) array_key_first($days);

        return self::view()->render('schedule-picker.default', [
            'offering' => $offering,
            'month' => $month,
            'month_label' => wp_date('F Y', $month->getTimestamp(), $timezone),
            'weeks' => $this->weeks($month, $days, $selected_date, (string) ($options['unavailable_dates'] ?? 'disabled')),
            'weekdays' => $this->weekdays($month),
            'days' => $days,
            'selected_summary' => $selected_summary,
            'selected_date' => $selected_date,
            'selected_date_value' => $selected_date_value,
            'selected_time_value' => $selected_time_value,
            'selected' => $selected,
            'multiple' => !empty($options['multiple']),
            'input_name' => (string) ($options['input_name'] ?? ''),
            'date_name' => (string) ($options['date_name'] ?? ''),
            'time_name' => (string) ($options['time_name'] ?? ''),
            'month_name' => (string) ($options['month_name'] ?? ''),
            'action' => (string) ($options['action'] ?? ''),
            'session_options' => $session_options,
            'compact_time_labels' => !empty($options['compact_time_labels']),
            'icon_class' => Html::get_daytidy_class('icon', $options['icon_context'] ?? null),
            'title_class' => Html::get_daytidy_class('title', $options['title_context'] ?? null),
            'next_month' => $month_end->format('Y-m'),
            'previous_enabled' => $month->format('Y-m') !== (new DateTimeImmutable('first day of this month', $timezone))->format('Y-m'),
            'next_enabled' => $availability->hasSessionsAfter(new DateTime($month_end->format('Y-m-d H:i:s'), $timezone)),
        ]);
    }

    private function month(string $value, DateTimeZone $timezone): DateTimeImmutable
    {
        $month = preg_match('/^\\d{4}-\\d{2}$/', $value) ? DateTimeImmutable::createFromFormat('!Y-m', $value, $timezone) : false;
        $current = new DateTimeImmutable('first day of this month 00:00:00', $timezone);

        if (!$month || $month < $current) return $current;

        return $month;
    }

    private function firstAvailableMonth(Availability $availability, DateTimeImmutable $month, DateTimeZone $timezone): DateTimeImmutable
    {
        $session = $availability->first(new DateTime($month->format('Y-m-d H:i:s'), $timezone));
        if (!$session) return $month;

        $session_month = new DateTimeImmutable($session->startDate('Y-m-01 00:00:00', $timezone), $timezone);

        return $session_month;
    }

    /**
     * @param mixed[] $options
     * @return string[]
     */
    private function selected(array $options): array
    {
        $selected = isset($options['selected']) && is_array($options['selected']) ? $options['selected'] : [];

        return array_values(array_filter(array_map('strval', $selected)));
    }

    /**
     * @param mixed[] $options
     * @param string[] $selected
     */
    private function selectedDate(array $options, DateTimeZone $timezone, array $selected): string
    {
        if (!empty($options['selected_date'])) return sanitize_text_field((string) $options['selected_date']);

        if (!count($selected)) return '';

        try
        {
            return (new DateTimeImmutable($selected[0], new DateTimeZone('UTC')))->setTimezone($timezone)->format(DateFormat::tech());
        }
        catch (Exception $e)
        {
            return '';
        }
    }

    /**
     * @param string[] $selected
     * @param \DayTidy\Sessions\Session[] $sessions
     * @param mixed[] $options
     * @return string[]
     */
    private function matchDateTimeSelection(array $selected, array $sessions, array $options, DateTimeZone $timezone): array
    {
        $date = sanitize_text_field((string) ($options['selected_date'] ?? ''));
        $time = sanitize_text_field((string) ($options['selected_time'] ?? ''));
        if ($date === '' || $time === '') return $selected;

        $UTC = new DateTimeZone('UTC');
        foreach ($sessions as $session)
        {
            if ($session->startDate(DateFormat::tech(), $timezone) !== $date) continue;
            if ($session->startTime(TimeFormat::tech(), $timezone) !== $time) continue;

            $selected[] = $session->startDateTime(DateTimeFormat::tech(), $UTC);
            break;
        }

        return array_values(array_unique($selected));
    }

    /**
     * @param \DayTidy\Sessions\Session[] $sessions
     * @param string[] $selected
     * @return array<string, mixed[]>
     */
    private function days(array $sessions, DateTimeZone $timezone, array $selected, int $duration = 0): array
    {
        $days = [];
        $UTC = new DateTimeZone('UTC');

        foreach ($sessions as $session)
        {
            if ($duration > 0)
            {
                // Use elapsed service time without buffers, preserving the source session.
                $start = (clone $session->getStart())->setTimezone($UTC);
                $session = (clone $session)
                    ->setStart($start)
                    ->setEnd((clone $start)->add(new DateInterval('PT' . $duration . 'M')));
            }

            $date = $session->startDate(DateFormat::tech(), $timezone);
            $value = $session->startDateTime(DateTimeFormat::tech(), $UTC);
            if (!isset($days[$date]))
            {
                $days[$date] = [
                    'count' => 0,
                    'label' => $session->startDate(DateFormat::wp(), $timezone),
                    'time_heading' => sprintf(
                        esc_html__('Times for %s · Local time', 'daytidy'),
                        $session->startDate('l, j F', $timezone)
                    ),
                    'sessions' => [],
                ];
            }

            $days[$date]['count']++;
            $days[$date]['sessions'][] = [
                'value' => $value,
                'label' => $session->periodDateTime($timezone),
                'time_label' => $session->startTime(null, $timezone) . ' - ' . $session->endTime(null, $timezone),
                'date' => $date,
                'time' => $session->startTime(TimeFormat::tech(), $timezone),
                'selected' => in_array($value, $selected, true),
            ];
        }

        return $days;
    }

    /**
     * @param array<string, mixed[]> $days
     * @return array<int, array<int, mixed[]>>
     */
    private function weeks(DateTimeImmutable $month, array $days, string $selected_date, string $unavailable_dates): array
    {
        $start = $this->calendarStart($month);
        $today = (new DateTimeImmutable('now', $month->getTimezone()))->format(DateFormat::tech());
        $weeks = [];

        for ($week = 0; $week < 6; $week++)
        {
            $row = [];
            for ($day = 0; $day < 7; $day++)
            {
                $date = $start->modify('+' . (($week * 7) + $day) . ' days');
                $key = $date->format(DateFormat::tech());
                $current = $date->format('Y-m') === $month->format('Y-m');
                $available = isset($days[$key]);
                $row[] = [
                    'date' => $key,
                    'number' => $date->format('j'),
                    'current' => $current,
                    'available' => $available,
                    'hidden' => $current && !$available && $unavailable_dates === 'hidden',
                    'selected' => $key === $selected_date,
                    'today' => $key === $today,
                    'count' => $available ? (int) $days[$key]['count'] : 0,
                    'label' => wp_date('F j, Y', $date->getTimestamp(), $date->getTimezone()),
                ];
            }

            $weeks[] = $row;
        }

        return $weeks;
    }

    private function calendarStart(DateTimeImmutable $month): DateTimeImmutable
    {
        $start_of_week = (int) get_option('start_of_week', 0);
        $offset = ((int) $month->format('w') - $start_of_week + 7) % 7;

        return $month->modify('-' . $offset . ' days');
    }

    /** @return string[] */
    private function weekdays(DateTimeImmutable $month): array
    {
        $days = [];
        $start = $this->calendarStart($month);
        for ($offset = 0; $offset < 7; $offset++)
        {
            $date = $start->modify('+' . $offset . ' days');
            $days[] = wp_date('D', $date->getTimestamp(), $date->getTimezone());
        }

        return $days;
    }
}
