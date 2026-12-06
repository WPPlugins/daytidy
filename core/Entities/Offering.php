<?php
namespace DayTidy\Entities;

use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\BookingProgressStyles;
use DayTidy\Data\GeneralSettings;
use DayTidy\Data\NotBookableReasons;
use DayTidy\Data\OfferingTypes;
use DayTidy\Sessions\Session;
use DayTidy\Interfaces\Advent as AdventInterface;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Options\BookingForm;
use DayTidy\OfferingOptions\Adapter as OptionsAdapter;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\Helpers\Arr;

class Offering extends Advent implements AdventInterface
{
    /**
     * Constructor
     *
     * @param int $id
     * @param GeneralSettings $settings
     */
    public function __construct(int $id, GeneralSettings $settings)
    {
        parent::__construct($id, $settings);
    }

    /**
     * Return Information Link
     *
     * @return string
     */
    public function getInfoLink(): string
    {
        return $this->meta_get('daytidy_info_link', '');
    }

    public function getType(): string
    {
        return OfferingTypes::normalize(
            (string) $this->meta_get('daytidy_offering_type', OfferingTypes::DEFAULT)
        );
    }

    /**
     * @return array<string, string>
     */
    public function getTypeLabels(): array
    {
        return OfferingTypes::labels($this->getType());
    }

    public function getTypeLabel(string $key): string
    {
        return OfferingTypes::label($this->getType(), $key);
    }

    /**
     * Return Information Title
     *
     * @return string
     */
    public function getInfoTitle(): string
    {
        return $this->meta_get('daytidy_info_title', esc_html__('More Information', 'daytidy'));
    }

    /**
     * Return Information Title
     *
     * @return string
     */
    public function getInfoTarget(): string
    {
        return $this->meta_get('daytidy_info_target', '_self');
    }

    /**
     * Return Cost
     *
     * @return string
     */
    public function getCost(): string
    {
        return $this->meta_get('daytidy_cost', '');
    }

