<?php

namespace DayTidy\Application;

/** Immutable, versioned projection. Only query builders supply its allowlisted data. */
final class ConfigurationProjection
{
    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param array<string, mixed> $data
     * @param array<mixed> $dependencies
     */
    public function __construct(array $data, array $dependencies = [])
    {
        $this->data = $data;
        $this->data['revision'] = self::revision($dependencies ? [$data, $dependencies] : $data);
    }

    /** @return array<string, mixed> */
    public function projection(): array { return $this->data; }

    public function revisionId(): string { return $this->data['revision']; }

    /** @param array<array-key, mixed> $data */
    public static function revision(array $data): string
    {
        return hash('sha256', json_encode(self::ordered($data), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS));
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function ordered($value)
    {
        if (!is_array($value)) return $value;
        if (array_values($value) !== $value) ksort($value, SORT_STRING);
        return array_map([self::class, 'ordered'], $value);
    }
}
