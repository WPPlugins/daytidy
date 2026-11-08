<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-offering-data" data-offering-id="{{ $post_id }}">
    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Offering Data', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Enter the details used to describe and organize this offering.', 'daytidy') }}</p>
    </div>

    {!! (new \DayTidy\Forms\Builder())->build([
        'name' => $name,
        'id' => $id,
        'fields' => $fields,
        'values' => $values,
        'errors' => $errors,
        'class' => 'daytidy-offering-data-form',
        'validate_visible_required' => true,
    ]) !!}
</div>
