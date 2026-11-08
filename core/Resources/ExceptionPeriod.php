<?php
namespace DayTidy\Resources;

use DayTidy\Data\ResourceExceptionTypes;

class ExceptionPeriod
{
    private int $id;
    private int $resource_id;
    private string $starts_at;
    private string $ends_at;
    private string $type;
    private string $reason;
    private ?int $capacity;
    private bool $active;

    /**
     * @var array<string, mixed>
     */
    private array $data;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->id = absint($data['id'] ?? 0);
        $this->resource_id = absint($data['resource_id'] ?? 0);
        $this->starts_at = (string) ($data['starts_at'] ?? '');
        $this->ends_at = (string) ($data['ends_at'] ?? '');
        $this->type = ResourceExceptionTypes::normalize((string) ($data['type'] ?? ResourceExceptionTypes::UNAVAILABLE));
        $this->reason = (string) ($data['reason'] ?? '');
        $this->capacity = array_key_exists('capacity', $data) && $data['capacity'] !== null
            ? absint($data['capacity'])
            : null;
        $this->active = ((int) ($data['active'] ?? 1)) === 1;
        $this->data = $this->decodeData($data['data'] ?? []);
    }

    public static function fromRecord(object $record): ExceptionPeriod
    {
        return new self(get_object_vars($record));
    }

    public function id(): int
    {
        return $this->id;
    }

    public function resourceId(): int
    {
        return $this->resource_id;
    }

    public function startsAt(): string
    {
        return $this->starts_at;
    }

    public function endsAt(): string
    {
        return $this->ends_at;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function capacity(): ?int
    {
        return $this->capacity;
    }

    public function active(): bool
    {
        return $this->active;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'resource_id' => $this->resourceId(),
            'starts_at' => $this->startsAt(),
            'ends_at' => $this->endsAt(),
            'type' => $this->type(),
            'reason' => $this->reason(),
            'capacity' => $this->capacity(),
            'active' => $this->active(),
            'data' => $this->data(),
        ];
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    private function decodeData($value): array
    {
        if (is_array($value)) return $value;
        if (!is_string($value) || trim($value) === '') return [];

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
