<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-coupon-options" data-offering-id="{{ $post_id }}">

    <div class="daytidy-flex daytidy-flex-col daytidy-gap-4">
        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <label for="daytidy_discount" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Discount (%)', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Number::html([
                'name' => 'daytidy[discount]',
                'class' => 'widefat',
                'id' => 'daytidy_discount',
                'placeholder' => esc_attr__('e.g., 15, 24.99', 'daytidy'),
                'value' => $coupon->meta_get('daytidy_discount', 0),
                'attributes' => [
                    'min' => 0,
                    'max' => 100,
                    'step' => 0.01,
                ]
            ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('This is a percentage-based discount. Enter a value like 15 to apply a 15% reduction to the option price. Leave empty if not applicable.', 'daytidy') }}</p>
        </div>
        <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
            <label for="daytidy_deduction" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Deduction ($)', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Number::html([
                'name' => 'daytidy[deduction]',
                'class' => 'widefat',
                'id' => 'daytidy_deduction',
                'placeholder' => esc_attr__('e.g., 10, 49.99', 'daytidy'),
                'value' => $coupon->meta_get('daytidy_deduction', 0),
                'attributes' => [
                    'min' => 0,
                    'step' => 0.01,
                ]
            ]) !!}
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ esc_html__('This is a fixed dollar amount that will be subtracted from the price. For example, entering 20 will deduct $20 from the final amount. Leave empty if not applicable.', 'daytidy') }}</p>
        </div>
        <div class="daytidy-flex daytidy-flex-col daytidy-gap-2">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Formula', 'daytidy') }}</h3>
            <p class="description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-content-muted">{{ esc_html__('If you enter both a percentage discount and a fixed deduction, they will be applied in this order: final price = option price - discount (%) - deduction ($).', 'daytidy') }}</p>
        </div>
    </div>

    @php(wp_nonce_field(\DayTidy\Posts\Coupon::PT, \DayTidy\Posts\Coupon::NONCE))
    @php(do_action('DayTidy/A__views/metaboxes/coupon/discount__default', $coupon, $post_id))

</div>
