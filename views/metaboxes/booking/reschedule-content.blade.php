<?php defined('ABSPATH') || exit; ?>

@php
    $selected_sessions = isset($data['sessions']) && is_array($data['sessions']) ? $data['sessions'] : [];
    $selected_option_sessions = isset($data['option_sessions']) && is_array($data['option_sessions']) ? $data['option_sessions'] : [];
    $selected_resources = isset($data['resources']) && is_array($data['resources']) ? $data['resources'] : [];
    $resource_overrides = isset($data['resource_overrides']) && is_array($data['resource_overrides']) ? $data['resource_overrides'] : [];
    $selected_date = (string) ($data['date'] ?? '');
    $selected_time = (string) ($data['time'] ?? '');
    $schedule_month = (string) ($data['schedule_month'] ?? '');
@endphp

<div class="wui daytidy-ui daytidy-form-stack daytidy-booking-reschedule-content{{ !empty($blocked_message) ? ' daytidy-booking-reschedule-content--blocked' : '' }}">
    <section class="daytidy-form-stack daytidy-booking-reschedule-section">
        <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} {{ !empty($blocked_message) ? 'daytidy-leading-snug' : 'daytidy-font-bold' }}">{{ esc_html__('Current Schedule', 'daytidy') }}</h3>
        <div class="daytidy-list {{ \DayTidy\Html::get_daytidy_class('list', 'admin') }}">
            <div class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class('list-row', 'admin') }}">
                <div class="daytidy-list-row-primary {{ !empty($blocked_message) ? \DayTidy\Html::get_daytidy_class('description--md', 'admin') . ' daytidy-leading-snug daytidy-text-neutral-800' : \DayTidy\Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-14 daytidy-text-neutral-900' }} {{ \DayTidy\Html::get_daytidy_class('list-row-primary', 'admin') }}">
                    {!! $current_sessions !!}
                    @if ($current_resources)
                        {!! $current_resources !!}
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (!empty($blocked_message))
        {!! \DayTidy\EmptyState::info(esc_html($blocked_message), ['class' => 'daytidy-booking-reschedule-unavailable ' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') . ' daytidy-text-neutral-800']) !!}
    @else
        <section class="daytidy-form-stack daytidy-booking-reschedule-section">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-font-bold">{{ esc_html__('New Date and Time', 'daytidy') }}</h3>

            @if ($draft->usesAppointments())
                {!! (new \DayTidy\Booking\Form\Fields($draft, \DayTidy\Config::general()))->appointments('daytidy_reschedule', $schedule_month) !!}
            @elseif ($method === \DayTidy\Data\BookingMethods::DATE_TIME_OPTION)
                {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                    'offering' => $offering,
                    'month' => $schedule_month,
                    'month_name' => 'daytidy_reschedule[schedule_month]',
                    'date_name' => 'daytidy_reschedule[date]',
                    'time_name' => 'daytidy_reschedule[time]',
                    'selected_date' => $selected_date,
                    'selected_time' => $selected_time,
                    'multiple' => false,
                    'available_only' => false,
                    'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                ]) !!}
            @elseif ($method === \DayTidy\Data\BookingMethods::OPTION_SESSION)
                @foreach ($draft->getOptions() as $option_id => $quantity)
                    @php($option = $offering->getOptions()->get(absint($option_id)))
                    @continue(!$option || absint($quantity) <= 0)
                    <fieldset class="daytidy-form-stack daytidy-booking-reschedule-session-group">
                        <legend class="daytidy-booking-reschedule-option-title {{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ $option->title() }}</legend>
                        {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                            'offering' => $offering,
                            'month' => $schedule_month,
                            'month_name' => 'daytidy_reschedule[schedule_month]',
                            'input_name' => 'daytidy_reschedule[option_sessions][' . (int) $option_id . '][]',
                            'selected' => $selected_option_sessions[$option_id] ?? [],
                            'multiple' => true,
                            'available_only' => false,
                            'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                        ]) !!}
                    </fieldset>
                @endforeach
            @else
                <div class="daytidy-form-stack">
                    {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                        'offering' => $offering,
                        'month' => $schedule_month,
                        'month_name' => 'daytidy_reschedule[schedule_month]',
                        'input_name' => 'daytidy_reschedule[sessions][]',
                        'selected' => $selected_sessions,
                        'multiple' => true,
                        'available_only' => false,
                        'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                    ]) !!}
                </div>
            @endif
        </section>

        @if (count($resources))
            <section class="daytidy-form-stack daytidy-booking-reschedule-section">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-font-bold">{{ esc_html__('Resources', 'daytidy') }}</h3>
                @foreach ($resources as $option_id => $requirement)
                    @php($choices = $requirement['choices'] ?? [])
                    <div class="daytidy-row daytidy-field-row">
                        <div class="daytidy-field-label">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-reschedule-resource-{{ esc_attr($option_id) }}">{{ $requirement['option']->title() }}</label>
                        </div>
                        <div class="daytidy-field-control">
                            <input
                                type="hidden"
                                name="daytidy_reschedule[resource_overrides][{!! esc_attr($option_id) !!}]"
                                value="{!! esc_attr(!empty($resource_overrides[$option_id]) ? '1' : '0') !!}"
                                data-daytidy-booking-reschedule-resource-override="{!! esc_attr($option_id) !!}"
                            >
                            {!! \DayTidy\Forms\Fields\Dropdown::html([
                                'name' => 'daytidy_reschedule[resources][' . $option_id . ']',
                                'id' => 'daytidy-reschedule-resource-' . $option_id,
                                'class' => 'widefat',
                                'attributes' => [
                                    'data-daytidy-booking-reschedule-resource' => '1',
                                    'data-daytidy-booking-reschedule-resource-option' => $option_id,
                                ],
                                'show_empty' => true,
                                'empty_label' => esc_html__('Auto / no resource', 'daytidy'),
                                'options' => $choices,
                                'value' => absint($selected_resources[$option_id] ?? ($requirement['selected'] ?? 0)),
                            ]) !!}
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="daytidy-form-stack daytidy-booking-reschedule-section daytidy-booking-reschedule-audit-section">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-font-bold">{{ esc_html__('Audit and Notifications', 'daytidy') }}</h3>
            <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <div class="daytidy-field-label">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-reschedule-reason">{{ esc_html__('Internal Note', 'daytidy') }}</label>
                </div>
                <div class="daytidy-field-control">
                    <textarea
                        class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-textarea daytidy-textarea widefat"
                        id="daytidy-reschedule-reason"
                        name="daytidy_reschedule[reason]"
                        rows="3"
                    >{!! esc_textarea((string) ($data['reason'] ?? '')) !!}</textarea>
                </div>
            </div>
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice">
                <input type="hidden" name="daytidy_reschedule[send_notifications]" value="0">
                <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="daytidy_reschedule[send_notifications]" value="1" {{ !empty($data['send_notifications']) ? 'checked' : '' }}>
                {{ esc_html__('Send reschedule notification', 'daytidy') }}
            </label>
        </section>

        @if (count($errors))
            {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(\DayTidy\Html::listify($errors, count($errors) > 1 ? 'ul' : 'ul')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
        @endif

        <div class="wui-inline">
            <button type="button" class="wui-button daytidy-button" data-daytidy-booking-reschedule-save>
                {{ esc_html__('Reschedule Booking', 'daytidy') }}
            </button>
        </div>
    @endif
</div>
