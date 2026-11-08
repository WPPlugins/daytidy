<?php

namespace DayTidy\Interfaces\PaymentGateway;

use DayTidy\Payment\Result;

interface Online extends Gateway
{
    /**
     * Validate Payment
     *
     * @param mixed[] $params
     * @return bool
     */
    public function validate(array $params): bool;

    /**
     * Refund a Payment
     *
     * @param mixed[] $params
     */
    public function refund(array $params): Result;
}
