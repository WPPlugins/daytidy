<?php
namespace DayTidy\Booking\Form;

use DayTidy\Booking\Appointments;
use DayTidy\Assets;

use DayTidy\Booking\Request;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\Gateways;
use DayTidy\Data\GeneralSettings;
use DayTidy\Entities\Offering;
use DayTidy\Payment\Gateways\Free as FreeGateway;
use DayTidy\Payment\PaymentGateway;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Plugin\Profile;
use DayTidy\Sessions\SessionLabel;
use DayTidy\Render\Price;
use DayTidy\Config;
use DayTidy\Modules;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use stdClass;
use Webilia\WP\Traits\View;
use DayTidy\Booking\Draft as DraftBooking;

/**
 * Booking Module Steps Handler
 */
class Steps
{
    use View;

    public Offering $offering;

    public DraftBooking $booking;

    public Fields $fields;

    public GeneralSettings $settings;

    public ?stdClass $request;

    /**
     * @param DraftBooking $booking
     * @param GeneralSettings $settings
     */
    public function __construct(DraftBooking $booking, GeneralSettings $settings)
    {
        $this->booking = $booking;
        $this->settings = $settings;
        $this->offering = $this->booking->getOffering();
        $this->request = Request::get();

        // Fields
        $this->fields = new Fields($this->booking, $this->settings, $this->request);

        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function start(array $options = []): string
    {
        $step = $this->booking->getStepToPerform($this->request);
        return $this->step($step, $options);
    }

    /**
     * @param string $step
     * @param mixed[] $options
     * @return string
     */
    public function step(string $step, array $options = []): string
    {
        Assets::enqueueFrontend(['booking']);
        return $this->{$step}($options);
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function session(array $options = []): string
    {
        $method = $this->booking->getBookingMethod();
        $multiple = BookingMethods::allowsMultipleSessions($method);
        $option_session = $method === BookingMethods::OPTION_SESSION;

        // Validate
        $errors = [];
        if ($this->request && $this->request->step === 'session')
        {
            if ($option_session)
            {
                $time_label = strtolower(wp_strip_all_tags($this->offering->getTypeLabel('time')));
                if ($this->booking->usesAppointments() && (($this->request->appointment_action ?? '') !== 'refresh' || !count(array_filter($this->booking->getAppointments(), static fn(array $item): bool => $item['start'] === ''))))
                    $errors = $this->booking->getResourceConflictErrors();
                foreach ($this->booking->getOptions() as $option_id => $quantity)
                {
                    if ($this->booking->usesAppointments() || absint($quantity) <= 0 || count($this->booking->sessionsForOption((int) $option_id))) continue;

                    $option = $this->offering->getOptions()->get((int) $option_id);
                    $option_title = $option ? $option->title() : $this->offering->getTypeLabel('option');
                    $errors[] = sprintf(
                        // translators: Placeholder values.
                        esc_html__('Please select at least one %1$s for %2$s.', 'daytidy'),
                        esc_html($time_label),
                        '<strong class="daytidy-booking-option-title">' . esc_html($option_title) . '</strong>'
                    );
                }
            }
            else if (!count($this->booking->getAllSessions()))
            {
                $errors[] = esc_html__('Please select at least one session for booking.', 'daytidy');
            }
        }

        $options_selected = $this->booking->getTotalOptions() > 0;

        if ($option_session && $options_selected && !$this->fields->selectedOptionsHaveAvailableSessions())
        {
            $option_label = strtolower(wp_strip_all_tags($this->offering->getTypeLabel('option')));
            $time_label = strtolower(wp_strip_all_tags($this->offering->getTypeLabel('time')));

            $errors[] = sprintf(
                // translators: Placeholder values.
                esc_html__('No %1$s is available for one or more selected %2$s. Please go back and choose another %2$s.', 'daytidy'),
                esc_html($time_label),
                esc_html($option_label)
            );
        }

        return self::view()->render('booking.module.steps.session', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'request' => $this->request,
            'multiple' => $multiple,
            'option_session' => $option_session,
            'errors' => $errors,
            'options' => $options,
        ]);
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function date(array $options = []): string
    {
        $errors = [];
        if ($this->request && $this->request->step === 'date')
        {
            if (!$this->booking->getDate())
            {
                $errors[] = esc_html__('Please select a booking date.', 'daytidy');
            }
            else if (!$this->booking->getTime())
            {
                $errors[] = esc_html__('Please select a session time for the selected date.', 'daytidy');
            }
        }

        return self::view()->render('booking.module.steps.date', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'request' => $this->request,
            'errors' => $errors,
            'options' => $options,
        ]);
    }

    /**
     * @param mixed[] $options
     * @return string
     * @throws Exception
     */
    public function time(array $options = []): string
    {
        return self::view()->render('booking.module.steps.time', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'request' => $this->request,
            'options' => $options,
            'date' => new DateTime($this->booking->getDate(), new DateTimeZone('UTC')),
        ]);
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function option(array $options = []): string
    {
        if (!$this->booking->usesAppointments() && $this->booking->getBookingMethod() === BookingMethods::OPTION_SESSION)
        {
            $this->booking
                ->setSessions([])
                ->setOptionSessions([])
                ->setResources([]);
        }

        // Validate
        $errors = $this->request && $this->request->step === 'option' ? $this->booking->getOptionErrors() : [];

        return self::view()->render('booking.module.steps.option', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'request' => $this->request,
            'errors' => $errors,
            'options' => $options,
            'available' => $this->fields->hasAvailableOptions(),
            'selection_summary' => $this->selectionSummary(false),
        ]);
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function form(array $options = []): string
    {
        // Validate
        $errors = $this->request && $this->request->step === 'form' ? $this->booking->getFormErrors() : [];
        $pricing = $this->booking->getPricing();

        return self::view()->render('booking.module.steps.form', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'request' => $this->request,
            'errors' => $errors,
            'options' => $options,
            'pricing' => $pricing,
            'price' => (new Price())->byOffering($this->offering),
        ] + $this->selectionDetails());
    }

