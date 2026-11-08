<?php
namespace DayTidy\Modules\Offering\Cost;

use DayTidy\Kses;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Cost\Handlers\Metabox;
use Webilia\WP\Interfaces\Entity\Post;
use DayTidy\Segments\Offering\Cost as CostSegment;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/cost';

    public function name(): string
    {
        return esc_html__('Offering Cost', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Set and display cost of the offering.', 'daytidy');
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
        // Metabox Form
        add_action('DayTidy/A__views/metaboxes/offering/settings__default', [$this, 'metabox']);

        // Store Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 20, 2);

        // Enable Settings Tab
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', '__return_true');

        // Segments
        (new CostSegment())->init();
    }

    /**
     * Display metabox
     *
     * @param mixed[] $data
     * @return void
     */
    public function metabox(array $data): void
    {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated metabox markup.
        echo Kses::form((new Metabox($data))->display());
    }

    /**
     * Save Data
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        (new Metabox($data))->save($entity, $data);
    }
}
