<?php defined('ABSPATH') || exit; ?>

@php
    $fields = \DayTidy\Forms\CustomFields::normalize($fields ?? []);
    $next_field = $fields ? max(array_keys($fields)) + 1 : 0;
    $fields = \DayTidy\Options\BookingForm::activeFields($fields);
@endphp

<div
    class="wui daytidy-ui daytidy-builder daytidy-form-builder"
    id="{{ $id }}"
    data-name="{{ $name }}"
    data-next-field="{{ $next_field }}"
>
    <div class="daytidy-row daytidy-builder-toolbar">
        <div class="daytidy-col-2 daytidy-form-builder-dropdown-wrapper">
            {!! \DayTidy\Forms\Fields\Select::html([
                'for' => $id.'-add-dropdown',
                'class' => 'daytidy-form-builder-field-dropdown',
                'options' => \DayTidy\Data\Form::builderFields(),
            ]) !!}
        </div>
        <div class="daytidy-col-2 daytidy-text-start">
            {!! \DayTidy\Forms\Tags\Button::html([
                'id' => $id.'-add-button',
                'label' => esc_html__('Add', 'daytidy'),
                'class' => 'wui-button daytidy-form-builder-add-button'
            ]) !!}
        </div>
    </div>

    <div class="daytidy-row daytidy-form-one-and-half-space">
        <div class="daytidy-col-12">
            @if (count($fields))
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-form-builder">
                    @foreach ($fields as $field_id => $field)
                        @include('partials.forms.builder.field', [
                            'field_id' => $field_id,
                            'type' => $field['type'] ?? 'text',
                            'field' => $field,
                            'name' => $name,
                            'description_class' => $description_class ?? ''
                        ])
                    @endforeach
                </ul>
            @else
                <ul class="daytidy-pool daytidy-builder-pool" id="{{ $id }}-form-builder"></ul>
            @endif
        </div>
    </div>

    <template class="daytidy-form-builder-field-template">
        @include('partials.forms.builder.field', [
            'field_id' => ':d:',
            'type' => 'none',
            'field' => [],
            'name' => $name,
            'description_class' => $description_class ?? ''
        ])
    </template>

    <template class="daytidy-form-builder-option-template">
        @include('partials.forms.builder.option', [
            'field_id' => ':d:',
            'option_id' => ':o:',
            'option' => '',
            'name' => $name
        ])
    </template>
</div>
