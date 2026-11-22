<?php

namespace DayTidy\Payment;

use DayTidy\Booking\Booking;
use DayTidy\Booking\Draft;
use DayTidy\Config;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;

abstract class OfflineGateway extends PaymentGateway
{
    public function perform(array $params): Result
    {
        /** @var Draft $draft */
        $draft = $params['booking'] ?? null;

        // Invalid Request
        if (!$draft) return Result::failure();

        [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
        if (!$coupon_valid) return Result::failure($coupon_message);

        // General Settings
        $settings = Config::general();

        // Booking
        $booking = new Booking($settings);

        // Actual Booking
        $id = $booking->addForGateway($draft, $this);
        if (!$id) return Result::failure($booking->lastError() ?: esc_html__('Booking could not be completed.', 'daytidy'));

        // Mark as Unpaid
        $booking->unpaid($id, [
            'source' => 'gateway',
            'gateway' => $this->key(),
        ]);

        // Response
        return Result::success('', [
            'id' => $id,
            'url' => $this->redirect([
                'daytidy_ref_id' => $draft->getId()
            ]),
            'html' => $this->appreciation()
        ]);
    }
}
