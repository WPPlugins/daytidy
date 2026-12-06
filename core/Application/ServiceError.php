<?php

namespace DayTidy\Application;

use RuntimeException;

final class ServiceError extends RuntimeException
{
    public const INVALID_ARGUMENT = 'invalid_argument';
    public const RESOURCE_NOT_ELIGIBLE = 'resource_not_eligible';
    public const NOT_FOUND = 'not_found';
    public const FORBIDDEN = 'forbidden';
    public const INVENTORY_UNAVAILABLE = 'inventory_unavailable';
    public const QUOTE_STALE = 'quote_stale';
    public const QUOTE_EXPIRED = 'quote_expired';
    public const INVALID_STATE = 'invalid_state';
    public const FEATURE_UNAVAILABLE = 'feature_unavailable';
    public const TEMPORARILY_UNAVAILABLE = 'temporarily_unavailable';

    private string $reason;

    public function __construct(string $reason, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $reason);
        $this->reason = $reason;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function field(): ?string
    {
        $message = $this->getMessage();
        return in_array($this->reason, ['invalid_argument', 'configuration_conflict', 'schedule_limit_exceeded'], true)
            && $message !== $this->reason && preg_match('/^[a-z_][a-z0-9_.-]{0,100}$/D', $message)
            ? $message : null;
    }
}
