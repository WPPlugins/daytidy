<?php

namespace DayTidy\Application;

final class Quote
{
    private int $blog_id;
    private Selection $selection;
    /** @var array<string, mixed> */
    private array $snapshot;
    private string $method;

    /** @param array<string, mixed> $snapshot Server-priced quote, without personal data. */
    public function __construct(int $blog_id, Selection $selection, array $snapshot, string $method)
    {
        $this->blog_id = $blog_id;
        $this->selection = $selection;
        $this->snapshot = $snapshot;
        $this->method = $method;
    }

    public function blogId(): int
    {
        return $this->blog_id;
    }

    public function selection(): Selection
    {
        return $this->selection;
    }

    public function method(): string
    {
        return $this->method;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['selection' => $this->selection->toArray()] + $this->snapshot;
    }
}
