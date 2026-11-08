<?php
namespace DayTidy\Modules\Offering\Agenda;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Core\Metaboxes\Details;
use DayTidy\Modules\Offering\Agenda\Handlers\Metabox as MetaboxFormHandler;
use DayTidy\Modules\Offering\Agenda\Metaboxes\Agenda;
use Webilia\WP\Interfaces\Entity\Post;
use \DayTidy\Segments\Offering\Agenda as AgendaSegment;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/agenda';

    public function name(): string
    {
        return esc_html__('Offering Agenda', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Specify descriptive agenda rows for offerings.', 'daytidy');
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
        // Add Agenda Metabox
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Details__tabs/tabs', [$this, 'metabox'], 10, 2);

        // Store Offering Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 10, 2);

        // Segments
        (new AgendaSegment())->init();
    }

    /**
     * Add category pool metabox
     *
     * @param mixed[] $tabs
     * @param Details $metabox
     * @return mixed[]
     */
    public function metabox(array $tabs, Details $metabox): array
    {
        $agenda = new Agenda($metabox->post_type);

        // Agenda Metabox
        $tabs['tabs'][] = [
            'key' => 'agenda',
            'label' => esc_html__('Agenda', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--list-view',
            'callback' => [$agenda, 'output']
        ];

        return $tabs;
    }

    /**
     * Save agenda data
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Store Agenda Values
        (new MetaboxFormHandler())->save($entity, $data);
    }
}
