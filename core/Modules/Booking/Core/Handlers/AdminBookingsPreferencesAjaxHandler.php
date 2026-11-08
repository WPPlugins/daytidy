<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules\Booking\Core\Admin\BookingsOperationsPage;

class AdminBookingsPreferencesAjaxHandler extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => BookingsOperationsPage::PREFERENCES_ACTION,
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
        $preferences = BookingsOperationsPage::updatePreferences(
            sanitize_key((string) ($data['view'] ?? 'table')),
            sanitize_key((string) ($data['mode'] ?? 'month'))
        );

        return AjaxResult::success('', [
            'preferences' => $preferences,
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $view = sanitize_key((string) ($data['view'] ?? ''));
        $mode = sanitize_key((string) ($data['mode'] ?? ''));

        if ($view !== BookingsOperationsPage::sanitizeView($view))
        {
            return AjaxValidationResult::invalid([
                esc_html__('Bookings view preference is invalid.', 'daytidy'),
            ]);
        }

        if ($mode !== BookingsOperationsPage::sanitizeMode($mode))
        {
            return AjaxValidationResult::invalid([
                esc_html__('Bookings calendar mode preference is invalid.', 'daytidy'),
            ]);
        }

        return AjaxValidationResult::valid();
    }
}
