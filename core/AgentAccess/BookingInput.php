<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use stdClass;

final class BookingInput
{
    /** @return list<array{participant_row_id:string,fields:array<int|string,mixed>}> */
    public static function participantArrays(stdClass $command): array
    {
        return array_map(static fn(stdClass $row): array => [
            'participant_row_id' => $row->participant_row_id, 'fields' => (array) $row->fields,
        ], $command->participants);
    }

    /**
     * @param mixed $input
     * @param array<mixed> $rows
     * @return list<stdClass>
     */
    public static function participants($input, array $rows): array
    {
        if (!is_array($input) || count($input) !== count($rows) || count($input) > 100)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $map = [];
        foreach ($input as $row)
        {
            if (!$row instanceof stdClass) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            self::shape($row, ['participant_row_id', 'fields']);
            $id = $row->participant_row_id;
            if (!is_string($id) || strlen($id) > 64 || !preg_match('/^(option|appointment)-[1-9][0-9]*-[1-9][0-9]*$/D', $id))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            if (isset($map[$id])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $map[$id] = (object) ['participant_row_id' => $id, 'fields' => self::form($row->fields)];
        }

        $result = [];
        foreach ($rows as $row)
        {
            $id = $row['participant_row_id'];
            if (!isset($map[$id])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $result[] = $map[$id];
        }

        return $result;
    }

    /** @param mixed $value */
    public static function form($value): stdClass
    {
        if (!$value instanceof stdClass || count((array) $value) > 100)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        foreach ($value as $field => $input)
        {
            if (!preg_match('/^[0-9]+$/D', (string) $field))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            if (is_int($input) || is_bool($input)) continue;
            if (is_string($input) && self::length($input) <= 4000) continue;
            if (is_array($input) && array_values($input) === $input && count($input) <= 100)
            {
                foreach ($input as $entry)
                    if (!is_string($entry) || self::length($entry) > 1000)
                        throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                continue;
            }

            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }

        Canonical::encode($value);
        return $value;
    }

    private static function length(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        if ($length === false) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        return $length;
    }

    /**
     * @param array<mixed> $required
     * @param array<mixed> $optional
     */
    private static function shape(stdClass $value, array $required, array $optional = []): void
    {
        $keys = array_keys((array) $value);
        if (array_diff($required, $keys) || array_diff($keys, array_merge($required, $optional)))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
    }
}
