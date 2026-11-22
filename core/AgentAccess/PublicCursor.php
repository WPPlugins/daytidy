<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;

final class PublicCursor
{
    private Store $store;
    private string $purpose;

    /** @param array<mixed> $filters Normalized filters in a stable order. */
    public function __construct(Store $store, string $operation, string $locale, int $limit, array $filters)
    {
        $this->store = $store;
        $this->purpose = $store->digest('public-cursor', (string) wp_json_encode([
            Site::resource(), $operation, $locale, $limit, $filters,
        ]));
    }

    public function encode(?string $position): ?string
    {
        if ($position === null) return null;
        return rtrim(strtr($this->store->seal(['position' => $position], $this->purpose), '+/', '-_'), '=');
    }

    public function decode(?string $cursor): ?string
    {
        if ($cursor === null) return null;
        if (!preg_match('/^[A-Za-z0-9_-]{1,512}$/D', $cursor)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $base64 = strtr($cursor, '-_', '+/');
        $bytes = base64_decode($base64, true);
        if ($bytes === false || rtrim(base64_encode($bytes), '=') !== $base64)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        try { $payload = $this->store->open($base64, $this->purpose); }
        catch (ServiceError $error) { throw new ServiceError(ServiceError::INVALID_ARGUMENT); }

        if (!isset($payload['position']) || !is_string($payload['position']))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        return $payload['position'];
    }
}
