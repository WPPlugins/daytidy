<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-coupon-options" data-offering-id="{{ $post_id }}">

    <div class="daytidy-flex daytidy-flex-col daytidy-gap-4">
        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <label for="daytidy_limit" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Usage Limit', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Number::html([
                'name' => 'daytidy[limit]',
                'class' => 'widefat',
                'id' => 'daytidy_limit',
                'placeholder' => esc_attr__('e.g., 100', 'daytidy'),
                'value' => $coupon->meta_get('daytidy_limit', ''),
            ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('Defines the total number of times this coupon can be redeemed across all customers. Leave it empty for unlimited usage.', 'daytidy') }}</p>
        </div>
        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <label for="daytidy_period" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Period Limit (from and to)', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\DateTimeRange::html([
                'name' => 'daytidy[period]',
                'id' => 'daytidy_period',
                'default' => '',
                'placeholder' => esc_attr__('No limit', 'daytidy'),
                'value' => $coupon->meta_get('daytidy_period', ''),
            ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('Set the date range during which the coupon can be used. Outside this period, the coupon will not be valid. Leave empty for no time restriction.', 'daytidy') }}</p>
        </div>
    </div>

    @php(do_action('DayTidy/A__views/metaboxes/coupon/restrictions__default', $coupon, $post_id))

</div>
