<?php
namespace DayTidy\Taxonomies\Offering;

use DayTidy\Forms\Fields\Color;
use DayTidy\Forms\Clients\Taxonomy as TaxonomyFormHandler;
use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Posts\Offering;
use DayTidy\Taxonomy as BaseTaxonomy;
use DayTidy\Taxonomy\Metabox;

class Category extends BaseTaxonomy implements TaxonomyInterface
{
    const TAX = 'daytidy-offering-category';

    /**
     * Constructor
     */
    public function __construct()
    {
        // Form
        $form = new TaxonomyFormHandler('daytidy_color');

        parent::__construct([
            'TAX' => self::TAX,
            'PT' => Offering::PT,
            'metabox' => Metabox::DROPDOWN,
            'form' => $form
        ]);
    }

    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Category__args/args', [
            'label' => esc_html__('Categories', 'daytidy'),
            'labels' => $this->labels(
                esc_html__('Category', 'daytidy'),
                esc_html__('Categories', 'daytidy')
            ),
            'public' => true,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'has_archive' => true,
            'rewrite' => ['slug' => self::TAX],
        ]);
    }

    public function fields(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Category__fields/fields', [
            new Color([
                'label' => esc_html__('Color', 'daytidy'),
                'description' => esc_html__("It's offerings' featured color.", 'daytidy'),
                'name' => 'daytidy_color',
                'id' => 'daytidy_color',
                'class' => 'daytidy-colorpicker',
                'default' => '#1d7ed3',
            ])
        ]);
    }

    public function cols(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Category__cols/cols', [
            'cb' => [],
            'name' => [],
            'color' => [
                'label' => esc_html__('Color', 'daytidy'),
                'content' => function(int $term_id)
                {
                    $color = get_term_meta($term_id, 'daytidy_color', true);
                    return '<div style="background-color: '.esc_attr($color).'" class="daytidy-rounded daytidy-width-80 daytidy-height-20"></div>';
                }
            ],
            'slug' => [],
            'posts' => [],
        ]);
    }
}
