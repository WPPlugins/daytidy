<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-settings-wrap daytidy-mt-4">

    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('DayTidy Modules', 'daytidy') }}</h3>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Enable and configure the features your site needs.', 'daytidy') }}</p>
    </div>

    <div class="daytidy-modules-categories-wrapper">
        <div class="daytidy-row">
            <div class="daytidy-col-9">
                @if (count($categories))
                    <ul id="daytidy-modules-category" class="daytidy-list-filter daytidy-module-filter-buttons" data-target=".daytidy-modules-item" data-target-key="category" data-nonce="{{ wp_create_nonce('daytidy-save-module-category') }}">
                        <li id="daytidy-modules-category-all" data-term="" class="{{ $current == '' ? 'daytidy-selected' : '' }}" data-key="">
                            <button type="button" class="daytidy-focus-ring" aria-pressed="{{ $current == '' ? 'true' : 'false' }}">{{ __('All', 'daytidy') }}</button>
                        </li>
                        @foreach ($categories as $category)
                        <li data-term="{{ $category->key }}" class="{{ $current == $category->key ? 'daytidy-selected' : '' }}" data-key="{{ $category->key }}">
                            <button type="button" class="daytidy-focus-ring" aria-pressed="{{ $current == $category->key ? 'true' : 'false' }}">{{ $category->label }}</button>
                        </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="daytidy-col-3 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-module-search">{{ esc_html__('Search modules', 'daytidy') }}</label>
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" autofocus type="search" title="{!! esc_attr__('Search modules', 'daytidy') !!}" id="daytidy-module-search" placeholder="{!! esc_attr__('Search modules by name', 'daytidy') !!}">
            </div>
        </div>

        <form id="daytidy_settings_form" class="daytidy-simple-form daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('simple-form') }}" data-success-toast="true" data-error-toast="true" data-message=".daytidy-message" data-action="daytidy-save-modules">

            @if (count($modules))
                <div class="daytidy-modules-list">
                    @foreach ($modules as $module)
                    @php $is_category_hidden = $current !== '' && $current !== $module->cat('key'); @endphp
                    <div class="daytidy-modules-item {{ $is_category_hidden ? 'daytidy-is-hidden' : '' }}" data-category="{{ $module->cat('key') }}" data-name="{{ $module->name() }}" aria-hidden="{{ $is_category_hidden ? 'true' : 'false' }}">
                        {!! $module->switcher($config) !!}
                    </div>
                    @endforeach
                </div>
            @else
                {!! \DayTidy\EmptyState::warning(esc_html__('No modules found.', 'daytidy')) !!}
            @endif

            {!! \DayTidy\EmptyState::warning(esc_html__('No modules found. Please change or remove your search...', 'daytidy'), [
                'class' => 'daytidy-modules-not-found daytidy-is-hidden',
            ]) !!}
            <div class="daytidy-settings-save-row">
                {!! \DayTidy\Form::nonce('daytidy-save-modules') !!}
                {!! \DayTidy\Form::submit([
                    'label' => esc_html__('Save', 'daytidy'),
                    'id' => 'daytidy_settings_save_button',
                    'class' => 'wui-button daytidy-button daytidy-form-submit',
                ]) !!}
                <div class="daytidy-message"></div>
            </div>
        </form>
    </div>
</div>
