<?php

namespace DayTidy\Payment\Gateways;

use DayTidy\Interfaces\PaymentGateway\Offline as OfflineInterface;
use DayTidy\Payment\OfflineGateway;

class WireTransfer extends OfflineGateway implements OfflineInterface
{
    public function __construct()
    {
        parent::__construct();

        $this->key = 'wire-transfer';
        $this->type = self::INDEPENDENT;
    }

    public function title(): string
    {
        return __('Wire Transfer', 'daytidy');
    }
}
