<?php

namespace DayTidy\AgentAccess;

use DateTimeZone;
use DayTidy\Application\AvailabilitySearch;
use DayTidy\Application\BookingSelection;
use DayTidy\Application\Selection;
use DayTidy\Application\ServiceError;
use DayTidy\Application\TimeRange;
use stdClass;
use WP_REST_Request;

final class PublicRequest
{
    public const MAX_JSON_BYTES = 262144;
    public const SEARCH_OPTIONAL = ['resource_id', 'quantity', 'lookahead_days', 'weekdays', 'limit', 'cursor', 'locale'];
    public const SEARCH_QUERY = ['option_id', 'from', 'time_window.start', 'time_window.end', 'time_window.match',
        'resource_id', 'quantity', 'lookahead_days', 'weekdays', 'limit', 'cursor', 'locale'];

    /**
     * @param list<string> $allowed
     * @return array<string, string>
     */
    public static function query(WP_REST_Request $request, array $allowed): array
    {
        $input = $request->get_query_params();
        // WordPress collapses duplicate query keys before exposing them on the request.
        if (defined('REST_REQUEST') && REST_REQUEST)
        {
            $raw = (string) ($_SERVER['QUERY_STRING'] ?? '');
            if (strlen($raw) > 8192) self::invalid();
            $input = [];
            foreach ($raw === '' ? [] : explode('&', $raw) as $pair)
            {
                if (preg_match('/%(?![0-9a-f]{2})/i', $pair)) self::invalid();
                [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
                $key = urldecode($key);
                if (isset($input[$key])) self::invalid();
                $input[$key] = urldecode($value);
            }
        }

        unset($input['rest_route']);
        if (array_diff(array_keys($input), $allowed)) self::invalid();
        foreach ($input as $value)
            if (!is_string($value) || preg_match('//u', $value) !== 1 || strpos($value, "\0") !== false) self::invalid();

        return $input;
    }

    public static function id(string $value): int
    {
        if (!preg_match('/^[1-9][0-9]*$/D', $value)) self::invalid();
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false) self::invalid();
        return $id;
    }

    public static function limit(?string $value): int
    {
        $limit = $value === null ? 20 : self::id($value);
        if ($limit > 100) self::invalid();
        return $limit;
    }

    /** @param array<string, string> $input */
    public static function range(array $input): TimeRange
    {
        $timezone = $input['timezone'] ?? '';
        if (strlen($timezone) > 100 || !in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) self::invalid();
        return new TimeRange(
            TimeRange::instant($input['from'] ?? ''),
            TimeRange::instant($input['until'] ?? ''),
            new DateTimeZone($timezone)
        );
    }

    /** @param array<string, string> $input */
    public static function availabilitySearch(array $input, DateTimeZone $timezone): AvailabilitySearch
    {
        $weekdays = [];
        if (isset($input['weekdays']))
        {
            if (!preg_match('/^[1-7](?:,[1-7]){0,6}$/D', $input['weekdays'])) self::invalid();
            $weekdays = array_map('intval', explode(',', $input['weekdays']));
        }

        $from = $input['from'] ?? '';
        if (strlen($from) > 40) self::invalid();
        return new AvailabilitySearch($timezone, $from, self::id($input['lookahead_days'] ?? '30'),
            $input['time_window.start'] ?? '', $input['time_window.end'] ?? '', $input['time_window.match'] ?? 'fully_within', $weekdays);
    }

    /** @return array<string, string> */
    public static function searchFromObject(stdClass $input): array
    {
        self::shape($input, ['offering_id', 'option_id', 'from', 'time_window'], self::SEARCH_OPTIONAL);
        if (!$input->time_window instanceof stdClass) self::invalid();
        self::shape($input->time_window, ['start', 'end'], ['match']);
        $flat = [];
        foreach (get_object_vars($input->time_window) as $key => $value)
        {
            if (!is_string($value)) self::invalid();
            $flat['time_window.' . $key] = $value;
        }

        foreach (get_object_vars($input) as $key => $value)
        {
            if ($key === 'time_window') continue;
            if ($key === 'weekdays')
            {
                if (!is_array($value) || count($value) < 1 || count($value) > 7) self::invalid();
                foreach ($value as $day)
                    if (!is_int($day) || $day < 1 || $day > 7) self::invalid();
                $flat[$key] = implode(',', $value);
                continue;
            }

            $numeric = in_array($key, ['offering_id', 'option_id', 'resource_id', 'quantity', 'limit', 'lookahead_days'], true);
            if ($numeric ? (!is_int($value) || $value < 1) : (!is_string($value) || strpos($value, "\0") !== false)) self::invalid();
            $flat[$key] = (string) $value;
        }

        return $flat;
    }

    public static function selection(WP_REST_Request $request): Selection
    {
        $type = strtolower(trim(explode(';', (string) $request->get_header('content-type'), 2)[0]));
        if ($type !== 'application/json' || strlen($request->get_body()) > self::MAX_JSON_BYTES) self::invalid();
        return self::selectionFromObject(Canonical::parse($request->get_body(), true));
    }

    public static function selectionFromObject(stdClass $input): Selection
    {
        self::shape($input, ['offering_id', 'gateway', 'items'], ['coupon', 'appointment_mode']);
        if (!is_int($input->offering_id) || $input->offering_id < 1 || !is_string($input->gateway)
            || !is_array($input->items) || count($input->items) < 1 || count($input->items) > 50
            || (property_exists($input, 'coupon') && (!is_string($input->coupon) || $input->coupon === ''))
            || (property_exists($input, 'appointment_mode') && !in_array($input->appointment_mode, BookingSelection::MODES, true)))
            self::invalid();

        $items = [];
        foreach ($input->items as $item)
        {
            if (!($item instanceof stdClass)) self::invalid();
            self::shape($item, ['option_id', 'quantity', 'session_starts_at'], ['seats', 'resource_id', 'session_ends_at']);
            foreach (['session_starts_at', 'session_ends_at'] as $key)
            {
                if (!property_exists($item, $key)) continue;
                if (!is_string($item->{$key})) self::invalid();
                $item->{$key} = TimeRange::instant($item->{$key})->format('Y-m-d\TH:i:s\Z');
            }

            $items[] = (array) $item;
        }

        return new Selection($input->offering_id, $input->gateway, $items, $input->coupon ?? '', $input->appointment_mode ?? null);
    }

    /**
     * @param list<string> $required
     * @param list<string> $optional
     */
    private static function shape(stdClass $value, array $required, array $optional): void
    {
        $keys = array_keys(get_object_vars($value));
        if (array_diff($required, $keys) || array_diff($keys, array_merge($required, $optional))) self::invalid();
    }

    /** @return never */
    private static function invalid(): void
    {
        throw new ServiceError(ServiceError::INVALID_ARGUMENT);
    }
}
