<?php
namespace DayTidy\Modules\Booking\Coupons\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Request;
use DayTidy\Booking\Form\Generator as BookingGenerator;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Modules;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Render\Price;

class ApplyCoupon extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-apply-coupon',
            'guest' => true,
            'request_key' => 'daytidy',
        ]);
    }

    public function perform(array $data): AjaxResult
    {
        if (!Modules::enabled('booking/coupons'))
        {
            return AjaxResult::failure(esc_html__('Coupons module is disabled.', 'daytidy'));
        }

        $coupons = new CouponManager();
        $previous = isset($data['json']) && is_string($data['json']) ? json_decode($data['json'], true) : null;
        $previous_code = is_array($previous) && isset($previous['coupon']) && is_string($previous['coupon']) ? $coupons->normalize($previous['coupon']) : '';
        $booking = (new Draft())->setRequest();
        $code = $coupons->normalize($booking->getCoupon());
        $booking->setCoupon($code);
        $valid = false;
        $message = esc_html__('Invalid coupon code.', 'daytidy');

        if ($code === '')
        {
            if ($previous_code === '') return AjaxResult::failure(esc_html__('Enter a coupon code.', 'daytidy'));

            $valid = true;
            $message = esc_html__('Coupon removed.', 'daytidy');
        }
        else
        {
            [$valid, $message] = $coupons->validate($code);
            if ($valid) $message = esc_html__('Coupon applied.', 'daytidy');

            if (!$valid)
            {
                $booking->setCoupon('');
            }
        }

        $pricing = $booking->getPricing();
        $generator = new BookingGenerator($booking);
        $pricing_html = $generator->view()->render('booking.module.partials.pricing', [
            'pricing' => $pricing,
            'price' => (new Price())->byOffering($booking->getOffering()),
        ]);
        $payment_html = $generator->getSteps()->step('payment');

        $booking->save();

        $outputs = ['pricing' => $pricing_html, 'output' => $payment_html, 'json' => (string) $booking];

        return $valid
            ? AjaxResult::success($message, $outputs)
            : AjaxResult::failure($message, $outputs);
    }

    public function validate(array $data): AjaxValidationResult
    {
        $request = Request::get();
        if (!$request)
        {
            return AjaxValidationResult::invalid([esc_html__('Booking request is invalid.', 'daytidy')]);
        }

        $errors = [];
        if (!isset($request->offering) || !$request->offering || !is_numeric($request->offering))
        {
            $errors[] = esc_html__('Offering is required.', 'daytidy');
        }

        if (!isset($request->method) || !$request->method)
        {
            $errors[] = esc_html__('Booking method is required.', 'daytidy');
        }

        if (!isset($request->id) || !$request->id)
        {
            $errors[] = esc_html__('Booking ID is required.', 'daytidy');
        }

        return AjaxValidationResult::fromState(!count($errors), $errors);
    }
}
