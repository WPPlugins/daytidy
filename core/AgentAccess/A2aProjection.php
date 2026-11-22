<?php

namespace DayTidy\AgentAccess;

final class A2aProjection
{
    private const INPUT = 'TASK_STATE_INPUT_REQUIRED';
    private const FAILED = 'TASK_STATE_FAILED';
    private const COMPLETED = 'TASK_STATE_COMPLETED';
    private const WORKING = 'TASK_STATE_WORKING';
    private Store $store;

    public function __construct(Store $store) { $this->store = $store; }

    public function publicContext(?string $context): string
    {
        if ($context !== null)
        {
            if (!preg_match('/^[a-f0-9]{64}$/D', $context)
                || !hash_equals(substr($context, 32), substr($this->store->digest('a2a-public-context', substr($context, 0, 32)), 0, 32))) throw new A2aError(-32602);
            return $context;
        }

        $nonce = substr(Store::id(), 0, 32);
        return $nonce . substr($this->store->digest('a2a-public-context', $nonce), 0, 32);
    }

    /**
     * Project only the capability-authorized guest result, without task history.
     * @param array<mixed> $result
     * @return array<mixed>
     */
    public function guest(array $result): array
    {
        $id = $result['operation_id'];
        $state = [
            'pending_verification' => self::INPUT, 'ready' => self::INPUT, 'failed' => self::FAILED,
            'succeeded' => self::COMPLETED,
        ][$result['state']] ?? self::WORKING;
        $task = ['id' => $id, 'contextId' => $id, 'status' => ['state' => $state]];
        if ($state === self::COMPLETED)
        {
            $task['artifacts'] = [['artifactId' => $id, 'parts' => A2aWire::dataParts($result)]];
        }
        else $task['status']['message'] = A2aWire::responseMessage(Store::id(), $id, $result, $id);
        return $task;
    }
}
