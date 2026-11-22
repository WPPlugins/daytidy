<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use stdClass;

final class A2aWire
{
    public const VERSION = '1.0';
    public const EXTENSION = 'https://daytidy.com/a2a/booking/v1';

    /**
     * @param list<string> $required
     * @param list<string> $optional
     */
    public static function shape(stdClass $value, array $required, array $optional = []): void
    {
        $keys = array_keys(get_object_vars($value));
        if (array_diff($required, $keys) || array_diff($keys, array_merge($required, $optional))) throw new A2aError(-32602);
    }

    /** @param mixed $value */
    public static function key($value): string
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{64}$/D', $value)) throw new A2aError(-32602);
        return $value;
    }

    /** @param mixed $value */
    public static function messageId($value): string
    {
        if (!is_string($value) || !preg_match('/^[\x21-\x7e]{1,128}$/D', $value)) throw new A2aError(-32602);
        return $value;
    }

    /** @param mixed $value */
    public static function count($value, int $min, int $max): int
    {
        // ProtoJSON allows the quoted form of integer fields.
        if (is_string($value) && preg_match('/^(?:0|[1-9][0-9]{0,9})$/D', $value)) $value = (int) $value;
        if (!is_int($value) || $value < $min || $value > $max) throw new A2aError(-32602);
        return $value;
    }

    /** @return array{0:stdClass,1:stdClass} */
    public static function message(stdClass $params): array
    {
        self::shape($params, ['message'], ['configuration', 'metadata', 'tenant']);
        $message = $params->message;
        if (!$message instanceof stdClass) throw new A2aError(-32602);
        self::shape($message, ['messageId', 'role', 'parts'], [
            'taskId', 'contextId', 'metadata', 'extensions', 'referenceTaskIds',
        ]);
        self::messageId($message->messageId);
        if (isset($message->taskId)) self::key($message->taskId);
        if (isset($message->contextId)) self::key($message->contextId);
        if (!in_array($message->role, ['ROLE_USER', 1], true) || !is_array($message->parts)
            || count($message->parts) !== 1 || !$message->parts[0] instanceof stdClass)
            throw new A2aError(-32602);
        if (!empty($message->referenceTaskIds)) throw new A2aError(-32004);
        self::metadata($message);
        $part = $message->parts[0];
        if (!isset($part->data) || !in_array($part->mediaType ?? 'application/json', ['application/json', 'application/a2a+json'], true))
            throw new A2aError(-32005);
        self::shape($part, ['data'], ['mediaType', 'metadata']);
        self::metadata($part);
        $command = $part->data;
        if (!$command instanceof stdClass) throw new A2aError(-32602);
        self::shape($command, ['operation', 'input'], ['idempotency_key']);
        if (!is_string($command->operation) || !$command->input instanceof stdClass) throw new A2aError(-32602);
        self::validateConfig($params->configuration ?? new stdClass());
        return [$message, $command];
    }

    /** @param mixed $config */
    private static function validateConfig($config): void
    {
        if (!$config instanceof stdClass) throw new A2aError(-32602);
        self::shape($config, [], ['acceptedOutputModes', 'historyLength', 'returnImmediately', 'taskPushNotificationConfig']);
        if (isset($config->taskPushNotificationConfig)) throw new A2aError(-32003);
        if (isset($config->historyLength)) self::count($config->historyLength, 0, 2147483647);
        if (isset($config->returnImmediately) && !is_bool($config->returnImmediately)) throw new A2aError(-32602);
        if (isset($config->acceptedOutputModes))
        {
            $modes = $config->acceptedOutputModes;
            if (!is_array($modes) || array_filter($modes, static fn($mode): bool => !is_string($mode))) throw new A2aError(-32602);
            if ($modes && !array_intersect($modes, ['application/json', 'application/*', '*/*'])) throw new A2aError(-32005);
        }
    }

    public static function metadata(stdClass $object): void
    {
        if (isset($object->metadata) && !$object->metadata instanceof stdClass) throw new A2aError(-32602);
        foreach (['extensions', 'referenceTaskIds'] as $field)
            if (isset($object->{$field}) && (!is_array($object->{$field})
                || array_filter($object->{$field}, static fn($value): bool => !is_string($value)))) throw new A2aError(-32602);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function responseMessage(string $id, string $context, array $data, string $task = ''): array
    {
        $message = ['messageId' => $id, 'contextId' => $context, 'role' => 'ROLE_AGENT', 'parts' => self::dataParts($data)];
        if ($task !== '') $message['taskId'] = $task;
        return $message;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    public static function dataParts(array $data): array
    {
        return [['data' => (object) $data, 'mediaType' => 'application/json']];
    }
}
