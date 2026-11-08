<?php
namespace DayTidy\Taxonomy;

use DayTidy\Kses;
use DayTidy\Forms\Fields\Taxonomy as TaxonomyField;
use DayTidy\Taxonomy;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Initiable;
use WP_Post;

class Metabox implements Initiable
{
    const NONE = 'none';
    const DEFAULT = 'default';
    const CHECKBOX_HIERARCHICAL = 'hierarchical-checkbox';
    const CHECKBOX_FLAT = 'flat-checkbox';
    const READONLY_CHECKBOX = 'readonly-checkbox';
    const DROPDOWN = 'dropdown';
    const TAG = 'tag';

    public function init(): void
    {
        add_filter('DayTidy/F__DayTidy/Taxonomy__register/args', [$this, 'args'], 10, 2);
    }

    /**
     * @param mixed[] $args
     * @param Taxonomy $taxonomy
     * @return mixed[]
     */
    public function args(array $args, Taxonomy $taxonomy): array
    {
        // Disable metabox form
        if ($taxonomy->metabox === self::NONE) $args['meta_box_cb'] = false;
        // Display as default hierarchical checkboxes
        else if ($taxonomy->metabox === self::CHECKBOX_HIERARCHICAL) $args['meta_box_cb'] = 'post_categories_meta_box';
        // Display as default hierarchical checkboxes without an ability to select parent when adding new terms
        else if ($taxonomy->metabox === self::CHECKBOX_FLAT)
        {
            $args['meta_box_cb'] = 'post_categories_meta_box';
            add_filter('post_edit_category_parent_dropdown_args', function(array $params) use ($taxonomy)
            {
                if ($taxonomy->TAX === $params['taxonomy']) $params['echo'] = false;
                return $params;
            });
        }
        // Display as default hierarchical checkboxes without an ability to add new terms
        else if ($taxonomy->metabox === self::READONLY_CHECKBOX)
        {
            $args['meta_box_cb'] = 'post_categories_meta_box';
            $this->enqueueReadonlyAdderStyle($taxonomy);
            add_action('admin_footer', function() use($taxonomy)
            {
                echo '<span class="daytidy-readonly-taxonomy-data" data-daytidy-readonly-taxonomy="' . esc_attr($taxonomy->TAX) . '" hidden></span>';
            });
        }
        // Display as default simple dropdown
        else if ($taxonomy->metabox === self::DROPDOWN)
        {
            $args['meta_box_cb'] = function(WP_Post $post, $box) use($taxonomy)
            {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated taxonomy control.
                echo Kses::form($this->dropdown($post, $taxonomy, $box));
            };
        }
        // Display as default tag selection
        else if ($taxonomy->metabox === self::TAG) $args['meta_box_cb'] = 'post_tags_meta_box';

        return $args;
    }

    private function enqueueReadonlyAdderStyle(Taxonomy $taxonomy): void
    {
        add_action('admin_enqueue_scripts', function() use($taxonomy)
        {
            $taxonomy_key = sanitize_key($taxonomy->TAX);
            if ($taxonomy_key === '') return;

            wp_add_inline_style('daytidy-wp-backend', '#' . $taxonomy_key . '-adder{display:none;}');
        });
    }

    /**
     * @param WP_Post $post
     * @param Taxonomy $taxonomy
     * @param mixed[] $box
     * @return string
     */
    public function dropdown(WP_Post $post, Taxonomy $taxonomy, array $box = []): string
    {
        $terms = wp_get_post_terms($post->ID, $taxonomy->TAX);

        $current = null;
        if (Arr::filled($terms)) $current = $terms[0]->name;

        // translators: Placeholder values.
        echo '<p class="description">' . sprintf(esc_html__('Please select one %s', 'daytidy'), esc_html(strtolower($taxonomy->singular()))) . '</p>';

        $field = new TaxonomyField();
        return $field->html(array_merge([
            'show_empty' => true,
            'name_as_value' => true,
            'class' => 'widefat',
            'name' => 'tax_input['.esc_attr($taxonomy->TAX).'][]',
            'value' => $current,
        ], $box['args'] ?? []));
    }
}
