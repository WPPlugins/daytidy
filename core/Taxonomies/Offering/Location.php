<?php
namespace DayTidy\Taxonomies\Offering;

use DayTidy\Forms\Fields\Image;
use DayTidy\Forms\Fields\Text;
use DayTidy\Forms\Fields\Url;
use DayTidy\Forms\Clients\Taxonomy as TaxonomyFormHandler;
use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Taxonomy\Metabox as TaxonomyMetabox;
use DayTidy\Posts\Offering;
use DayTidy\Taxonomy as BaseTaxonomy;

class Location extends BaseTaxonomy implements TaxonomyInterface
{
    const TAX = 'daytidy-offering-location';

    /**
     * Constructor
     */
    public function __construct()
    {
        // Form
        $form = new TaxonomyFormHandler('daytidy_address');

        parent::__construct([
            'TAX' => self::TAX,
            'PT' => Offering::PT,
            'metabox' => TaxonomyMetabox::NONE,
            'form' => $form
        ]);
    }

    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Location__args/args', [
            'label' => esc_html__('Locations', 'daytidy'),
            'labels' => $this->labels(
                esc_html__('Location', 'daytidy'),
                esc_html__('Locations', 'daytidy')
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_quick_edit' => false,
            'show_in_rest' => false,
            'hierarchical' => false,
            'has_archive' => false,
            'rewrite' => ['slug' => self::TAX],
        ]);
    }

    public function fields(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Location__fields/fields', [
            new Text([
                'label' => esc_html__('Address', 'daytidy'),
                'description' => esc_html__('Location Address', 'daytidy'),
                'placeholder' => esc_html__('The more accurate the address, the better...', 'daytidy'),
                'name' => 'daytidy_address',
                'id' => 'daytidy_address',
            ]),
            new Text([
                'label' => esc_html__('Latitude', 'daytidy'),
                'description' => esc_html__('Latitude', 'daytidy'),
                'placeholder' => esc_html__('An accurate geographic point is required for best functionality.', 'daytidy'),
                'name' => 'daytidy_latitude',
                'id' => 'daytidy_latitude',
            ]),
            new Text([
                'label' => esc_html__('Longitude', 'daytidy'),
                'description' => esc_html__('Longitude', 'daytidy'),
                'placeholder' => esc_html__('An accurate geographic point is required for best functionality.', 'daytidy'),
                'name' => 'daytidy_longitude',
                'id' => 'daytidy_longitude',
            ]),
            new Url([
                'label' => esc_html__('Website', 'daytidy'),
                'description' => esc_html__('Location Website URL with http:// or https://', 'daytidy'),
                'placeholder' => esc_html__('https://domain.com', 'daytidy'),
                'name' => 'daytidy_url',
                'id' => 'daytidy_url',
            ]),
            new Image([
                'label' => esc_html__('Featured Image', 'daytidy'),
                'description' => esc_html__('Optional location image', 'daytidy'),
                'name' => 'daytidy_featured_image',
                'id' => 'daytidy_featured_image_location',
                'sanitize' => 'sanitize_text_field'
            ])
        ]);
    }

    public function cols(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Location__cols/cols', [
            'cb' => [],
            'name' => [],
            'address' => [
                'label' => esc_html__('Address', 'daytidy'),
                'sortable' => 'daytidy_address',
                'content' => function(int $term_id)
                {
                    return get_term_meta($term_id, 'daytidy_address', true);
                }
            ],
            'slug' => [],
            'posts' => [],
        ]);
    }
}
