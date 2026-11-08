<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-host">
    {!! $metabox->taxonomyPool([
        'heading' => esc_html__('Offering Category', 'daytidy'),
        'description' => esc_html__('Choose the categories that help visitors find this offering.', 'daytidy'),
        'taxonomy' => new \DayTidy\Taxonomies\Offering\Category(),
        'offering_id' => $post_id,
        'data' => $data,
        'values' => $categories,
    ]) !!}
</div>
