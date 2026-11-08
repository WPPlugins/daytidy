<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;

interface ElementInterface
{
    public function key(): string;

    public function label(): string;

    public function defaultTitleVisible(): bool;

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string;
}
