<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-field-resources">
    @php
        $visible_requirements = array_filter($requirements, function($requirement)
        {
            return (string) ($requirement['mode'] ?? '') === \DayTidy\Data\ResourceSelectionModes::CUSTOMER;
        });
    @endphp

    @include('booking.module.fields.errors', ['errors' => $errors])

    @foreach ($requirements as $option_id => $requirement)
        @php
            $mode = (string) ($requirement['mode'] ?? '');
            $selected = absint($requirement['selected'] ?? 0);
        @endphp

        @if ($mode !== \DayTidy\Data\ResourceSelectionModes::CUSTOMER && $selected)
            <input type="hidden" name="daytidy[resources][{{ $option_id }}]" value="{!! esc_attr($selected) !!}">
        @endif
    @endforeach

    @if (count($visible_requirements))
        <section class="daytidy-booking-resources-form daytidy-simple-form daytidy-form-stack {{ \DayTidy\Html::get_daytidy_class('simple-form', 'fe') }}">
        <h3 class="daytidy-heading-3 {{ \DayTidy\Html::get_daytidy_class('heading-3', 'fe') }}">{{ esc_html__('Resource', 'daytidy') }}</h3>
        <ul class="daytidy-ul daytidy-form-stack">
            @foreach ($visible_requirements as $option_id => $requirement)
                @php
                    $option = $requirement['option'];
                    $selected = absint($requirement['selected'] ?? 0);
                    $choices = isset($requirement['choices']) && is_array($requirement['choices'])
                        ? $requirement['choices']
                        : [];
                @endphp
                <li>
                    @include('booking.module.fields.resource-choices', [
                        'resource_choices' => $choices, 'selected_resource' => $selected,
                        'resource_legend' => sprintf(__('Resource for %s', 'daytidy'), $option->title()),
                        'resource_input_name' => 'daytidy[resources][' . $option_id . ']',
                        'resource_required' => true, 'resource_context' => 'fe', 'resource_icon' => 'group-items',
                    ])
                </li>
            @endforeach
        </ul>
        </section>
    @endif
</div>
