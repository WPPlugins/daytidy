<?php
namespace DayTidy\Modules\Offering\Host;

use DayTidy\Entities\Offering\Host as HostEntity;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Core\Handlers\TaxonomyPoolMetabox as MetaboxFormHandler;
use DayTidy\Modules\Offering\Core\TaxonomyEntityModule;
use DayTidy\Segments\Offering\Hosts as HostsSegment;
use DayTidy\Taxonomies\Offering\Host;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    use TaxonomyEntityModule;

    public string $parent = 'offering/core';
    public string $key = 'offering/host';

    public function name(): string
    {
        return esc_html__('Offering Host', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Introduce offering hosts.', 'daytidy');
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
        // Host Taxonomy
        (new Host())->init();

        // Store Offering Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 10, 2);

        // Filter Offering Hosts Data
        add_filter('DayTidy/F__DayTidy/Entities/Offering__getHosts/hosts', [$this, 'filterTaxonomyEntities'], 10, 2);

        // Segments
        (new HostsSegment())->init();
    }

    protected function taxonomyEntityMetaKey(): string
    {
        return 'daytidy_hosts';
    }

    protected function taxonomyEntityClass(): string
    {
        return HostEntity::class;
    }

    /**
     * Save host data of offering
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Store Host Values
        (new MetaboxFormHandler(Host::TAX, $this->taxonomyEntityMetaKey()))->save($entity, $data);
    }
}
