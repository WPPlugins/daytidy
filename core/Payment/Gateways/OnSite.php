<?php

namespace DayTidy\Payment\Gateways;

use DayTidy\Interfaces\PaymentGateway\Offline as OfflineInterface;
use DayTidy\Payment\OfflineGateway;

class OnSite extends OfflineGateway implements OfflineInterface
{
    public function __construct()
    {
        parent::__construct();

        $this->key = 'on-site';
        $this->type = self::INDEPENDENT;
    }

    public function title(): string
    {
        return __('On-Site Payment', 'daytidy');
    }
}
