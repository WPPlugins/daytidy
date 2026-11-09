<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-notification-placeholder-wrapper">
    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-notification-placeholder-search">{{ esc_html__('Search placeholders', 'daytidy') }}</label>
        <input type="search"
           id="daytidy-notification-placeholder-search"
           class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat daytidy-notification-placeholder-search"
           placeholder="{!! esc_attr__('Search placeholders', 'daytidy') !!}">
    </div>

    <div class="daytidy-notification-placeholders daytidy-scrollable-content daytidy-scrollable-content-vertical {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-vertical'], 'admin') }}">
        @foreach ($placeholders as $group => $items)
            <div class="daytidy-notification-placeholder-group">
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--xs', 'admin') }}">{{ esc_html($group) }}</h4>
                <ul>
                    @foreach ($items as $key => $description)
                        <li class="daytidy-notification-placeholder-item">
                            {!! \DayTidy\Form::copyableCode([
                                'value' => '{' . $key . '}',
                            ]) !!}
                            <span class="{{ \DayTidy\Html::get_daytidy_class('description--xs', 'admin') }} daytidy-text-neutral-600">{{ esc_html($description) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    {!! \DayTidy\EmptyState::info(esc_html__('No placeholders found.', 'daytidy'), [
        'class' => 'daytidy-notification-placeholder-empty daytidy-is-hidden',
    ]) !!}
</div>
