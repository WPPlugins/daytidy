<?php
namespace DayTidy\Modules\Offering\Core;

use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Modules\Offering\Core\Metaboxes\Details;
use DayTidy\Modules\Offering\Core\Metaboxes\TaxonomyPool;
use Webilia\WP\Interfaces\PostType;

trait TaxonomyPoolModule
{
    protected function registerTaxonomyPool(): void
    {
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Details__tabs/tabs', [$this, 'addTaxonomyPoolMetaboxBackend'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Modules/Features/Dashboard/Parts/Offering/Editor__sections/sections', [$this, 'addTaxonomyPoolMetaboxDashboard'], 10);
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerTaxonomyPool__allowed/taxonomies', [$this, 'allowTaxonomyPool']);
        add_filter('DayTidy/F__DayTidy/Taxonomy__instance/instance', [$this, 'taxonomyInstance'], 10, 2);
    }

    /**
     * @param mixed[] $tabs
     * @return mixed[]
     */
    public function addTaxonomyPoolMetaboxBackend(array $tabs, Details $metabox): array
    {
        $pool = $this->taxonomyPoolMetabox($metabox->post_type);
        $tab = [[
            'key' => $this->taxonomyPoolTabKey(),
            'label' => $this->taxonomyPoolLabel(),
            'callback' => [$pool, 'output'],
        ]];

        array_splice($tabs['tabs'], $this->taxonomyPoolTabPosition(), 0, $tab);

        return $tabs;
    }

    /**
     * @param mixed[] $sections
     * @return mixed[]
     */
    public function addTaxonomyPoolMetaboxDashboard(array $sections): array
    {
        return $this->insertTaxonomyPoolDashboardSection($sections);
    }

    /**
     * @param mixed[] $sections
     * @return mixed[]
     */
    protected function insertTaxonomyPoolDashboardSection(array $sections): array
    {
        $main = [];
        foreach ($sections['main'] as $key => $section)
        {
            $main[$key] = $section;
            if ($key === $this->taxonomyPoolDashboardAfter())
            {
                $main[$this->taxonomyPoolDashboardKey()] = function (PostType $post_type, $post)
                {
                    return $this->taxonomyPoolMetabox($post_type)->output($post->ID);
                };
            }
        }

        $sections['main'] = $main;

        return $sections;
    }

    /**
     * @param mixed[] $allowed
     * @return mixed[]
     */
    public function allowTaxonomyPool(array $allowed): array
    {
        $allowed[] = $this->taxonomyPoolTaxonomy();

        return $allowed;
    }

    /**
     * @param mixed $object
     * @return TaxonomyInterface|mixed
     */
    public function taxonomyInstance($object = null, string $taxonomy = '')
    {
        if ($taxonomy === $this->taxonomyPoolTaxonomy())
        {
            return $this->taxonomyPoolInstance();
        }

        return $object;
    }

    protected function taxonomyPoolMetabox(PostType $post_type): TaxonomyPool
    {
        $class = $this->taxonomyPoolMetaboxClass();

        return new $class($post_type);
    }

    /**
     * @return class-string<TaxonomyPool>
     */
    abstract protected function taxonomyPoolMetaboxClass(): string;

    abstract protected function taxonomyPoolTabKey(): string;

    abstract protected function taxonomyPoolLabel(): string;

    abstract protected function taxonomyPoolTabPosition(): int;

    abstract protected function taxonomyPoolDashboardKey(): string;

    abstract protected function taxonomyPoolDashboardAfter(): string;

    abstract protected function taxonomyPoolTaxonomy(): string;

    abstract protected function taxonomyPoolInstance(): TaxonomyInterface;
}
