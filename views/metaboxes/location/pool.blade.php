<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-host">
    {!! $metabox->taxonomyPool([
        'heading' => esc_html__('Offering Location', 'daytidy'),
        'description' => esc_html__('Select the locations where this offering takes place.', 'daytidy'),
        'taxonomy' => new \DayTidy\Taxonomies\Offering\Location(),
        'offering_id' => $post_id,
        'data' => $data,
        'values' => $locations,
    ]) !!}
</div>
