<?php
namespace DayTidy\Taxonomies\Offering;

use DayTidy\Forms\Clients\Taxonomy as TaxonomyFormHandler;
use DayTidy\Interfaces\Taxonomy as TaxonomyInterface;
use DayTidy\Posts\Offering;
use DayTidy\Taxonomy as BaseTaxonomy;

class Tag extends BaseTaxonomy implements TaxonomyInterface
{
    const TAX = 'daytidy-offering-tag';

    /**
     * Constructor
     */
    public function __construct()
    {
        // Form
        $form = new TaxonomyFormHandler();

        parent::__construct([
            'TAX' => self::TAX,
            'PT' => Offering::PT,
            'form' => $form
        ]);
    }

    public function args(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Tag__args/args', [
            'label' => esc_html__('Tags', 'daytidy'),
            'labels' => $this->labels(
                esc_html__('Tag', 'daytidy'),
                esc_html__('Tags', 'daytidy')
            ),
            'public' => true,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => false,
            'has_archive' => true,
            'rewrite' => ['slug' => self::TAX],
        ]);
    }

    public function fields(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Tag__fields/fields', []);
    }

    public function cols(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Taxonomies/Offering/Tag__cols/cols', []);
    }
}
