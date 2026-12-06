<?php
namespace DayTidy\Modules\Booking\Offering\Handlers;

use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\AjaxHandler as Base;
use DayTidy\Application\ServiceError;
use DayTidy\Capabilities;
use DayTidy\Forms\CustomFields;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Options\BookingForm;
use DayTidy\Options\General as GeneralOption;
use DayTidy\Utils;

class BookingFormAjaxHandler extends Base implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-save-booking-form',
            'request_key' => 'daytidy',
            'capability' => Capabilities::MANAGE_SETTINGS,
        ]);
    }

    /**
     * Perform the Ajax Handler
     * Security Checks are passed on this stage
     *
     * @see AjaxHandler::run()
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        // Trim
        $data = Utils::arrayTrim($data);

        // Normalize custom form fields
        $data = $this->normalizeFields($data);

        // Save
        try
        {
            (new BookingForm())->merge($data);
            (new GeneralOption())->merge($data);
        }
        catch (ServiceError $error)
        {
            return AjaxResult::failure(esc_html__('The booking fields could not be saved. Please try again.', 'daytidy'));
        }

        // Response
        return AjaxResult::success(esc_html__('Booking fields saved successfully.', 'daytidy'));
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $errors = [];

        $booking_fields = $data['booking']['fields']['booking'] ?? [];
        $participant_fields = $data['booking']['fields']['participant'] ?? [];

        if (is_array($booking_fields))
        {
            $errors = array_merge($errors, CustomFields::configurationErrors($booking_fields, false, esc_html__('Booking Fields', 'daytidy')));
        }

        if (is_array($participant_fields))
        {
            $errors = array_merge($errors, CustomFields::configurationErrors($participant_fields, false, esc_html__('Participant Fields', 'daytidy')));
        }

        if (count($errors)) return AjaxValidationResult::invalid($errors);

        return AjaxValidationResult::valid();
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    private function normalizeFields(array $data): array
    {
        if (isset($data['booking']['fields']['booking']) && is_array($data['booking']['fields']['booking']))
        {
            $data['booking']['fields']['booking'] = CustomFields::normalize($data['booking']['fields']['booking']);
        }

        if (isset($data['booking']['fields']['participant']) && is_array($data['booking']['fields']['participant']))
        {
            $data['booking']['fields']['participant'] = CustomFields::normalize($data['booking']['fields']['participant']);
        }

        return $data;
    }
}
