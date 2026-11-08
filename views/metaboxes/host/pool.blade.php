<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-host">
    {!! $metabox->taxonomyPool([
        'heading' => esc_html__('Offering Host', 'daytidy'),
        'description' => esc_html__('Select the hosts assigned to this offering.', 'daytidy'),
        'taxonomy' => new \DayTidy\Taxonomies\Offering\Host(),
        'offering_id' => $post_id,
        'data' => $data,
        'values' => $hosts,
    ]) !!}
</div>
