<?php

namespace DayTidy\Application;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

final class TimeRange
{
    private DateTimeImmutable $from;
    private DateTimeImmutable $until;
    private DateTimeZone $timezone;

    public function __construct(DateTimeImmutable $from, DateTimeImmutable $until, DateTimeZone $timezone)
    {
        $maximum = $from->setTimezone(new DateTimeZone('UTC'))->modify('+31 days');
        if ($until <= $from || $until > $maximum || $from->format('u') !== '000000' || $until->format('u') !== '000000'
            || !in_array($timezone->getName(), DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $this->from = $from->setTimezone(new DateTimeZone('UTC'));
        $this->until = $until->setTimezone(new DateTimeZone('UTC'));
        $this->timezone = $timezone;
    }

    public static function instant(string $value): DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[Tt](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.0+)?(?:[Zz]|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/D', $value))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        try
        {
            $date = new DateTimeImmutable(preg_replace('/\.0+(?=[Zz+-])/', '', $value) ?? $value);
        }
        catch (Exception $error)
        {
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }

        $errors = DateTimeImmutable::getLastErrors();
        if ($errors && ($errors['warning_count'] || $errors['error_count']))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $utc = $date->setTimezone(new DateTimeZone('UTC'));
        $year = (int) $utc->format('Y');
        if ($year < 1 || $year > 9999) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        return $utc;
    }

    public function from(): DateTimeImmutable
    {
        return $this->from;
    }

    public function until(): DateTimeImmutable
    {
        return $this->until;
    }

    public function timezone(): DateTimeZone
    {
        return $this->timezone;
    }

    /** @return array{from: string, until: string, timezone: string} */
    public function toArray(): array
    {
        return [
            'from' => $this->from->format('Y-m-d\TH:i:s\Z'),
            'until' => $this->until->format('Y-m-d\TH:i:s\Z'),
            'timezone' => $this->timezone->getName(),
        ];
    }
}
