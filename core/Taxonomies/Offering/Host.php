<?php
namespace DayTidy\Taxonomies\Offering;

use DayTidy\Forms\Fields\Email;
use DayTidy\Forms\Fields\Image;
use DayTidy\Forms\Fields\Tel;
use DayTidy\Forms\Clients\Taxonomy as TaxonomyFormHandler;
use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Taxonomy\Metabox as TaxonomyMetabox;
use DayTidy\Posts\Offering;
use DayTidy\Taxonomy as BaseTaxonomy;

class Host extends BaseTaxonomy implements TaxonomyInterface
{
    const TAX = 'daytidy-offering-host';

    /**
     * Constructor
     */
    public function __construct()
    {
        // Form
        $form = new TaxonomyFormHandler('daytidy_tel');

        parent::__construct([
            'TAX' => self::TAX,
            'PT' => Offering::PT,
            'metabox' => TaxonomyMetabox::NONE,
            'form' => $form
        ]);
    }

    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Host__args/args', [
            'label' => esc_html__('Hosts', 'daytidy'),
            'labels' => $this->labels(
                esc_html__('Host', 'daytidy'),
                esc_html__('Hosts', 'daytidy')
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
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Host__fields/fields', [
            new Tel([
                'label' => esc_html__('Tel', 'daytidy'),
                'description' => esc_html__('Contact Phone', 'daytidy'),
                'name' => 'daytidy_tel',
                'id' => 'daytidy_tel',
            ]),
            new Email([
                'label' => esc_html__('Email', 'daytidy'),
                'description' => esc_html__('Contact Email', 'daytidy'),
                'name' => 'daytidy_email',
                'id' => 'daytidy_email',
            ]),
            new Image([
                'label' => esc_html__('Featured Image', 'daytidy'),
                'description' => esc_html__('Optional host image', 'daytidy'),
                'name' => 'daytidy_featured_image',
                'id' => 'daytidy_featured_image_host',
                'sanitize' => 'sanitize_text_field'
            ])
        ]);
    }

    public function cols(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Host__cols/cols', [
            'cb' => [],
            'name' => [],
            'tel' => [
                'label' => esc_html__('Tel', 'daytidy'),
                'sortable' => 'daytidy_tel',
                'content' => function(int $term_id)
                {
                    return get_term_meta($term_id, 'daytidy_tel', true);
                }
            ],
            'email' => [
                'label' => esc_html__('Email', 'daytidy'),
                'sortable' => 'daytidy_email',
                'content' => function(int $term_id)
                {
                    return get_term_meta($term_id, 'daytidy_email', true);
                }
            ],
            'posts' => [],
        ]);
    }
}
