<?php defined('ABSPATH') || exit; ?>

@php
    $available_terms = get_terms([
        'taxonomy' => $taxonomy->TAX,
        'hide_empty' => false,
        'number' => 1,
        'fields' => 'ids',
    ]);
    $has_available_terms = !is_wp_error($available_terms) && count($available_terms) > 0;
    $is_presenter = $taxonomy->TAX === 'daytidy-offering-presenter';
    $values = array_values(array_filter($values, static function (array $term): bool {
        return isset($term['id']) && term_exists((int) $term['id']) !== null;
    }));
    $has_selected_terms = count($values) > 0;
    $plural_label = wp_strip_all_tags($taxonomy->plural());
    $plural_label_lower = function_exists('mb_strtolower') ? mb_strtolower($plural_label, 'UTF-8') : strtolower($plural_label);
    // translators: %s is the lowercase plural taxonomy label, such as hosts or categories.
    $empty_selected_message = sprintf(__('No %s have been selected yet.', 'daytidy'), $plural_label_lower);
    $empty_state_message = $has_available_terms ? $empty_selected_message : sprintf(
        // translators: %s is the lowercase plural taxonomy label, such as hosts or categories.
        __('No %s are available yet. Click Add New to create one.', 'daytidy'),
        $plural_label_lower
    );

@endphp

<div
    class="daytidy-taxonomy-pool {{ isset($heading) ? 'daytidy-taxonomy-pool-editor' : '' }} {{ $is_presenter ? 'daytidy-taxonomy-pool-presenter' : '' }} {{ !$has_available_terms ? 'daytidy-taxonomy-pool-empty' : '' }} {{ $has_available_terms && !$has_selected_terms ? 'daytidy-taxonomy-pool-no-selection' : '' }}"
    data-taxonomy="{{ $taxonomy->TAX }}"
    data-target="{{ $taxonomy->TAX }}-pool"
    data-text-primary="{{ esc_attr__('Make it primary', 'daytidy') }}"
    data-action="daytidy-taxonomy-pool"
    data-message=".daytidy-taxonomy-pool-message"
    data-success-message=".daytidy-taxonomy-pool-success-message"
    data-field-name="daytidy[{{ $taxonomy->TAX }}]"
    data-empty-selected-message="{{ esc_attr($empty_selected_message) }}"
    data-empty-message="{{ esc_attr($has_available_terms ? $empty_selected_message : '') }}"
