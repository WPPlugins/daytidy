<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\Core\Admin\BookingsCalendarEvents;
use DayTidy\Modules\Booking\Core\Admin\BookingsOperationsPage;

class AdminBookingsCalendarEventsAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => BookingsOperationsPage::EVENTS_ACTION,
            'request_key' => 'daytidy_admin_bookings',
            'nonce_action' => BookingsOperationsPage::NONCE_ACTION,
            'capability' => Capabilities::MANAGE_BOOKINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $result = (new BookingsCalendarEvents())->events(
            sanitize_text_field((string) ($data['start'] ?? '')),
            sanitize_text_field((string) ($data['end'] ?? ''))
        );

        return AjaxResult::success('', $result);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $start = sanitize_text_field((string) ($data['start'] ?? ''));
        $end = sanitize_text_field((string) ($data['end'] ?? ''));

        if (!(new BookingsCalendarEvents())->validRange($start, $end))
        {
            return AjaxValidationResult::invalid([
                esc_html__('Calendar date range is invalid.', 'daytidy'),
            ]);
        }

        return AjaxValidationResult::valid();
    }
}
