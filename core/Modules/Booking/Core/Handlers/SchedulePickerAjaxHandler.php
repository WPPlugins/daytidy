<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Form\Fields;
use DayTidy\Booking\Request;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Input;
use DateTimeImmutable;

class SchedulePickerAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-schedule-picker-month',
            'request_key' => 'daytidy',
            'nonce_action' => 'daytidy-booking',
            'guest' => true,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $booking = (new Draft())->setRequest();
        $request = Request::get();
        $fields = new Fields($booking, Config::general(), $request);
        $input_name = sanitize_text_field((string) ($data['schedule_picker_input_name'] ?? 'daytidy[sessions][]'));
        $session_options = json_decode((string) ($data['schedule_picker_options'] ?? '{}'), true);
        $session_options = is_array($session_options) ? Input::sanitize($session_options) : [];

        if ($booking->usesAppointments() && preg_match('/^daytidy\[appointments\]\[(\d+_\d+)\]\[start\]$/', $input_name, $match))
        {
            return AjaxResult::success('', ['html' => $fields->appointmentCalendar($match[1], sanitize_text_field((string) ($data['schedule_month'] ?? '')))]);
        }

        $options = [
            'month' => sanitize_text_field((string) ($data['schedule_month'] ?? '')),
            'icon_context' => 'fe',
            'input_name' => $input_name,
            'multiple' => !empty($data['schedule_picker_multiple']),
            'session_options' => $session_options,
        ];

        if ($booking->getBookingMethod() === BookingMethods::DATE_TIME_OPTION)
        {
            $options = array_merge($options, [
                'input_name' => '',
                'multiple' => false,
                'date_name' => 'daytidy[date]',
                'time_name' => 'daytidy[time]',
                'selected_date' => $booking->getDate(),
                'selected_time' => $booking->getTime(),
            ]);
        }
        else if (count($session_options))
        {
            $option_id = (int) array_key_first($session_options);
            $options['selected'] = $booking->sessionsForOption($option_id);
        }

        return AjaxResult::success('', [
            'html' => $fields->schedulePicker($options),
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $month = sanitize_text_field((string) ($data['schedule_month'] ?? ''));
        if (!preg_match('/^\\d{4}-\\d{2}$/', $month))
        {
            return AjaxValidationResult::invalid([esc_html__('Calendar month is not valid.', 'daytidy')]);
        }

        $requested_month = DateTimeImmutable::createFromFormat('!Y-m', $month, wp_timezone());
        $current_month = new DateTimeImmutable('first day of this month 00:00:00', wp_timezone());
        if (!$requested_month || $requested_month < $current_month)
        {
            return AjaxValidationResult::invalid([esc_html__('Past calendar months are not available.', 'daytidy')]);
        }

        $booking_data = $this->bookingData($data);
        if (empty($booking_data['offering']) || empty($booking_data['method']) || empty($booking_data['id']))
        {
            return AjaxValidationResult::invalid([esc_html__('Booking details are not valid.', 'daytidy')]);
        }

        return AjaxValidationResult::valid();
    }

    /**
     * Booking forms keep their context in daytidy[json]. Merge it into the
     * direct request values before validating month-navigation requests.
     *
     * @param mixed[] $data
     * @return mixed[]
     */
    private function bookingData(array $data): array
    {
        $json = isset($data['json']) && is_string($data['json']) ? json_decode($data['json'], true) : [];

        return is_array($json) ? $data + Input::sanitize($json) : $data;
    }
}
