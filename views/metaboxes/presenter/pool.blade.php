<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-presenter">
    {!! $metabox->taxonomyPool([
        'heading' => esc_html__('Offering Presenter', 'daytidy'),
        'description' => esc_html__('Select the presenters for this offering.', 'daytidy'),
        'taxonomy' => new \DayTidyPro\Taxonomies\Offering\Presenter(),
        'offering_id' => $post_id,
        'data' => $data,
        'values' => $presenters,
    ]) !!}
</div>
