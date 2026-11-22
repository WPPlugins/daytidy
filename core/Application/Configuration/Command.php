<?php

namespace DayTidy\Application\Configuration;

/** An immutable command for one site-local aggregate. Nested payloads are validated by prepare/apply. */
final class Command
{
    private string $kind;
    private string $alias;
    private ?int $id;
    private ?string $revision;
    /** @var array<mixed> */
    private array $values;

    /** @param array<mixed> $values */
    private function __construct(string $kind, string $alias, ?int $id, ?string $revision, array $values)
    {
        Input::alias($alias, 'alias');
        if ($id !== null)
        {
            Input::integer($id, 'id', 1);
            if (!preg_match('/^[a-f0-9]{64}$/D', (string) $revision)) Input::invalid('revision');
        }

        $this->kind = $kind;
        $this->alias = $alias;
        $this->id = $id;
        $this->revision = $revision;
        $this->values = $values;
    }

    /** @param array{name:string,type?:string,scope?:string,offering_id?:?int,timezone?:?string,capacity?:int,active?:bool,availability?:list<array>,exceptions?:list<array>} $values */
    public static function createResource(string $alias, array $values): self
    {
        return new self('resource', $alias, null, null, $values);
    }

    /** @param array{name?:string,type?:string,scope?:string,offering_id?:?int,timezone?:?string,capacity?:int,active?:bool,availability?:list<array>,exceptions?:list<array>} $values */
    public static function patchResource(string $alias, int $id, string $revision, array $values): self
    {
        return new self('resource', $alias, $id, $revision, $values);
    }

    /**
     * @param array{title:string,type?:string,booking?:array,schedule?:array,options?:list<array>} $values
     * @param array<mixed> $values
     * @param array<mixed> $values
     */
    public static function createOffering(string $alias, array $values): self
    {
        return new self('offering', $alias, null, null, $values);
    }

    /**
     * @param array{title?:string,type?:string,booking?:array,schedule?:array,options?:list<array>} $values
     * @param array<mixed> $values
     * @param array<mixed> $values
     */
    public static function patchOffering(string $alias, int $id, string $revision, array $values): self
    {
        return new self('offering', $alias, $id, $revision, $values);
    }

    public function kind(): string { return $this->kind; }
    public function alias(): string { return $this->alias; }
    public function id(): ?int { return $this->id; }
    public function revision(): ?string { return $this->revision; }
    /** @return array<mixed> */
    public function values(): array { return $this->values; }
}
