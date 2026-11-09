<?php defined('ABSPATH') || exit; ?>

@php
    $is_system = isset($field['system']) && trim((string) $field['system']);
    $condition = isset($field['condition']) && is_array($field['condition']) ? $field['condition'] : [];
    $is_conditional = isset($condition['field'], $condition['value']) && trim((string) $condition['field']) !== '' && trim((string) $condition['value']) !== '';
@endphp

<li class="daytidy-form-builder-field daytidy-form-builder-type-{{ $field['type'] ?? ':t:' }} daytidy-hover-able {{ $is_system ? 'daytidy-form-builder-field-system' : '' }} {{ $is_conditional ? 'daytidy-form-builder-field-conditional' : '' }}" data-field-id="{{ $field_id }}">
    <div class="daytidy-row daytidy-form-builder-field-header">
        <div class="daytidy-col-9 daytidy-form-builder-field-title">
            <span class="daytidy-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--move"></span></span></span>
            <span class="daytidy-form-builder-field-heading">
                <span class="daytidy-form-builder-field-label-text">{{ $field['label'] ?? esc_html__('Field Name', 'daytidy') }}</span>
                <span class="required daytidy-form-builder-required-indicator {{ isset($field['required']) && $field['required'] ? '' : 'daytidy-is-hidden' }}">*</span>
                <span class="daytidy-muted">({{ $field['type'] ?? ':t:' }})</span>
                <span class="daytidy-form-builder-condition-indicator {{ $is_conditional ? '' : 'daytidy-is-hidden' }}" title="{{ esc_attr__('Conditional field', 'daytidy') }}">
                    <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--git-fork" aria-hidden="true"></span></span>
                    <span class="screen-reader-text">{{ esc_html__('Conditional field', 'daytidy') }}</span>
                </span>
            </span>
        </div>
        <div class="daytidy-col-3 daytidy-text-end daytidy-need-hover daytidy-form-builder-field-actions">
            <input type="hidden" name="{{ $name }}[{{ $field_id }}][type]" value="{!! esc_attr($field['type'] ?? ':t:') !!}">
            <input type="hidden" name="{{ $name }}[{{ $field_id }}][system]" value="{!! esc_attr($field['system'] ?? '') !!}">
            <button type="button" data-id="{{ $field_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-gear daytidy-form-builder-toggle-options" aria-label="{{ esc_attr__('Toggle field options', 'daytidy') }}" aria-controls="{{ $id }}-fields-{{ $field_id }}-options" aria-expanded="false"><span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></span></span></span></button>
            <button type="button" data-id="{{ $field_id }}" class="wui-button--icon wui-button--tertiary wui-button daytidy-pool-trash daytidy-form-builder-field-trash" aria-label="{{ esc_attr__('Remove field', 'daytidy') }}"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete" aria-hidden="true"></span></span></button>
        </div>
    </div>
    <div id="{{ $id }}-fields-{{ $field_id }}-options" class="daytidy-row daytidy-pool-options daytidy-is-hidden" aria-hidden="true">
        <div class="daytidy-col-12">
            <div class="daytidy-row daytidy-form-builder-setting-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fields-{{ $field_id }}-label" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Name', 'daytidy') }}</label>
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" id="{{ $id }}-fields-{{ $field_id }}-label" type="text" name="{{ $name }}[{{ $field_id }}][label]" value="{!! esc_attr($field['label'] ?? '') !!}">
                </div>
            </div>
            <div class="daytidy-row daytidy-form-builder-setting-row daytidy-f-ex-all daytidy-f-in-agreement">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fields-{{ $field_id }}-page" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Page', 'daytidy') }}</label>
                    {!! \DayTidy\Forms\Fields\Pages::html([
                        'label' => esc_html__('Agreement Page', 'daytidy'),
                        'name' => $name.'['.$field_id.'][page]',
                        'id' => $id.'-fields-'.$field_id.'-page',
                        'value' => isset($field['page']) ? (int) $field['page'] : 0,
                        'show_empty' => false,
                    ]) !!}
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('The %s placeholder will be replaced by the page title.', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-row daytidy-form-builder-setting-row daytidy-f-ex-separator">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fields-{{ $field_id }}-required" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Required', 'daytidy') }}</label>
                    {!! \DayTidy\Form::switcher([
                        'name' => $name.'['.$field_id.'][required]',
                        'id' => $id.'-fields-'.$field_id.'-required',
                        'value' => !empty($field['required']) ? 1 : 0,
                        'disabled' => (bool) $is_system,
                    ]) !!}
                </div>
            </div>
            <div class="daytidy-row daytidy-form-builder-setting-row daytidy-f-ex-all daytidy-f-in-agreement">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input type="hidden" name="{{ $name }}[{{ $field_id }}][checked]" value="0">
                    <label for="{{ $id }}-fields-{{ $field_id }}-checked" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Checked By Default', 'daytidy') }}</label>
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" id="{{ $id }}-fields-{{ $field_id }}-checked" type="checkbox" name="{{ $name }}[{{ $field_id }}][checked]" value="1" {{ isset($field['checked']) && $field['checked'] ? 'checked' : '' }}>
                </div>
            </div>
            <div class="daytidy-row daytidy-form-builder-setting-row">
                <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label for="{{ $id }}-fields-{{ $field_id }}-hint" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Hint', 'daytidy') }}</label>
                    <textarea class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea" id="{{ $id }}-fields-{{ $field_id }}-hint" type="text" name="{{ $name }}[{{ $field_id }}][hint]">{!! esc_textarea($field['hint'] ?? '') !!}</textarea>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} {{ esc_attr($description_class ?? '') }}">{{ esc_html__('This field can serve as a guide to instruct users on how to complete it.', 'daytidy') }}</p>
                </div>
            </div>
            @if (!$is_system)
                <div class="daytidy-row daytidy-form-builder-setting-row daytidy-f-ex-separator daytidy-form-builder-condition" data-condition-field="{{ $condition['field'] ?? '' }}" data-condition-value="{{ $condition['value'] ?? '' }}" data-available-message="{{ esc_attr__('To show this field only for a specific answer, select another field in the first list, then select its answer in the second. Choose Always display to show this field to everyone.', 'daytidy') }}" data-active-message="{{ esc_attr__('This field appears only when the selected answer is chosen in the other field. Choose Always display to remove this condition.', 'daytidy') }}" data-unavailable-message="{{ esc_attr__('Conditional display depends on another field. Add a Dropdown, Checkbox, Radio, or Agreement field to this form, then choose the answer that should show this field.', 'daytidy') }}" data-no-options-message="{{ esc_attr__('The selected field has no answers yet. Add an option to that field, then choose the answer that should show this field.', 'daytidy') }}">
                    <div class="daytidy-col-12 {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <label for="{{ $id }}-fields-{{ $field_id }}-condition-field" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Conditional Display', 'daytidy') }}</label>
                        <div class="daytidy-form-builder-condition-controls">
                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="{{ $id }}-fields-{{ $field_id }}-condition-field" name="{{ $name }}[{{ $field_id }}][condition][field]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-form-builder-condition-field" data-empty-label="{{ esc_attr__('Always display', 'daytidy') }}">
                                <option value="">{!! esc_html__('Always display', 'daytidy') !!}</option>
                            </select>
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="{{ $id }}-fields-{{ $field_id }}-condition-value">{{ esc_html__('Conditional value', 'daytidy') }}</label>
                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="{{ $id }}-fields-{{ $field_id }}-condition-value" name="{{ $name }}[{{ $field_id }}][condition][value]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select daytidy-form-builder-condition-value daytidy-is-hidden" data-empty-label="{{ esc_attr__('Select value', 'daytidy') }}">
                                <option value="">{!! esc_html__('Select value', 'daytidy') !!}</option>
                            </select>
                        </div>
                        {!! \Webilia\UI\Notice::render([
                            'tone' => 'info',
                            'message' => __('Conditional display depends on another field. Add a Dropdown, Checkbox, Radio, or Agreement field to this form, then choose the answer that should show this field.', 'daytidy'),
                            'class' => 'daytidy-form-builder-condition-feedback',
                        ]) !!}
                    </div>
                </div>
            @endif
            <div class="daytidy-f-ex-all daytidy-f-in-checkbox daytidy-f-in-radio daytidy-f-in-select">
                <div class="daytidy-form-builder-field-options">
                    <div class="daytidy-row">
                        <div class="daytidy-col-12">
                            {!! \DayTidy\Forms\Tags\Button::html([
                                'label' => esc_html__('Add Option', 'daytidy'),
                                'class' => 'wui-button wui-button--secondary daytidy-form-builder-option-button'
                            ]) !!}
                        </div>
                    </div>
                    @if (isset($field['options']) && count($field['options']))
                        <div class="daytidy-form-builder-field-options-list" data-field-id="{{ $field_id }}" data-next-option="{{ count($field['options']) }}">
                            @foreach ($field['options'] as $option_id => $option)
                                @include('partials.forms.builder.option', [
                                    'field_id' => $field_id,
                                    'option_id' => $option_id,
                                    'option' => $option,
                                    'name' => $name
                                ])
                            @endforeach
                        </div>
                    @else
                        <div class="daytidy-form-builder-field-options-list" data-field-id="{{ $field_id }}" data-next-option="0"></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</li>
