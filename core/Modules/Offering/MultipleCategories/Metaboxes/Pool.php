<?php
namespace DayTidy\Modules\Offering\MultipleCategories\Metaboxes;

use DayTidy\Modules\Offering\Core\Metaboxes\TaxonomyPool;
use DayTidy\Taxonomies\Offering\Category;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\PostType;

class Pool extends TaxonomyPool
{
    public function __construct(PostType $post_type)
    {
        parent::__construct($post_type, [
            'id' => 'daytidy_metabox_offering_category',
            'title' => esc_html__('Offering Category', 'daytidy'),
            'view' => 'metaboxes.category.pool',
            'meta_key' => 'daytidy_categories',
            'value_key' => 'categories',
        ]);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    protected function values(array $data): array
    {
        $categories = Arr::ternary($data, 'daytidy_categories', []);
        $primary = Arr::ternary($data, 'daytidy_'.Category::TAX, 0);

        if (Arr::empty($categories) and $primary)
        {
            $categories[$primary] = [
                'id' => $primary,
                'primary' => 1
            ];
        }

        return $categories;
    }
}
