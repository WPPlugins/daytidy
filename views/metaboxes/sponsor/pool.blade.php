<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-sponsor">
    {!! $metabox->taxonomyPool([
        'heading' => esc_html__('Offering Sponsors', 'daytidy'),
        'description' => esc_html__('Select the sponsors associated with this offering.', 'daytidy'),
        'taxonomy' => new \DayTidyPro\Taxonomies\Offering\Sponsor(),
        'offering_id' => $post_id,
        'data' => $data,
        'values' => $sponsors,
    ]) !!}
</div>
