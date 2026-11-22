<?php

namespace DayTidy\Application;

final class OwnerSchedule
{
    private TimeRange $range;
    private Page $page;

    public function __construct(TimeRange $range, Page $page)
    {
        $this->range = $range;
        $this->page = $page;
    }

    public function page(): Page
    {
        return $this->page;
    }

    /** @return array<string, mixed> Page position is encoded by the caller. */
    public function projection(): array
    {
        return $this->range->toArray() + ['items' => $this->page->items()];
    }
}
