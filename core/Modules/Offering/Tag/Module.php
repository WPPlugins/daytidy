<?php
namespace DayTidy\Modules\Offering\Tag;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Taxonomies\Offering\Tag;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/tag';

    public function name(): string
    {
        return esc_html__('Offering Tag', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to classify offerings with tags.', 'daytidy');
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
        // Tag Taxonomy
        (new Tag())->init();
    }
}
