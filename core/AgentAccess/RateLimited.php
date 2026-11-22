<?php

namespace DayTidy\AgentAccess;

use RuntimeException;

final class RateLimited extends RuntimeException
{
    private int $delay;

    public function __construct(int $delay)
    {
        parent::__construct('rate_limited');
        $this->delay = $delay;
    }

    public function delay(): int
    {
        return $this->delay;
    }
}
