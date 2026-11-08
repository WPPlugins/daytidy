<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-offering-settings" data-offering-id="{{ $post_id }}">

    <div class="wui-stack daytidy-stack-md">
        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ is_admin() ? esc_html__('Offering Settings', 'daytidy') : esc_html__('Offering Visibility', 'daytidy') }}</h3>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Control how this offering is displayed and managed.', 'daytidy') }}</p>
        </div>

        @php
            $public = \DayTidy\Modules\Offering\Core\OfferingVisibility::value((int) $post_id);

            echo (new \DayTidy\Forms\Clients\Metabox([
                new \DayTidy\Forms\Fields\Dropdown([
                    'label' => esc_html__('View Visibility', 'daytidy'),
                    'description' => esc_html__('Hidden offerings are excluded from DayTidy views and shortcodes, but their offering pages remain accessible.', 'daytidy'),
                    'name' => 'daytidy[public]',
                    'id' => 'daytidy-offering-view-visibility',
                    'options' => [
                        1 => esc_html__('Show in Views', 'daytidy'),
                        0 => esc_html__('Hide from Views', 'daytidy'),
                    ],
                    'value' => $public,
                ]),
            ]))->display();
        @endphp
    </div>

    @php(do_action('DayTidy/A__views/metaboxes/offering/settings__default', $data, $post_id))

</div>
