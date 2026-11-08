<?php
namespace DayTidy\Modules\Offering\Category;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Category\Handlers\Metabox as MetaboxFormHandler;
use DayTidy\Taxonomies\Offering\Category;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    public string $key = 'offering/category';

    public function name(): string
    {
        return esc_html__('Offering Category', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to classify offerings into hierarchical categories.', 'daytidy');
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
        // Category Taxonomy
        (new Category())->init();

        // Store Offering Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 10, 2);
    }

    /**
     * Save primary category data of offering
     * Will be disabled if advanced categories add-on get installed
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Check to see if it is enabled
        $is_enabled = apply_filters('DayTidy/F__DayTidy/Modules/Offering/Category/Module__store/is_enabled', true);

        // Disabled
        if (!$is_enabled) return;

        // Store Primary Category
        (new MetaboxFormHandler())->save($entity, $_POST);
    }
}
