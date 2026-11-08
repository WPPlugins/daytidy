<?php
namespace DayTidy\Modules\Offering\MultipleCategories;

use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Base;
use DayTidy\Modules\Offering\Core\Handlers\TaxonomyPoolMetabox as MetaboxFormHandler;
use DayTidy\Modules\Offering\Core\TaxonomyPoolModule;
use DayTidy\Taxonomy;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Modules\Offering\MultipleCategories\Metaboxes\Pool as CategoryPoolMetabox;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    use TaxonomyPoolModule;

    public string $parent = 'offering/core';
    public string $key = 'offering/multiple_category';

    public function name(): string
    {
        return esc_html__('Multiple Categories', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to assign offerings to multiple categories.', 'daytidy');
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
        // Disable default category metabox
        add_filter('DayTidy/F__DayTidy/Taxonomy__register/args', [$this, 'disableCoreMetabox'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Category/Module__store/is_enabled', '__return_false');
        add_filter('DayTidy/F__DayTidy/Taxonomies/Offering/Category__args/args', [$this, 'disableBlockEditorMetabox']);

        // Frontend dashboard
        add_filter('DayTidy/F__DayTidy/Modules/Features/Dashboard/Parts/Offering/Editor__sections/sections', [$this, 'dashboardSections']);

        // Add category pool metabox
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Details__tabs/tabs', [$this, 'addTaxonomyPoolMetaboxBackend'], 10, 2);

        // Add category to supported taxonomies by pool system
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerTaxonomyPool__allowed/taxonomies', [$this, 'allowTaxonomyPool']);

        // Store category pool data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 20, 2);
    }

    protected function taxonomyPoolMetaboxClass(): string
    {
        return CategoryPoolMetabox::class;
    }

    protected function taxonomyPoolTabKey(): string
    {
        return 'category';
    }

    protected function taxonomyPoolLabel(): string
    {
        return esc_html__('Categories', 'daytidy');
    }

    protected function taxonomyPoolTabPosition(): int
    {
        return 1;
    }

    protected function taxonomyPoolDashboardKey(): string
    {
        return 'categories';
    }

    protected function taxonomyPoolDashboardAfter(): string
    {
        return 'schedule';
    }

    protected function taxonomyPoolTaxonomy(): string
    {
        return Category::TAX;
    }

    protected function taxonomyPoolInstance(): TaxonomyInterface
    {
        return new Category();
    }

    /**
     * @param mixed[] $args
     * @param Taxonomy $taxonomy
     * @return mixed[]
     */
    public function disableCoreMetabox(array $args, Taxonomy $taxonomy): array
    {
        // Disable default category metabox
        if ($taxonomy->TAX === Category::TAX) $args['meta_box_cb'] = false;

        return $args;
    }

    /**
     * Disable Category Metabox in Block Editor
     *
     * @param mixed[] $args
     * @return mixed[]
     */
    public function disableBlockEditorMetabox(array $args): array
    {
        // Disable it
        $args['show_in_rest'] = false;

        return $args;
    }

    /**
     * Disable Category Metabox in Dashboard
     *
     * @param mixed[] $sections
     * @return mixed[]
     */
    public function dashboardSections(array $sections): array
    {
        // Disable Default Metabox
        unset($sections['side']['categories']);

        return $this->insertTaxonomyPoolDashboardSection($sections);
    }

    /**
     * Save categories data of offering
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Store Categories Values
        (new MetaboxFormHandler(Category::TAX, 'daytidy_categories'))->save($entity, $data);
    }
}
