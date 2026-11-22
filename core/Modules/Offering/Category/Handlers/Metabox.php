<?php
namespace DayTidy\Modules\Offering\Category\Handlers;

use DayTidy\Forms\Clients\Metabox as MetaboxFormHandler;
use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Taxonomies\Offering\Category;
use Webilia\WP\Interfaces\Entity;
use WP_Term;
use DayTidy\Modules\Offering\Core\Handlers\TaxonomyPoolMetabox;

class Metabox extends MetaboxFormHandler implements FormInterface
{
    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool
    {
        $tax_input = $values['tax_input'] ?? [];
        // Partial saves must preserve assignments; an explicit empty input clears them.
        if (!is_array($tax_input) || !array_key_exists(Category::TAX, $tax_input)) return true;
        $selection = is_array($tax_input[Category::TAX]) ? $tax_input[Category::TAX] : [];
        $primary = 0;
        foreach ($selection as $value)
        {
            if (!is_scalar($value) || (string) $value === '0' || (string) $value === '') continue;
            $value = sanitize_text_field(wp_unslash((string) $value));
            $term = get_term_by(ctype_digit($value) ? 'id' : 'name', ctype_digit($value) ? absint($value) : $value, Category::TAX);
            if ($term instanceof WP_Term) { $primary = (int) $term->term_id;
break; }
        }

        return (new TaxonomyPoolMetabox(Category::TAX, 'daytidy_categories'))
            ->save($entity, [Category::TAX => $primary ? [$primary => ['id' => $primary, 'primary' => 1]] : []]);
    }
}
