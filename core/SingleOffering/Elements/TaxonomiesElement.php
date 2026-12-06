<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;
use DayTidy\Widgets\Presentation;

class TaxonomiesElement extends AbstractElement
{
    public function __construct()
    {
        parent::__construct('taxonomies', esc_html__('Taxonomies', 'daytidy'));
    }

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string
    {
        if (!$this->available()) return '';

        return $this->wrap(Presentation::taxonomyMarkup($context->offeringId()), '', $settings);
    }
}
