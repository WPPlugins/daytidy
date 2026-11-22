<?php

namespace DayTidy\Application;

final class AvailabilityPage
{
    private int $offering_id;
    private TimeRange $range;
    private Page $slots;
    /** @var list<array{resource_id: int, label: string}>|null */
    private ?array $resources;

    /** @param list<array{resource_id: int, label: string}>|null $resources */
    public function __construct(int $offering_id, TimeRange $range, Page $slots, ?array $resources)
    {
        $this->offering_id = $offering_id;
        $this->range = $range;
        $this->slots = $slots;
        $this->resources = $resources;
    }

    public function slots(): Page
    {
        return $this->slots;
    }

    /** @return array<string, mixed> Page position is encoded by the caller. */
    public function projection(): array
    {
        $result = ['offering_id' => $this->offering_id, 'slots' => $this->slots->items()] + $this->range->toArray();
        if ($this->resources !== null) $result['resources'] = $this->resources;

        return $result;
    }
}
