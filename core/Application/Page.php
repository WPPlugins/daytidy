<?php

namespace DayTidy\Application;

final class Page
{
    /** @var array<int, array<string, mixed>> */
    private array $items;
    private ?string $next_position;

    /** @param array<int, array<string, mixed>> $items */
    public function __construct(array $items, ?string $next_position)
    {
        $this->items = $items;
        $this->next_position = $next_position;
    }

    /** @return array<int, array<string, mixed>> */
    public function items(): array
    {
        return $this->items;
    }

    /** Internal keyset position. The caller must issue a scoped opaque cursor. */
    public function nextPosition(): ?string
    {
        return $this->next_position;
    }

    public static function validateLimit(int $limit): void
    {
        if ($limit < 1 || $limit > 100) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
    }
}
