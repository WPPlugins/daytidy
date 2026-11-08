<?php
namespace DayTidy\Modules\Offering\Location;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Core\Handlers\TaxonomyPoolMetabox as MetaboxFormHandler;
use DayTidy\Modules\Offering\Core\TaxonomyEntityModule;
use DayTidy\Segments\Offering\Locations as LocationsSegment;
use DayTidy\Taxonomies\Offering\Location;
use Webilia\WP\Interfaces\Entity\Post;
use DayTidy\Entities\Offering\Location as LocationEntity;

class Module extends Base implements ModuleInterface
{
    use TaxonomyEntityModule;

    public string $parent = 'offering/core';
    public string $key = 'offering/location';

    public function name(): string
    {
        return esc_html__('Offering Location', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Specify where the offerings are going to happen.', 'daytidy');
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
        // Location Taxonomy
        (new Location())->init();

        // Store Offering Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 10, 2);

        // Filter Offering Locations Data
        add_filter('DayTidy/F__DayTidy/Entities/Offering__getLocations/locations', [$this, 'filterTaxonomyEntities'], 10, 2);

        // Segments
        (new LocationsSegment())->init();
    }

    protected function taxonomyEntityMetaKey(): string
    {
        return 'daytidy_locations';
    }

    protected function taxonomyEntityClass(): string
    {
        return LocationEntity::class;
    }

    /**
     * Save location data of offering
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Store Location Values
        (new MetaboxFormHandler(Location::TAX, $this->taxonomyEntityMetaKey()))->save($entity, $data);
    }
}
