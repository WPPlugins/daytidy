<?php
namespace DayTidy\Modules\Offering\InfoLink;

use DayTidy\Kses;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\InfoLink\Handlers\Metabox;
use DayTidy\Segments\Offering\InfoLink as InfoLinkSegment;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/info_link';

    public function name(): string
    {
        return esc_html__('Information Link', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Add a more information link or button to offerings.', 'daytidy');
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

        // Store Info Link
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 20, 2);

        // Enable Settings Tab
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', '__return_true');

        // Segments
        (new InfoLinkSegment())->init();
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
     * Save info link of offering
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
