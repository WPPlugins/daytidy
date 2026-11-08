<?php
namespace DayTidy\Modules\Offering\Host\Metaboxes;

use DayTidy\Modules\Offering\Core\Metaboxes\TaxonomyPool;
use Webilia\WP\Interfaces\PostType;

class Pool extends TaxonomyPool
{
    public function __construct(PostType $post_type)
    {
        parent::__construct($post_type, [
            'id' => 'daytidy_metabox_offering_host',
            'title' => esc_html__('Offering Host', 'daytidy'),
            'view' => 'metaboxes.host.pool',
            'meta_key' => 'daytidy_hosts',
            'value_key' => 'hosts',
        ]);
    }
}
