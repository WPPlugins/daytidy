<?php defined('ABSPATH') || exit; ?>

@php($resource_group_id = wp_unique_id('daytidy-resource-choice-'))
<fieldset class="daytidy-resource-choice-field" @if (!empty($resource_hide_legend)) aria-label="{{ $resource_legend }}" @endif>
    @if (empty($resource_hide_legend))
        <legend class="{{ \DayTidy\Html::get_daytidy_class('fields-label', $resource_context) }}">{{ $resource_legend }}</legend>
    @endif
    @if (!empty($resource_status))
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', $resource_context) }}" role="status">{{ $resource_status }}</p>
    @endif
    <div class="daytidy-resource-choices">
        @foreach ($resource_choices as $resource_id => $resource_choice)
            <?php
                $resource_choice_id = $resource_group_id . '-' . $resource_id;
                $resource = $resource_choice instanceof \DayTidy\Resources\Resource ? $resource_choice : null;
                $resource_name = $resource ? $resource->name() : $resource_choice;
                $resource_image_id = $resource ? $resource->imageId() : null;
                $resource_image = $resource_image_id ? wp_get_attachment_image($resource_image_id, 'thumbnail', false, [
                    'class' => 'daytidy-resource-choice-image',
                    'alt' => '',
                ]) : '';
            ?>
            <label class="daytidy-choice-card" for="{{ $resource_choice_id }}">
                <input type="radio" id="{{ $resource_choice_id }}" name="{{ $resource_input_name ?: $resource_group_id }}" value="{{ $resource_id }}"
                    {{ (int) $selected_resource === (int) $resource_id ? 'checked' : '' }}
                    @if (!empty($resource_required)) required @endif
                    @if (($resource_marker ?? '') === 'staff') data-appointment-staff @elseif (($resource_marker ?? '') === 'common-staff') data-appointment-common-staff @endif>
                <span class="daytidy-choice-card-body">
                    <span class="daytidy-choice-card-heading">
                        @if ($resource_image)
                            {!! $resource_image !!}
                        @else
                            <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $resource_context) }} wui-icon--{{ $resource_id ? $resource_icon : 'group-items' }}" aria-hidden="true"></span></span>
                        @endif
                        <span class="daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('title--sm', $resource_context) }}">{{ $resource_name }}</span>
                    </span>
                </span>
            </label>
        @endforeach
    </div>
</fieldset>