    /**
     * @param mixed[] $options
     * @return string
     */
    public function payment(array $options = []): string
    {
        Assets::enqueueFrontend(['booking', 'payment']);
        // Pricing
        $pricing = $this->booking->getPricing();

        // Price Renderer
        $price = (new Price())->byOffering($this->offering);

        // Coupon Module Status
        $coupon_enabled = Modules::enabled('booking/coupons');
        $applied_coupon = '';
        if ($coupon_enabled && $this->booking->getCoupon() !== '')
        {
            [$coupon_valid] = (new CouponManager())->validateDraft($this->booking);
            if ($coupon_valid) $applied_coupon = $this->booking->getCoupon();
        }

        // Payment Gateways
        $deposit = \DayTidy\Booking\DepositPolicy::quote($this->offering, $pricing);
        $gateways = Gateways::paid();
        if ($deposit)
        {
            $gateways = array_filter($gateways, static function (Gateway $gateway) use ($deposit): bool
            {
                return $gateway instanceof \DayTidy\Interfaces\PaymentGateway\Offline
                    || (empty($deposit['invalid']) && $gateway instanceof \DayTidy\Interfaces\PaymentGateway\Installments);
            });
        }
        else if (apply_filters('DayTidy/F__DayTidy/Booking/Form/Steps__cartGatewayActive/active', false))
        {
            $gateways = array_filter($gateways, function ($gateway)
            {
                return $gateway->type() === PaymentGateway::CART_INTEGRATED;
            });
        }

        return self::view()->render('booking.module.steps.payment', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'fields' => $this->fields,
            'pricing' => $pricing,
            'price' => $price,
            'request' => $this->request,
            'free' => (new FreeGateway())->setBooking($this->booking),
            'options' => $options,
            'coupon_enabled' => $coupon_enabled,
            'applied_coupon' => $applied_coupon,
            'gateways' => $gateways,
            'deposit' => $deposit,
            'steps' => $this,
        ] + $this->selectionDetails());
    }

    /** @return array{appointment_summary: array<string, array{title: string, schedule: string, resource: string}>, selection_summary: string} */
    private function selectionDetails(): array
    {
        $appointments = $this->booking->usesAppointments() ? (new Appointments($this->booking))->summary() : [];

        return [
            'appointment_summary' => $appointments,
            'selection_summary' => $appointments ? '' : $this->selectionSummary(),
        ];
    }

    private function selectionSummary(bool $include_options = true): string
    {
        if ($include_options && $this->booking->usesAppointments()) return implode(' | ', (new Appointments($this->booking))->labels());
        if ($include_options && $this->booking->getBookingMethod() === BookingMethods::OPTION_SESSION)
        {
            return $this->optionSessionSummary();
        }

        $parts = [];

        if ($include_options)
        {
            foreach ($this->booking->getOptions() as $option_id => $quantity)
            {
                if (!$quantity) continue;

                $option = $this->offering->getOptions()->get($option_id);
                if ($option) $parts[] = ($quantity > 1 ? $quantity . ' ' : '') . $option->title();
            }
        }

        $sessions = $this->booking->getAllSessions();
        if (count($sessions) > 1)
        {
            $parts[] = sprintf(
                /* translators: %d: number of selected sessions. */
                _n('%d selected session', '%d selected sessions', count($sessions), 'daytidy'),
                count($sessions)
            );
        }
        else if (count($sessions) === 1)
        {
            try
            {
                $timezone = $this->offering->getTimeZone();
                $session = new DateTimeImmutable($sessions[0], new DateTimeZone('UTC'));
                $parts[] = wp_date('F j · g:i a', $session->getTimestamp(), $timezone);
            }
            catch (Exception $e)
            {
                // A stale or malformed selection should not break the booking form.
            }
        }

        return implode(' · ', $parts);
    }

    private function optionSessionSummary(): string
    {
        $parts = [];

        foreach ($this->booking->getOptions() as $option_id => $quantity)
        {
            if (!$quantity) continue;

            $option = $this->offering->getOptions()->get((int) $option_id);
            if (!$option) continue;

            $title = ($quantity > 1 ? $quantity . ' ' : '') . $option->title();
            $sessions = [];
            foreach ($this->booking->sessionsForOption((int) $option_id) as $value)
            {
                try
                {
                    $sessions[] = SessionLabel::render($value, $this->offering, $option->durationMinutes());
                }
                catch (Exception $e)
                {
                    // A stale or malformed selection should not break the booking form.
                }
            }

            $parts[] = $title . (count($sessions) ? ': ' . implode(', ', $sessions) : '');
        }

        return implode(' · ', $parts);
    }

    public function checkout(Gateway $gateway): string
    {
        $gateway->setBooking($this->booking);
        // Preserve the gateway assets contract at its actual render boundary,
        // including third-party gateways that override checkout().
        Assets::captureFrontendEnqueues([$gateway, 'assets']);
        return $gateway->checkout();
    }

    /**
     * @param string $message
     * @param mixed[] $options
     * @return string
     */
    public function thankyou(string $message, array $options = []): string
    {
        return self::view()->render('booking.module.steps.thankyou', [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'request' => $this->request,
            'message' => $message,
            'options' => $options,
        ] + $this->selectionDetails());
    }
}
