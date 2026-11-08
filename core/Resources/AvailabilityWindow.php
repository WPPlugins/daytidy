<?php
namespace DayTidy\Resources;

use DayTidy\Data\Weekdays;

class AvailabilityWindow
{
    private int $id;
    private int $resource_id;
    private string $weekday;
    private string $starts_at;
    private string $ends_at;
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
        $this->weekday = $this->normalizeWeekday((string) ($data['weekday'] ?? Weekdays::MONDAY));
        $this->starts_at = (string) ($data['starts_at'] ?? '');
        $this->ends_at = (string) ($data['ends_at'] ?? '');
        $this->capacity = array_key_exists('capacity', $data) && $data['capacity'] !== null
            ? absint($data['capacity'])
            : null;
        $this->active = ((int) ($data['active'] ?? 1)) === 1;
        $this->data = $this->decodeData($data['data'] ?? []);
    }

    public static function fromRecord(object $record): AvailabilityWindow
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

    public function weekday(): string
    {
        return $this->weekday;
    }

    public function startsAt(): string
    {
        return $this->starts_at;
    }

    public function endsAt(): string
    {
        return $this->ends_at;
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
            'weekday' => $this->weekday(),
            'starts_at' => $this->startsAt(),
            'ends_at' => $this->endsAt(),
            'capacity' => $this->capacity(),
            'active' => $this->active(),
            'data' => $this->data(),
        ];
    }

    private function normalizeWeekday(string $weekday): string
    {
        $weekday = strtoupper(trim($weekday));

        return array_key_exists($weekday, Weekdays::get()) ? $weekday : Weekdays::MONDAY;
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
