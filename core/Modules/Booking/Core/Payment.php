<?php
namespace DayTidy\Modules\Booking\Core;

use DayTidy\Payment\Gateways\Free;
use DayTidy\Payment\Gateways\OnSite;
use DayTidy\Payment\Gateways\WireTransfer;
use Webilia\WP\Interfaces\Initiable;

class Payment implements Initiable
{
    public function init(): void
    {
        // Payment Form
        (new PaymentForm())->init();

        // Initialize Payment Gateways
        $this->gateways();
    }

    public function gateways(): void
    {
        // Free Payment
        (new Free())->init();

        // On-Site Payment
        (new OnSite())->init();

        // WireTransfer
        (new WireTransfer())->init();

        do_action('DayTidy/A__DayTidy/Modules/Booking/Core/Payment__gateways/after');
    }
}
