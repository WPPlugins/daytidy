<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\Core\ManualBooking\Creator;
use DayTidy\Modules\Booking\Core\ManualBooking\Renderer;
use DayTidy\Modules\Booking\Core\ManualBooking\UploadedFiles;

class ManualBookingCreateAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-manual-booking-create',
            'request_key' => 'daytidy_manual',
            'nonce_action' => 'daytidy-manual-booking',
            'capability' => Capabilities::MANAGE_BOOKINGS,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $data = (new UploadedFiles())->merge($data, 'daytidy_manual');
        $result = (new Creator())->create($data);

        if (!$result['success'])
        {
            return AjaxResult::failure($result['message'], [
                'html' => (new Renderer())->content($data + ['_show_errors' => 1]),
            ]);
        }

        return AjaxResult::success($result['message'], [
            'id' => $result['id'],
            'redirect' => $result['redirect'],
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        return AjaxValidationResult::valid();
    }
}
