<?php
namespace DayTidy\Modules\Offering\Category\Handlers;

use DayTidy\Forms\Clients\Metabox as MetaboxFormHandler;
use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Taxonomies\Offering\Category;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;
use WP_Term;

class Metabox extends MetaboxFormHandler implements FormInterface
{
    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool
    {
        $tax_input = Arr::ternary($values, 'tax_input', []);
        if (Arr::not($tax_input)) $tax_input = [];

        $category = Arr::ternary($tax_input, Category::TAX, []);
        $first_category = is_array($category) ? ($category[0] ?? '') : '';
        $first_category = is_scalar($first_category)
            ? sanitize_text_field(wp_unslash((string) $first_category))
            : '';

        $term = false;
        if ($first_category !== '')
        {
            // By Category ID
            if (ctype_digit($first_category)) $term = get_term_by('id', absint($first_category), Category::TAX);
            // By Category Name
            else $term = get_term_by('name', $first_category, Category::TAX);
        }

        $primary = $term instanceof WP_Term ? $term->term_id : 0;

        // Meta Handler
        $entity->meta_store([
            'daytidy_'.Category::TAX => $primary,
            'daytidy_categories' => [
                $primary => [
                    'id' => $primary,
                    'primary' => 1,
                ]
            ]
        ]);

        return true;
    }
}
