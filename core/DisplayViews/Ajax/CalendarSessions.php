<?php
namespace DayTidy\DisplayViews\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Posts\View;
use DayTidy\DisplayViews\Config;
use DayTidy\DisplayViews\Renderer;
use DayTidy\DisplayViews\Types\FullCalendarView;
use DateTime;
use DateTimeZone;
use Exception;

class CalendarSessions extends AjaxHandler implements AjaxHandlerInterface
{
    private const MAX_RANGE_DAYS = 93;

    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-view-calendar-offerings',
            'request_key' => 'daytidy',
            'guest' => true,
            'nonce_action' => 'daytidy-view',
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $view_id = absint($data['view_id'] ?? 0);
        $config = Config::get($view_id);

        try
        {
            $start = new DateTime((string) ($data['start'] ?? 'now'), new DateTimeZone('UTC'));
            $end = new DateTime((string) ($data['end'] ?? '+1 month'), new DateTimeZone('UTC'));
        }
        catch (Exception $e)
        {
            return AjaxResult::failure(esc_html__('Calendar range is invalid.', 'daytidy'));
        }

        if ($end <= $start)
        {
            return AjaxResult::failure(esc_html__('Calendar range is invalid.', 'daytidy'));
        }

        $max_end = clone $start;
        $max_end->modify('+' . self::MAX_RANGE_DAYS . ' days');
        if ($end > $max_end) $end = $max_end;

        $view = (new Renderer())->view($view_id, $config);
        if (!$view instanceof FullCalendarView)
        {
            return AjaxResult::failure(esc_html__('View is not a full calendar.', 'daytidy'));
        }

        $records = $view->offerings($start, $end);
        $offerings = [];

        foreach ($records as $record)
        {
            $offering = $view->calendarSession($record);
            if (count($offering)) $offerings[] = $offering;
        }

        return AjaxResult::success('', ['offerings' => $offerings]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $view_id = absint($data['view_id'] ?? 0);

        if ($view_id <= 0 || get_post_type($view_id) !== View::PT || get_post_status($view_id) !== 'publish')
        {
            return AjaxValidationResult::invalid([esc_html__('View is invalid.', 'daytidy')]);
        }

        $config = Config::get($view_id);
        if (($config['type'] ?? '') !== 'full_calendar')
        {
            return AjaxValidationResult::invalid([esc_html__('View is not a full calendar.', 'daytidy')]);
        }

        return AjaxValidationResult::valid();
    }
}
