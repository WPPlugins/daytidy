<?php
namespace DayTidy\Resources;

use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceTypes;

class Resource
{
    private int $id;
    private string $name;
    private string $description;
    private string $type;
    private string $scope;
    private ?int $offering_id;
    private ?int $owner_user_id;
    private ?int $wp_user_id;
    private ?int $image_id;
    private ?string $timezone;
    private int $capacity;
    private bool $active;
    private string $created_at;
    private string $updated_at;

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
        $this->name = (string) ($data['name'] ?? '');
        $this->description = (string) ($data['description'] ?? '');
        $this->type = ResourceTypes::normalize((string) ($data['type'] ?? ResourceTypes::GENERIC));
        $this->scope = ResourceScopes::normalize((string) ($data['scope'] ?? ResourceScopes::GLOBAL));
        $this->offering_id = array_key_exists('offering_id', $data) && $data['offering_id'] !== null
            ? absint($data['offering_id'])
            : null;
        $this->owner_user_id = array_key_exists('owner_user_id', $data) && $data['owner_user_id'] !== null
            ? absint($data['owner_user_id'])
            : null;
        $this->wp_user_id = array_key_exists('wp_user_id', $data) && $data['wp_user_id'] !== null
            ? absint($data['wp_user_id'])
            : null;
        $this->image_id = array_key_exists('image_id', $data) && $data['image_id'] !== null
            ? absint($data['image_id'])
            : null;
        $this->timezone = $this->normalizeNullableString($data['timezone'] ?? null);
        $this->capacity = max(1, absint($data['capacity'] ?? 1));
        $this->active = ((int) ($data['active'] ?? 1)) === 1;
        $this->created_at = (string) ($data['created_at'] ?? '');
        $this->updated_at = (string) ($data['updated_at'] ?? '');
        $this->data = $this->decodeData($data['data'] ?? []);
    }

    public static function fromRecord(object $record): Resource
    {
        return new self(get_object_vars($record));
    }

    public function id(): int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function scope(): string
    {
        return $this->scope;
    }

    public function offeringId(): ?int
    {
        return $this->offering_id;
    }

    public function ownerUserId(): ?int
    {
        return $this->owner_user_id;
    }

    public function wpUserId(): ?int
    {
        return $this->wp_user_id;
    }

    public function imageId(): ?int
    {
        return $this->image_id;
    }

    public function timezone(): ?string
    {
        return $this->timezone;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    public function active(): bool
    {
        return $this->active;
    }

    public function createdAt(): string
    {
        return $this->created_at;
    }

    public function updatedAt(): string
    {
        return $this->updated_at;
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
            'name' => $this->name(),
            'description' => $this->description(),
            'type' => $this->type(),
            'scope' => $this->scope(),
            'offering_id' => $this->offeringId(),
            'owner_user_id' => $this->ownerUserId(),
            'wp_user_id' => $this->wpUserId(),
            'image_id' => $this->imageId(),
            'timezone' => $this->timezone(),
            'capacity' => $this->capacity(),
            'active' => $this->active(),
            'created_at' => $this->createdAt(),
            'updated_at' => $this->updatedAt(),
            'data' => $this->data(),
        ];
    }

    /**
     * @param mixed $value
     */
    private function normalizeNullableString($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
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
