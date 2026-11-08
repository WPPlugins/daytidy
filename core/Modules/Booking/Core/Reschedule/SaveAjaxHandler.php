<?php

namespace DayTidy\Modules\Booking\Core\Reschedule;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Rescheduler;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Posts\Booking as BookingPost;

class SaveAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => Renderer::SAVE_ACTION,
            'request_key' => 'daytidy_reschedule',
            'nonce_action' => Renderer::NONCE_ACTION,
            'capability' => Capabilities::MANAGE_BOOKINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $booking_id = absint($data['booking_id'] ?? 0);
        $rescheduler = new Rescheduler();

        if (!$rescheduler->reschedule($booking_id, $data, [
            'source' => 'admin',
            'actor' => 'admin',
        ]))
        {
            return AjaxResult::failure(
                $rescheduler->lastError() ?: esc_html__('Booking could not be rescheduled.', 'daytidy'),
                [
                    'html' => (new Renderer())->content($booking_id, $data, true),
                ]
            );
        }

        return AjaxResult::success(esc_html__('Booking rescheduled successfully.', 'daytidy'), [
            'redirect' => get_edit_post_link($booking_id, 'raw') ?: '',
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $booking_id = absint($data['booking_id'] ?? 0);
        if ($booking_id <= 0 || get_post_type($booking_id) !== BookingPost::PT)
        {
            return AjaxValidationResult::invalid([
                esc_html__('Booking was not found.', 'daytidy'),
            ]);
        }

        return AjaxValidationResult::valid();
    }
}
