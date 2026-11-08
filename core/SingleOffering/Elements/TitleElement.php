<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;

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
        if (!$this->titleVisible($settings)) return '';

        $title = trim((string) ($settings['title'] ?? ''));
        if ($title === '') $title = get_the_title($context->offeringId());
        if (trim((string) $title) === '') return '';

        return sprintf(
            '<header class="daytidy-single-offering-element daytidy-single-offering-element-title"><h1 class="daytidy-single-offering-title daytidy-fe-heading-1">%s</h1></header>',
            esc_html($title)
        );
    }
}
