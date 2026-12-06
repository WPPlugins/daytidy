<?php
namespace DayTidy\Modules\Integrations\BlockEditor;

use DayTidy\Modules\Base;
use DayTidy\Widgets\OfferingDiscovery;
use DayTidy\Interfaces\Module as ModuleInterface;

class Module extends Base implements ModuleInterface
{
    public string $key = 'integrations/block_editor';
    public bool $default = false;

    public function name(): string
    {
        return esc_html__('Block Editor', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Simply enable WordPress block editor for offerings.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'integrations',
            'name' => esc_html__('Integrations', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Activate the Block Editor
        add_filter('DayTidy/F__DayTidy/Posts/Offering__args/args', [$this, 'activate']);
        (new OfferingRevision())->init();
    }

    /**
     * Activate the Block Editor
     *
     * @param mixed[] $args
     * @return mixed[]
     */
    public function activate(array $args): array
    {
        // Activate the Block Editor
        $args['show_in_rest'] = true;
        if (($args['rest_controller_class'] ?? '') === OfferingDiscovery::class) unset($args['rest_controller_class']);

        return $args;
    }
}
