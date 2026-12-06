<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;

final class Activity
{
    private Store $store;
    private string $request;

    public function __construct(Store $store, ?string $request = null)
    {
        $this->store = $store;
        $this->request = $request ?? Store::id();
    }

    public function request(): string
    {
        return $this->request;
    }

    /** @param array<string, mixed> $context Trusted records only. */
    public function audit(string $action, string $outcome, array $context = [], string $reason = '', string $target = ''): void
    {
        $now = time();
        $data = [
            'time' => $now, 'site_id' => $this->store->site(), 'request_id' => $this->request,
            'action' => $action, 'outcome' => $outcome, 'reason' => $reason, 'target' => $target,
        ];
        foreach (['principal_id', 'operation_id'] as $key)
            if (isset($context[$key]) && preg_match('/^[a-f0-9]{64}$/D', (string) $context[$key]))
                $data[$key] = $context[$key];

        // Aggregate anonymous denials and quotes to bound audit growth.
        $aggregate = ($outcome === 'denied' && ($reason === 'rate_limited' || !isset($data['principal_id'])))
            || ($action === 'quote_create' && !isset($data['principal_id']));
        $id = $aggregate ? hash('sha256', $action . ':' . $reason . ':' . intdiv($now, 60)) : Store::id();
        $this->store->put('audit', $id, $data, '', $now + 30 * DAY_IN_SECONDS);
    }

    /** @param array<string, string> $identity Server-derived IDs. */
    public function limit(string $action, array $identity = []): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) $ip = 'unknown';
        else
        {
            $packed = inet_pton($ip);
            if ($packed !== false)
            {
                if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff")
                    $packed = substr($packed, 12);
                $ip = inet_ntop($packed) ?: 'unknown';
            }
        }

        $rules = [
            'public' => [[60, 60, $ip], [600, 60, 'site']],
            'quote' => [[60, 60, $ip, 'public'], [600, 60, 'site', 'public'], [10, 60, $ip]],
            'read' => [[120, 60, $identity['principal_id'] ?? '']],
            'mutation' => [[10, 60, $identity['principal_id'] ?? '']],
            'provisioning' => [[60, 60, $identity['principal_id'] ?? ''], [180, 60, 'site']],
            'guest_prequote' => [[25, 60, $ip], [300, 60, 'site']],
            'mail' => [[5, 3600, $ip, 'mail-ip'], [5, 3600, $identity['address'] ?? '', 'mail-address'], [60, 3600, 'site']],
            'guest_cancellation_start' => [[6, 60, $ip], [30, 60, 'site']],
            'guest_cancellation_confirm' => [[12, 60, $ip], [120, 60, 'site']],
            'guest_cancellation_status' => [[30, 60, $ip], [300, 60, 'site']],
            'guest_create' => [[6, 60, $ip], [30, 60, 'site'],
                [10, 60, 'offering:' . ($identity['offering'] ?? '')],
                [3, 3600, 'address:' . ($identity['address'] ?? '')]],
        ];
        if (!isset($rules[$action])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $retry = $this->store->atomic(function () use ($action, $rules): int
        {
            $now = time();
            $retry = 0;
            $updates = [];
            foreach ($rules[$action] as $rule)
            {
                [$maximum, $period, $subject] = $rule;
                $bucket = $rule[3] ?? $action;
                $window = intdiv($now, $period);
                $id = $this->store->digest('limit', $bucket . ':' . $window . ':' . $subject);
                $end = ($window + 1) * $period;
                $count = (int) ($this->store->get('limits', $id)['count'] ?? 0);
                if ($count >= $maximum) $retry = max($retry, $end - $now);
                $updates[$id] = [$count + 1, $end + $period];
            }

            if ($retry) return $retry;
            foreach ($updates as $id => [$count, $expires])
                $this->store->put('limits', $id, ['count' => $count], '', $expires);
            return 0;
        });
        if ($retry) throw new RateLimited($retry);
    }
}
