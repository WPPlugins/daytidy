<?php
namespace DayTidy\Interfaces;

interface Menu
{
    /**
     * @return string|null
     */
    public function parent(): ?string;

    public function label(): string;

    public function title(): string;

    public function type(): string;

    public function capability(): string;

    public function slug(): string;

    /**
     * @return mixed
     */
    public function callback();

    /**
     * @return string|null
     */
    public function icon(): ?string;

    public function position(): float;
}
