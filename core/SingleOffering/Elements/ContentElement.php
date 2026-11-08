<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;

class ContentElement extends AbstractElement
{
    public function __construct()
    {
        parent::__construct('content', esc_html__('Editor Content', 'daytidy'));
    }

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string
    {
        if (!$this->available()) return '';

        $content = apply_filters('the_content', $context->content());

        return $this->wrap($content, 'daytidy-rich-text', $settings);
    }
}
