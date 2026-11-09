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
                <li class="daytidy-field-row">
                    <label class="daytidy-field-label {{ \DayTidy\Html::get_daytidy_class('fields-label', 'fe') }}" for="daytidy_booking_resource_{{ $option_id }}">
                        {{ sprintf(esc_html__('Resource for %s', 'daytidy'), $option->title()) }}
                    </label>
                    <div class="daytidy-field-control">
                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="wui-select {{ \DayTidy\Html::get_daytidy_class('fields', 'fe') }}"
                            id="daytidy_booking_resource_{{ $option_id }}"
                            name="daytidy[resources][{{ $option_id }}]"
                            required
                        >
                            <option value="">{!! esc_html__('Select a resource', 'daytidy') !!}</option>
                            @foreach ($choices as $resource_id => $label)
                                <option value="{!! esc_attr($resource_id) !!}" {{ selected($selected, (int) $resource_id, false) }}>{!! esc_html($label) !!}</option>
                            @endforeach
                        </select>
                    </div>
                </li>
            @endforeach
        </ul>
        </section>
    @endif
</div>
