<?php
namespace DayTidy\Modules\Offering\Label;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Taxonomies\Offering\Label;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/label';

    public function name(): string
    {
        return esc_html__('Offering Label', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to display stylish labels for offerings.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Label Taxonomy
        (new Label())->init();
    }
}
