<?php
namespace DayTidy\Booking;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Draft as DraftBooking;
use DayTidy\Booking\Form\Generator as BookingGenerator;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Interfaces\PaymentGateway\Offline;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Data\Gateways;
use Exception;

class Ajax extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-booking',
            'guest' => true,
            'request_key' => 'daytidy',
        ]);
    }

    /**
     * Perform the Ajax Handler
     * Security Checks are passed on this stage
     *
     * @param mixed[] $data
     * @throws Exception
     * @see AjaxHandler::run()
     */
    public function perform(array $data): AjaxResult
    {
        // Booking Request
        $request = Request::get();

        // Booking
        $booking = (new DraftBooking())->setRequest();
        $requested_step = $request->step ?? '';
        $gateway = $request->gateway ?? '';
        $gateways = $requested_step === 'payment' ? Gateways::enabled() : [];

        if ($booking->usesAppointments()
            && ($requested_step !== 'payment' || !empty($request->prev) || ($gateways[$gateway] ?? null) instanceof Offline))
            (new CheckoutReservation())->releaseDraft($booking);

        if ($booking->usesAppointments() && $requested_step === 'session')
        {
            (new Appointments($booking))->calculate();
            if (($request->appointment_action ?? '') === 'refresh')
                return AjaxResult::success('', ['output' => (new BookingGenerator($booking))->getSteps()->session()]);
        }

        // Next Step
        $step = $booking->getStepToPerform($request);

        // Booking Module Generator
        $generator = new BookingGenerator($booking);

        // Payment
        if ($step === 'payment')
        {
            if ($requested_step !== 'payment')
            {
                [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($booking);
                if (!$coupon_valid) return AjaxResult::failure($coupon_message);
                return AjaxResult::success('', ['output' => $generator->getSteps()->step($step)]);
            }

            $terms = DepositPolicy::quote($booking->getOffering(), $booking->getPricing());
            if (($terms || !empty($request->deposit_quote)) && !(($gateways[$gateway] ?? null) instanceof Offline))
            {
                $payment = DepositPayments::gateway($gateway);
                if (!$payment || !$payment->enabled())
                    return AjaxResult::failure(__('Choose an available online payment method for this booking.', 'daytidy'));
                try
                {
                    $url = (new DepositPayments())->start($booking, $payment, $request->deposit_quote ?? '', $request->deposit_checkout_key ?? '');
                    return AjaxResult::success('', ['url' => $url]);
                }
                catch (\DayTidy\Application\ServiceError $error)
                {
                    return AjaxResult::failure($error->getMessage() !== $error->reason() ? $error->getMessage()
                        : __('Payment could not be prepared. Please try again.', 'daytidy'));
                }
            }

            [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($booking);
            if (!$coupon_valid) return AjaxResult::failure($coupon_message);

            $payment_result = apply_filters(
                'DayTidy/F__DayTidy/Booking/Ajax__payment/result',
                null,
                $booking,
                $gateway,
                $generator,
                $request
            );

            if ($payment_result instanceof AjaxResult)
            {
                return $payment_result;
            }

            if (isset($gateways[$gateway]))
            {
                $result = $gateways[$gateway]->perform([
                    'booking' => $booking,
                ]);

                if (!$result->successful()) return AjaxResult::failure($result->message() ?: esc_html__('Payment could not be completed.', 'daytidy'));

                return AjaxResult::success('', ['output' => $generator->thankyou((string) $result->value('html', '')), 'url' => $result->value('url', ''), 'payment' => 1]);
            }

            return AjaxResult::failure(esc_html__('Selected payment gateway is not available.', 'daytidy'));
        }

        // Response
        return AjaxResult::success('', ['output' => $generator->getSteps()->step($step)]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $status = true;
        $errors = [];

        // Request Parameters
        $request = Request::get();

        $offering = $request->offering ?? 0;
        $method = $request->method ?? '';
        $id = $request->id ?? '';

        // Bad Offering
        if (!$offering || !is_numeric($offering))
        {
            $status = false;
            $errors[] = esc_html__("Offering is required.", 'daytidy');
        }

        // Bad Method
        if (!$method)
        {
            $status = false;
            $errors[] = esc_html__("Booking method is required.", 'daytidy');
        }

        // Bad ID
        if (!$id)
        {
            $status = false;
            $errors[] = esc_html__("Booking ID is required.", 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Booking/Ajax__validate/results', $results->toArray(), $request));
    }
}
