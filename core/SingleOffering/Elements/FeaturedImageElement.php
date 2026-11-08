<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\SingleOffering\Context;

class FeaturedImageElement extends AbstractElement
{
    public function __construct()
    {
        parent::__construct('featured_image', esc_html__('Featured Image', 'daytidy'));
    }

    /**
     * @param mixed[] $settings
     */
    public function render(Context $context, array $settings = []): string
    {
        if (!$this->available() || !has_post_thumbnail($context->offeringId())) return '';

        $image = get_the_post_thumbnail($context->offeringId(), 'large', [
            'class' => 'daytidy-single-offering-image',
        ]);

        if (trim((string) $image) === '') return '';

        return $this->wrap(
            '<figure class="daytidy-single-offering-featured-image-frame">' . $image . '</figure>',
            '',
            $settings
        );
    }
}
