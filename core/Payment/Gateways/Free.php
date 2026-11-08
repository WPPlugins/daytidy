<?php

namespace DayTidy\Payment\Gateways;

use DayTidy\Booking\Booking;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Transaction;
use DayTidy\Config;
use DayTidy\Interfaces\PaymentGateway\Free as FreeGateway;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Payment\PaymentGateway;
use DayTidy\Payment\Result;

class Free extends PaymentGateway implements FreeGateway
{
    public function __construct()
    {
        parent::__construct();

        $this->key = 'free';
        $this->type = self::INDEPENDENT;
    }

    public function title(): string
    {
        return __('Free', 'daytidy');
    }

    public function perform(array $params): Result
    {
        /** @var Draft $draft */
        $draft = $params['booking'] ?? null;

        // Invalid Request
        if (!$draft) return Result::failure();

        [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
        if (!$coupon_valid) return Result::failure($coupon_message);

        // Pricing
        $pricing = $draft->getPricing();

        // Transaction
        $transaction = (new Transaction())
            ->setGateway($this)
            ->setRefId($draft->getId())
            ->setTotal($pricing['total'])
            ->setPayable($pricing['payable'])
            ->setCurrency($draft->getOffering()->getCurrency())
            ->setPricing($pricing)
            ->setCoupon([
                'codes' => $draft->getCoupon() ? [$draft->getCoupon()] : [],
            ]);

        // General Settings
        $settings = Config::general();

        // Booking
        $booking = new Booking($settings);

        // Actual Booking
        $id = $booking->add($draft, $transaction);
        if (!$id) return Result::failure($booking->lastError() ?: esc_html__('Booking could not be completed.', 'daytidy'));

        // Mark as Paid
        $booking->paid($id, [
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
