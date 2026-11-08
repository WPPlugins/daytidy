<?php

namespace DayTidy\Payment;

use DayTidy\Data\Gateways;
use \DayTidy\Interfaces\PaymentGateway\Gateway as GatewayInterface;

class Gateway
{
    /**
     * @param string $key
     * @return GatewayInterface|null
     */
    public static function get(string $key): ?GatewayInterface
    {
        // All Gateways
        $gateways = Gateways::all();

        // Gateway Object
        return $gateways[$key] ?? null;
    }
}
