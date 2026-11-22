<?php

namespace DayTidy\AgentAccess;

use RuntimeException;

final class A2aError extends RuntimeException
{
    private const REASONS = [
        -32001 => ['TASK_NOT_FOUND', 'Task not found.'],
        -32003 => ['PUSH_NOTIFICATION_NOT_SUPPORTED', 'Push notifications are unavailable.'],
        -32004 => ['UNSUPPORTED_OPERATION', 'Operation is unavailable.'],
        -32005 => ['CONTENT_TYPE_NOT_SUPPORTED', 'Content type is unsupported.'],
        -32009 => ['VERSION_NOT_SUPPORTED', 'Use A2A version 1.0.'],
        -32700 => ['', 'Invalid JSON payload.'],
        -32600 => ['', 'Invalid JSON-RPC request.'],
        -32601 => ['', 'Method not found.'],
        -32602 => ['', 'Invalid parameters.'],
        -32603 => ['', 'Internal error.'],
        -32000 => ['', 'The request could not be completed.'],
    ];

    /** @var array<string, string> */
    private array $details;
    private int $status;
    private int $retry;

    /** @param array<string, string> $details */
    public function __construct(int $code, array $details = [], int $status = 200, int $retry = 0)
    {
        parent::__construct(self::REASONS[$code][1], $code);
        $this->details = $details;
        $this->status = $status;
        $this->retry = $retry;
    }

    public static function domain(string $reason, int $retry = 0, string $task = ''): self
    {
        $status = [
            'unauthenticated' => 401, 'forbidden' => 403, 'feature_unavailable' => 403,
            'rate_limited' => 429, 'temporarily_unavailable' => 503,
        ][$reason] ?? 200;
        $details = ['code' => $reason];
        if ($retry > 0) $details['retry_after'] = (string) $retry;
        if ($task !== '') $details['task_id'] = $task;
        return new self($reason === 'invalid_argument' ? -32602 : -32000, $details, $status, $retry);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function retry(): int
    {
        return $this->retry;
    }

    /** @return array<string, mixed> */
    public function wire(string $trace): array
    {
        $code = $this->getCode();
        $result = ['code' => $code, 'message' => $this->getMessage()];
        $a2a = self::REASONS[$code][0];
        if ($a2a !== '' || $this->details)
            $result['data'] = [[
                '@type' => 'type.googleapis.com/google.rpc.ErrorInfo',
                'reason' => $a2a !== '' ? $a2a : strtoupper($this->details['code']),
                'domain' => $a2a !== '' ? 'a2a-protocol.org' : 'daytidy.com',
                'metadata' => $this->details + ['request_id' => $trace],
            ]];
        return $result;
    }
}
