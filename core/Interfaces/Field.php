<?php
namespace DayTidy\Interfaces;

use Webilia\WP\Interfaces\Entity;

interface Field
{
    public function type(): string;

    public function name(): string;

    public function label(): string;

    public function description(): string;

    public function id(): string;

    public function class(): string;

    /**
     * @param string $key
     * @return mixed
     */
    public function get(string $key);

    /**
     * @return mixed[]
     */
    public function args(): array;

    /**
     * @return mixed[]
     */
    public function meta(): array;

    public function key(): string;

    public function required(): bool;

    /**
     * @param mixed $value
     * @return mixed
     */
    public function sanitize($value);

    /**
     * @return void
     */
    public function assets();

    /**
     * @param mixed[] $request
     * @return mixed
     */
    public function pick(array $request);

    /**
     * @param bool $save
     * @return mixed
     */
    public function default(bool $save = false);

    /**
     * @param Entity|null $entity
     * @return string
     */
    public function output(?Entity $entity = null): string;

    /**
     * @param mixed[] $args
     * @param Entity|null $entity
     * @return string
     */
    public static function html(array $args, ?Entity $entity = null): string;

    /**
     * @param Entity|null $entity
     * @return mixed
     */
    public function current(?Entity $entity = null);
}