    /**
     * Return Currency
     *
     * @return string
     */
    public function getCurrency(): string
    {
        // Return Currency
        return apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getCurrency/currency',
            $this->settings->currency(),
            $this
        );
    }

    /**
     * Return Agenda
     *
     * @return mixed[]
     */
    public function getAgenda(): array
    {
        return apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getAgenda/agenda',
            $this->meta_get('daytidy_agenda', []),
            $this
        );
    }

    /**
     * Return Currency Position
     *
     * @return string
     */
    public function getCurrencyPosition(): string
    {
        // Return Currency
        return apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getCurrencyPosition/currency_position',
            $this->settings->currencyPosition(),
            $this
        );
    }

    /**
     * Return Presenters
     *
     * @return mixed[]
     */
    public function getPresenters(): array
    {
        // Return Presenters
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getPresenters/presenters',
            [],
            $this
        );
    }

    /**
     * Return Sponsors
     *
     * @return mixed[]
     */
    public function getSponsors(): array
    {
        // Return Sponsors
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getSponsors/sponsors',
            [],
            $this
        );
    }

    /**
     * Return Locations
     *
     * @return mixed[]
     */
    public function getLocations(): array
    {
        // Return Locations
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getLocations/locations',
            [],
            $this
        );
    }

    /**
     * Return Hosts
     *
     * @return mixed[]
     */
    public function getHosts(): array
    {
        // Return Hosts
        return (array) apply_filters(
            'DayTidy/F__DayTidy/Entities/Offering__getHosts/hosts',
            [],
            $this
        );
    }

    /**
     * Return Booking Method
     *
     * @return string
     */
    public function getBookingMethod(): string
    {
        // Offering Booking Config
        $options = $this->meta_get('daytidy_booking', []);

        $bookingMethod = $options['method'] ?? 'global';
        if ($bookingMethod === 'global')
        {
            // Booking Module Config
            $booking = Config::module('booking');

            $bookingMethod = $booking['method'] ?? 'date_time_option';
        }

        // Validation
        if (!in_array($bookingMethod, BookingMethods::types())) $bookingMethod = 'date_time_option';

        return (string) apply_filters('DayTidy/F__DayTidy/Entities/Offering__getBookingMethod/bookingMethod', $bookingMethod);
    }

    public function getBookingProgressStyle(): string
    {
        $options = $this->meta_get('daytidy_booking', []);
        $style = BookingProgressStyles::normalize($options['progress_style'] ?? null);
        if ($style !== null) return $style;

        $booking = Config::module('booking');

        return BookingProgressStyles::normalize($booking['progress_style'] ?? null) ?? BookingProgressStyles::HORIZONTAL_1;
    }

    /**
     * Return Booking Auto Confirm
     *
     * @param Gateway|null $gateway
     * @return string
     */
    public function getBookingAutoConfirm(?Gateway $gateway = null): string
    {
        return $this->bookingGatewayOption(
            'auto_confirm',
            'auto-confirm',
            'DayTidy/F__DayTidy/Entities/Offering__getBookingAutoConfirm/auto_confirm',
            $gateway
        );
    }

    private function bookingGatewayOption(string $offering_key, string $gateway_key, string $filter, ?Gateway $gateway = null): string
    {
        $options = $this->meta_get('daytidy_booking', []);
        $value = $options[$offering_key] ?? 'global';

        if ($value === 'global' && $gateway)
        {
            $gateway_options = $gateway->options();
            $value = $gateway_options[$gateway_key] ?? 'global';
        }

        if ($value === 'global')
        {
            $booking = Config::module('booking');
            $value = $booking[$offering_key] ?? 'off';
        }

        return (string) apply_filters($filter, $value, $gateway);
    }

    /**
     * @param int $limit
     * @return Session[]
     */
    public function getUpcomingSessions(int $limit = 20): array
    {
        try
        {
            // Sessions Handler
            $handler = $this->sessions();

            // Get Upcoming Sessions
            $sessions = $handler->upcoming(
                $handler->active()
                    ->getStart()
                    ->setTimezone(new DateTimeZone('UTC')),
                $limit
            );
        }
        catch (Exception $e)
        {
            $sessions = [];
        }

        return $sessions;
    }

    /**
     * @param int $limit
     * @return Session[]
     */
    public function getAvailableSessions(int $limit = 20): array
    {
        try
        {
            // Sessions Handler
            $handler = $this->sessions();

            // Get Upcoming Sessions
            $sessions = $handler->availableForBooking($limit);
        }
        catch (Exception $e)
        {
            $sessions = [];
        }

        return $sessions;
    }

    /**
     * @param int $limit
     * @return mixed[]
     */
    public function getAvailableDates(int $limit = 20): array
    {
        try
        {
            // Sessions Handler
            $handler = $this->sessions();

            // Get Upcoming Sessions
            $sessions = $handler->availableUniqueDates($limit);
        }
        catch (Exception $e)
        {
            $sessions = [];
        }

        return $sessions;
    }

    /**
     * @param int $limit
     * @return mixed[]
     */
    public function getUpcomingDates(int $limit = 20): array
    {
        try
        {
            // Sessions Handler
            $handler = $this->sessions();

            // Get Upcoming Dates
            $sessions = $handler->upcomingUniqueDates($limit);
        }
        catch (Exception $e)
        {
            $sessions = [];
        }

        return $sessions;
    }

    /**
     * @param DateTime $date
     * @param bool $available_only
     * @return mixed[]
     */
    public function getDateSessions(DateTime $date, bool $available_only = true): array
    {
        try
        {
            // Sessions Handler
            $handler = $this->sessions();

            // Get Date Sessions
            $sessions = $handler->day($date, $available_only);
        }
        catch (Exception $e)
        {
            $sessions = [];
        }

        return $sessions;
    }

    /**
     * @return Session[]
     */
    public function getRangeSessions(DateTime $start, DateTime $end, bool $available_only = true): array
    {
        try
        {
            return $this->sessions()->range($start, $end, $available_only);
        }
        catch (Exception $e)
        {
            return [];
        }
    }

    public function getOptions(): OptionsAdapter
    {
        return new OptionsAdapter($this);
    }

    /**
     * Get Booking Forms
     *
     * @return mixed[]
     */
    public function getBookingFields(bool $includeRetired = false): array
    {
        // Offering Booking Forms
        $options = $this->meta_get('daytidy_booking', []);

        // Offering Fields
        if (!BookingForm::usesGlobalFields($options)) $fields = $options['fields'];
        // Global Fields
        else
        {
            // Current Options
            $form = (new BookingForm())->get();
            $fields = isset($form['booking'], $form['booking']['fields']) ? $form['booking']['fields'] : [];
        }

        if (!$includeRetired)
        {
            foreach (['booking', 'participant'] as $group)
                if (isset($fields[$group]) && is_array($fields[$group]))
                    $fields[$group] = BookingForm::activeFields($fields[$group]);
        }

        // Return Fields
        return [$fields, $options];
    }

    /**
     * @return array<string, mixed>
     */
    public function isBookable(): array
    {
        $available = true;
        $reason = '';

        try
        {
            // No Upcoming Dates
            if (!count($this->sessions()->availableForBooking()))
            {
                $available = false;
                $reason = NotBookableReasons::NO_AVAILABLE_SESSIONS;
            }

            // No Options
            if (!count($this->getOptions()->available()))
            {
                $available = false;
                $reason = NotBookableReasons::NO_OPTIONS;
            }
        }
        catch (Exception $e)
        {
            $available = false;
            $reason = NotBookableReasons::UNKNOWN;
        }

        $bookable = [
            'available' => $available,
            'reason' => $reason
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Entities/Offering__isBookable/bookable', $bookable, $this);
    }
}
