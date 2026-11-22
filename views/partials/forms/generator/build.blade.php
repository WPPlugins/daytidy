<?php defined('ABSPATH') || exit; ?>

@php
    $fields = \DayTidy\Forms\CustomFields::normalize($fields ?? []);
    $values = $values ?? [];
    $errors = $errors ?? [];
    $native_date_fields = !empty($native_date_fields);
@endphp

<div class="daytidy-generated-form {{ $class ?? '' }} {{ \DayTidy\Html::get_daytidy_class('generated-form') }}" id="{{ $id }}" data-name="{{ $name }}" data-daytidy-validate-visible-required="{{ !empty($validate_visible_required) ? 1 : 0 }}">
    @if (count($fields))
        <ul class="daytidy-generated-form-fields-wrapper daytidy-ul daytidy-form-stack" id="{{ $id }}-field-wrapper">
            @foreach ($fields as $field_id => $field)
            @php
                $condition = isset($field['condition']) && is_array($field['condition']) ? $field['condition'] : [];
                $is_visible = \DayTidy\Forms\CustomFields::isFieldVisible($field_id, $field, $fields, $values);
                $render_field = $field;
                if (!$is_visible) $render_field['required'] = 0;
                $render_field['attributes'] = \DayTidy\Forms\CustomFields::inputAttributes($render_field, (string) $field_id, (string) $name);
            @endphp
            <li
                class="daytidy-field-row daytidy-generated-form-field daytidy-generated-form-field-{{ $field['type'] ?? '' }} {{ \DayTidy\Html::get_daytidy_class(['fields-gap', 'generated-form-field']) }} {{ $errors && isset($errors[$field_id]) ? 'daytidy-has-errors' : '' }} {{ $is_visible ? '' : 'daytidy-is-hidden' }}"
                data-daytidy-field-id="{{ $field_id }}"
                data-daytidy-field-type="{{ $field['type'] ?? '' }}"
                data-daytidy-field-required="{{ isset($field['required']) && $field['required'] ? 1 : 0 }}"
                data-daytidy-condition-field="{{ $condition['field'] ?? '' }}"
                data-daytidy-condition-value="{{ $condition['value'] ?? '' }}"
                aria-hidden="{{ $is_visible ? 'false' : 'true' }}"
            >
                @if (!in_array($field['type'], [\DayTidy\Forms\Fields\Separator::TYPE, \DayTidy\Forms\Fields\Agreement::TYPE], true))
                    <div class="daytidy-field-label daytidy-generated-form-field-label {{ \DayTidy\Html::get_daytidy_class('generated-form-field-label') }}">{!! \DayTidy\Forms\Tags\Label::html([
                        'title' => $field['label'] ?? '',
                        'for' => $id.'-field-'.$field_id
                    ] + $field) !!}</div>
                @endif

                <div class="daytidy-field-control daytidy-generated-form-field-input {{ \DayTidy\Html::get_daytidy_class(['generated-form-field-input', 'fields-gap']) }}">
                    @if ($field['type'] === \DayTidy\Forms\Fields\Text::TYPE)
                        {!! \DayTidy\Forms\Fields\Text::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Number::TYPE)
                        {!! \DayTidy\Forms\Fields\Number::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Password::TYPE)
                        {!! \DayTidy\Forms\Fields\Password::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Url::TYPE)
                        {!! \DayTidy\Forms\Fields\Url::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Email::TYPE)
                        {!! \DayTidy\Forms\Fields\Email::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Tel::TYPE)
                        {!! \DayTidy\Forms\Fields\Tel::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Date::TYPE)
                        @if ($native_date_fields)
                            {!! \DayTidy\Form::input([
            'class' => \DayTidy\Html::is_admin_context() ? 'wui-input daytidy-input' : 'wui-input',
                                'id' => $id.'-field-'.$field_id,
                                'name' => $name.'['.$field_id.']',
                                'placeholder' => $field['label'] ?? '',
                                'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                            ] + $render_field, \DayTidy\Forms\Fields\Date::TYPE) !!}
                        @else
                            {!! \DayTidy\Forms\Fields\Date::html([
                                'id' => $id.'-field-'.$field_id,
                                'name' => $name.'['.$field_id.']',
                                'placeholder' => $field['label'] ?? '',
                                'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                            ] + $render_field) !!}
                        @endif
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Time::TYPE)
                        {!! \DayTidy\Forms\Fields\Time::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Select::TYPE)
                        {!! \DayTidy\Forms\Fields\Select::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'value' => $values && isset($values[$field_id]) ? (is_numeric($values[$field_id]) ? (int) $values[$field_id] : $values[$field_id]) : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Radio::TYPE)
                        {!! \DayTidy\Forms\Fields\Radio::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Textarea::TYPE)
                        {!! \DayTidy\Forms\Fields\Textarea::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Checkboxes::TYPE)
                        {!! \DayTidy\Forms\Fields\Checkboxes::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.'][]',
                            'placeholder' => $field['label'] ?? '',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : []
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\File::TYPE)
                        {!! \DayTidy\Forms\Fields\File::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'placeholder' => $field['label'] ?? '',
                            'value' => ''
                        ] + $render_field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Separator::TYPE)
                        {!! \DayTidy\Forms\Fields\Separator::html($field) !!}
                    @elseif ($field['type'] === \DayTidy\Forms\Fields\Agreement::TYPE)
                        {!! \DayTidy\Forms\Fields\Agreement::html([
                            'id' => $id.'-field-'.$field_id,
                            'name' => $name.'['.$field_id.']',
                            'value' => $values && isset($values[$field_id]) ? $values[$field_id] : null
                        ] + $render_field) !!}
                    @endif

                    @if ($errors && isset($errors[$field_id]['message']))
                        <div class="daytidy-input-error">{!! $errors[$field_id]['message'] !!}</div>
                    @endif

                    @php
                        do_action('DayTidy/A__views/partials/forms/generator/build__after_input', $field, $field_id, $id, $name, $values ?? []);
                    @endphp

                    @if (\Webilia\WP\Helpers\Arr::truthy($field, 'hint'))
                        <div class="daytidy-generated-form-field-hint {{ \DayTidy\Html::get_daytidy_class(['description--sm-relaxed', 'generated-form-field-hint']) }}">{{ $field['hint'] }}</div>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>
    @endif
</div>
