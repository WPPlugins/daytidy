<?php

namespace DayTidy\Application\Configuration;

/** Safe projection of the part of an aggregate handled by one command. */
final class Change
{
    /** @var array<mixed> */
    private array $data;

    /** @param array<mixed> $data */
    public function __construct(array $data) { $this->data = $data; }
    /** @return array<mixed> */
    public function result(): array { return $this->data; }
    public function fingerprint(): string { return $this->data['fingerprint']; }
}