>
    <input type="hidden" name="daytidy[{{ $taxonomy->TAX }}][__present]" value="1">
    @if (isset($heading))
        <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-taxonomy-pool-heading">{{ $heading }}</h3>
            @if (!empty($description))
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div class="daytidy-row daytidy-taxonomy-pool-controls">
        <div class="daytidy-col-6 daytidy-taxonomy-pool-dropdown-wrapper {{ $has_available_terms ? '' : 'daytidy-is-hidden' }}">
            <span class="daytidy-decorated-select">
                {!! \DayTidy\Forms\Fields\Taxonomy::html([
                    'for' => $taxonomy->TAX.'-add-dropdown',
                    'title' => $taxonomy->plural(),
                    'taxonomy' => $taxonomy->TAX,
                    'class' => 'wui-select daytidy-select',
                ]) !!}
                <span class="daytidy-decorated-select__indicator" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span></span>
            </span>
        </div>
        <div class="daytidy-col-2 daytidy-text-start daytidy-taxonomy-pool-select-wrapper {{ $has_available_terms ? '' : 'daytidy-is-hidden' }}">
            {!! \DayTidy\Forms\Tags\Button::html([
                'id' => $taxonomy->TAX.'-select-button',
                'label' => esc_html__('Select', 'daytidy'),
                'class' => 'wui-button daytidy-primary-button daytidy-taxonomy-pool-select-button'
            ]) !!}
        </div>
        <div class="daytidy-col-4 daytidy-text-end">
            {!! \DayTidy\Forms\Tags\Button::html([
                'id' => $taxonomy->TAX.'-add-new-button',
                'label' => esc_html__('Add New', 'daytidy'),
                'class' => 'wui-button wui-button--secondary daytidy-taxonomy-pool-add-new-button'
            ]) !!}
        </div>
    </div>

    <div class="daytidy-taxonomy-pool-add-new-wrapper daytidy-is-hidden">
        <div class="daytidy-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
            <div class="daytidy-col-12">
                {!! \DayTidy\Forms\Tags\Label::required([
                    'for' => $taxonomy->TAX.'-add-new-name',
                    'title' => esc_attr__('Name', 'daytidy'),
                    'class' => 'daytidy-field-label'
                ]) !!}
            </div>
            <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                {!! \DayTidy\Forms\Fields\Text::html([
                    'id' => $taxonomy->TAX.'-add-new-name',
                    'name' => 'daytidy_name',
                    'placeholder' => sprintf(esc_attr__('%s Name', 'daytidy'), $taxonomy->singular())
                ]) !!}
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Name is required', 'daytidy') }}</p>
            </div>
        </div>

        {!! $taxonomy->form()->generator(new \DayTidy\Forms\Generators\Simple())->display() !!}

        <div class="daytidy-row daytidy-taxonomy-pool-add-new-actions">
            <div class="daytidy-col-12 daytidy-text-end">
                {!! \DayTidy\Forms\Fields\Hidden::html([
                    'name' => 'daytidy_taxonomy',
                    'value' => $taxonomy->TAX
                ]) !!}
                {!! \DayTidy\Forms\Fields\Nonce::html([
                    'name' => '_daytidy_pool_nonce',
                    'action' => 'daytidy-taxonomy-pool'
                ]) !!}
                {!! \DayTidy\Forms\Tags\Button::html([
                    'id' => $taxonomy->TAX.'-add-new-cancel-button',
                    'label' => esc_html__('Cancel', 'daytidy'),
                    'class' => 'wui-button wui-button--secondary daytidy-taxonomy-pool-add-new-cancel-button'
                ]) !!}
                {!! \DayTidy\Forms\Tags\Button::html([
                    'id' => $taxonomy->TAX.'-add-new-submit-button',
                    'label' => esc_html__('Add', 'daytidy'),
                    'class' => 'wui-button daytidy-primary-button daytidy-taxonomy-pool-add-new-submit-button'
                ]) !!}
            </div>
        </div>
    </div>

    <div class="daytidy-row daytidy-taxonomy-pool-selected">
        <div class="daytidy-col-12 daytidy-taxonomy-pool-list-wrapper">
            @if (count($values))
                <ul class="daytidy-pool daytidy-taxonomy-pool-list" id="{{ $taxonomy->TAX }}-pool" data-empty-message="{{ esc_attr($has_available_terms ? $empty_selected_message : '') }}">
                    @foreach ($values as $term)
                        @continue(!term_exists((int) $term['id']))
                        <li data-id="{{ $term['id'] }}" class="{{ $term['primary'] ? 'daytidy-taxonomy-pool-item-primary' : '' }} daytidy-hover-able">
                            <div class="daytidy-row">
                                <div class="daytidy-col-9">
                                    <span class="daytidy-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--move"></span></span></span>
                                    {!! esc_html(get_term($term['id'])->name) !!}
                                </div>
                                <div class="daytidy-col-3 daytidy-text-end daytidy-need-hover">
                                    <input type="hidden" name="daytidy[{{ $taxonomy->TAX }}][{{ $term['id'] }}][id]" value="{!! esc_attr($term['id']) !!}">
                                    <input type="hidden" name="daytidy[{{ $taxonomy->TAX }}][{{ $term['id'] }}][primary]" value="{!! esc_attr($term['primary']) !!}">
                                    <button type="button" data-id="{{ $term['id'] }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-primary daytidy-taxonomy-pool-primary" title="{{ esc_attr__('Make it primary', 'daytidy') }}" aria-label="{{ esc_attr__('Make it primary', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--checkmark-circle" aria-hidden="true"></span></span></button>
                                    <button type="button" data-id="{{ $term['id'] }}" class="wui-button--tertiary wui-button wui-button--icon daytidy-pool-trash daytidy-taxonomy-pool-trash" title="{{ esc_attr__('Remove', 'daytidy') }}" aria-label="{{ esc_attr__('Remove', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <ul class="daytidy-pool daytidy-taxonomy-pool-list" id="{{ $taxonomy->TAX }}-pool" data-empty-message="{{ esc_attr($has_available_terms ? $empty_selected_message : '') }}"></ul>
            @endif
        </div>
    </div>
    <div class="daytidy-taxonomy-pool-empty-state-wrapper {{ $has_selected_terms ? 'daytidy-is-hidden' : '' }}">
        {!! \DayTidy\EmptyState::info(esc_html($empty_state_message), ['class' => 'daytidy-taxonomy-pool-empty-state']) !!}
    </div>
    <div class="daytidy-taxonomy-pool-success-message"></div>
    <div class="daytidy-taxonomy-pool-message"></div>
</div>
