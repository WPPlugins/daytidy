<?php
namespace DayTidy\Modules\Booking\Core;

use DayTidy\Booking\CheckoutReservation;
use DayTidy\AjaxValidationResult;
use DayTidy\Calendar\Module as CalendarModule;
use DayTidy\Config;
use DayTidy\Interfaces\FormGenerator;
use DayTidy\Menu\Menus\Bookings;
use DayTidy\Menu\Menus\Reports;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Booking\Core\Handlers\Settings;
use DayTidy\Modules\Booking\Core\Handlers\SchedulePickerAjaxHandler;
use DayTidy\Modules\Booking\Core\Handlers\ManualBookingCreateAjaxHandler;
use DayTidy\Modules\Booking\Core\Handlers\ManualBookingPreviewAjaxHandler;
use DayTidy\Modules\Booking\Core\Reschedule\PreviewAjaxHandler as ReschedulePreviewAjaxHandler;
use DayTidy\Modules\Booking\Core\Reschedule\SaveAjaxHandler as RescheduleSaveAjaxHandler;
use DayTidy\Modules\Booking\CustomerPortal\Module as CustomerPortal;
use DayTidy\Modules\Booking\Offering\Module as OfferingBooking;
use DayTidy\Posts\Booking;
use Webilia\WP\Helpers\Arr;

class Module extends Base implements ModuleInterface
{
    public string $key = 'booking/core';
    public bool $default = true;
    public bool $featured = true;

    public function name(): string
    {
        return esc_html__('Booking', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Sell offerings and monetize your website.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'booking',
            'name' => esc_html__('Booking', 'daytidy'),
        ];
    }

    public function on(): void
    {
        // Booking Post Type
        (new Booking())->init();

        // Offering Booking
        (new OfferingBooking())->on();

        // Validation
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleOptions__validate/results', [$this, 'validateForm'], 10, 2);

        // Backend Menu
        add_filter('DayTidy/F__DayTidy/Menus__all/menus', function ($menus)
        {
            $menus[] = new Bookings();
            $menus[] = new Reports();
            return $menus;
        });

        // Payment
        (new Payment())->init();

        // Manual Booking
        new ManualBookingPreviewAjaxHandler();
        new ManualBookingCreateAjaxHandler();
        new SchedulePickerAjaxHandler();
        new ReschedulePreviewAjaxHandler();
        new RescheduleSaveAjaxHandler();

        (new CheckoutReservation())->init();
        (new InstallmentActions())->init();

        // Booking Records
        (new Records())->init();

        // Booking Fees
        (new Fees())->init();

        // Customer Portal
        (new CustomerPortal())->init();

        // Calendar Feeds
        (new CalendarModule())->init();
    }

    /**
     * Validates configuration submitted by option form
     *
     * @param mixed[] $data
     */
    public function validateForm(AjaxValidationResult $results, array $data): AjaxValidationResult
    {
        // Not this Module
        if (Arr::isset($data, 'module') && $data['module'] !== $this->key) return $results;

        // Validate New Config
        return (new Settings($data))->validate($results);
    }

    public function bookingOptionsForm(FormGenerator $generator): string
    {
        // Config
        $values = Config::module('booking');

        // Initialize Form
        $form = new Settings($values);

        // Set Generator
        $form->generator($generator);

        // Display Form
        return $form->fields($form->inputs())->display();
    }
}
