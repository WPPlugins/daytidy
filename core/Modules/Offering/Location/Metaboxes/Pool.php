<?php
namespace DayTidy\Modules\Offering\Location\Metaboxes;

use DayTidy\Modules\Offering\Core\Metaboxes\TaxonomyPool;
use Webilia\WP\Interfaces\PostType;

class Pool extends TaxonomyPool
{
    public function __construct(PostType $post_type)
    {
        parent::__construct($post_type, [
            'id' => 'daytidy_metabox_offering_location',
            'title' => esc_html__('Offering Location', 'daytidy'),
            'view' => 'metaboxes.location.pool',
            'meta_key' => 'daytidy_locations',
            'value_key' => 'locations',
        ]);
    }
}
