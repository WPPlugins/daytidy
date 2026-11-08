<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\Posts\Offering;
use DayTidy\SingleOffering\Context;
use WP_Taxonomy;
use WP_Term;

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

        $items = [];
        $taxonomies = get_object_taxonomies(Offering::PT, 'objects');

        foreach ($taxonomies as $taxonomy)
        {
            if (!$taxonomy instanceof WP_Taxonomy || !$taxonomy->public) continue;

            $terms = get_the_terms($context->offeringId(), $taxonomy->name);
            if (!is_array($terms)) continue;

            $term_names = [];
            foreach ($terms as $term)
            {
                if (!$term instanceof WP_Term) continue;

                $term_names[] = $term->name;
            }

            if (!$term_names) continue;

            $items[] = sprintf(
                '<li class="daytidy-single-offering-taxonomy"><span class="daytidy-single-offering-taxonomy-label">%s:</span><span class="daytidy-single-offering-taxonomy-name">%s</span></li>',
                esc_html($taxonomy->labels->singular_name),
                esc_html(implode(', ', $term_names))
            );
        }

        if (!count($items)) return '';

        return $this->wrap(
            '<ul class="daytidy-single-offering-taxonomies">' . implode('', $items) . '</ul>',
            '',
            $settings
        );
    }
}
