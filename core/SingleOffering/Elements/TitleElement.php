<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;
use DayTidy\Widgets\Presentation;

class TitleElement extends AbstractElement
{
    public function __construct()
    {
        parent::__construct('title', esc_html__('Title', 'daytidy'));
    }

    public function defaultTitleVisible(): bool
    {
        return true;
    }

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string
    {
        if (!$this->available()) return '';
        $title = Presentation::titleText($context->offeringId());
        $custom_title = $this->titleVisible($settings) && (!array_key_exists('enabled', $settings) || !empty($settings['enabled']))
            ? trim((string) ($settings['title'] ?? ''))
            : '';

        return sprintf(
            '<header class="daytidy-single-offering-element daytidy-single-offering-element-title"><h1 class="daytidy-single-offering-title daytidy-fe-heading-1">%s</h1>%s</header>',
            $title,
            $custom_title !== ''
                ? '<p class="daytidy-single-offering-custom-title daytidy-fe-body-md daytidy-text-content-muted">' . esc_html($custom_title) . '</p>'
                : ''
        );
    }
}
