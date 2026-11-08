<?php
namespace DayTidy\Taxonomies\Offering;

use DayTidy\Forms\Clients\Taxonomy as TaxonomyFormHandler;
use DayTidy\Forms\Fields\Color;
use DayTidy\Forms\Fields\Select;
use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Posts\Offering;
use DayTidy\Taxonomy as BaseTaxonomy;
use DayTidy\Taxonomy\Metabox;

class Label extends BaseTaxonomy implements TaxonomyInterface
{
    const TAX = 'daytidy-offering-label';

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
            'metabox' => Metabox::READONLY_CHECKBOX,
            'form' => $form
        ]);
    }

    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Label__args/args', [
            'label' => esc_html__('Labels', 'daytidy'),
            'labels' => $this->labels(
                esc_html__('Label', 'daytidy'),
                esc_html__('Labels', 'daytidy')
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => false,
            'has_archive' => false,
            'rewrite' => ['slug' => self::TAX],
        ]);
    }

    public function fields(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Label__fields/fields', [
            new Color([
                'label' => esc_html__('Color', 'daytidy'),
                'description' => esc_html__('Label color', 'daytidy'),
                'name' => 'daytidy_color',
                'id' => 'daytidy_color',
                'class' => 'daytidy-colorpicker',
                'default' => '#dd3333',
            ]),
            new Select([
                'label' => esc_html__('Display as', 'daytidy'),
                'description' => esc_html__('Label display method', 'daytidy'),
                'name' => 'daytidy_method',
                'id' => 'daytidy_method',
                'class' => 'widefat',
                'default' => 'normal',
                'default_save' => 'normal',
                'options' => [
                    'normal' => esc_html__('Normal', 'daytidy'),
                    'featured' => esc_html__('Featured', 'daytidy'),
                    'canceled' => esc_html__('Canceled', 'daytidy'),
                ],
                'sanitize' => 'sanitize_text_field'
            ]),
        ]);
    }

    public function cols(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Label__cols/cols', [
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
