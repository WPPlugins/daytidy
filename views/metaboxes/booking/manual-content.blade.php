<?php defined('ABSPATH') || exit; ?>

@php
    $manual = $data ?? [];
    $selected_sessions = isset($manual['sessions']) && is_array($manual['sessions']) ? $manual['sessions'] : [];
    $selected_options = isset($manual['options']) && is_array($manual['options']) ? $manual['options'] : [];
    $selected_resources = isset($manual['resources']) && is_array($manual['resources']) ? $manual['resources'] : [];
    $form_values = isset($manual['form']) && is_array($manual['form']) ? $manual['form'] : [];
    $form_values = array_replace($form_values, $draft->getForm());
    $participant_values = isset($manual['participants']) && is_array($manual['participants']) ? $manual['participants'] : [];
    $show_errors = !empty($manual['_show_errors']);
    $has_validation = count($errors) || count($warnings);
    $is_free_booking = !empty($is_free_booking);
    $resource_override = !empty($manual['allow_conflicts']);
    $date_options = $dates ?? [];
    $date_more_value = $date_more_value ?? '__daytidy_manual_more_dates';
    $date_batch_size = absint($date_batch_size ?? 20);
    $date_limit = absint($date_limit ?? $date_batch_size);
    $selected_date = (string) ($manual['date'] ?? '');
    $schedule_month = (string) ($manual['schedule_month'] ?? '');
    if ($selected_date === $date_more_value) $selected_date = '';
    if (!empty($has_more_dates)) $date_options[$date_more_value] = sprintf(esc_html__('Load next %s dates', 'daytidy'), $date_batch_size);
    $payment_status_options = \DayTidy\Data\PaymentStatus::editableOptions();
    unset($payment_status_options[\DayTidy\Data\PaymentStatus::REFUNDED]);
    unset($payment_status_options[\DayTidy\Data\PaymentStatus::PARTIALLY_REFUNDED]);
@endphp

<div class="wui daytidy-ui daytidy-manual-booking-grid">
    <div class="daytidy-form-stack daytidy-manual-booking-fields">
        @if ($method === \DayTidy\Data\BookingMethods::OPTION_SESSION)
            @include('metaboxes.booking.manual-options')
        @endif

        <section class="daytidy-manual-booking-section daytidy-manual-booking-section--date-time">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Date and Time', 'daytidy') }}</h3>

            @if ($draft->usesAppointments())
                {!! (new \DayTidy\Booking\Form\Fields($draft, \DayTidy\Config::general()))->appointments('daytidy_manual', $schedule_month) !!}
            @elseif ($method === \DayTidy\Data\BookingMethods::DATE_TIME_OPTION)
                {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                    'offering' => $offering,
                    'month' => $schedule_month,
                    'month_name' => 'daytidy_manual[schedule_month]',
                    'date_name' => 'daytidy_manual[date]',
                    'time_name' => 'daytidy_manual[time]',
                    'selected_date' => $selected_date,
                    'selected_time' => $manual['time'] ?? '',
                    'multiple' => false,
                    'available_only' => false,
                    'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                ]) !!}
            @else
                @if ($method === \DayTidy\Data\BookingMethods::OPTION_SESSION && count($draft->getOptions()))
                    <div class="daytidy-manual-booking-session-list">
                        @foreach ($draft->getOptions() as $option_id => $quantity)
                            @php($option = $offering->getOptions()->get(absint($option_id)))
                            @continue(!$option || absint($quantity) <= 0)
                            @php($selected_option_sessions = $draft->sessionsForOption(absint($option_id)))
                            <fieldset class="daytidy-form-stack">
                                <legend>{{ $option->title() }}</legend>
                                {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                                    'offering' => $offering,
                                    'month' => $schedule_month,
                                    'month_name' => 'daytidy_manual[schedule_month]',
                                    'input_name' => 'daytidy_manual[option_sessions][' . (int) $option_id . '][]',
                                    'selected' => $selected_option_sessions,
                                    'multiple' => true,
                                    'available_only' => false,
                                    'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                                ]) !!}
                            </fieldset>
                        @endforeach
                    </div>
                @else
                    <div class="daytidy-manual-booking-session-list">
                        {!! (new \DayTidy\SchedulePicker\Renderer())->render([
                            'offering' => $offering,
                            'month' => $schedule_month,
                            'month_name' => 'daytidy_manual[schedule_month]',
                            'input_name' => 'daytidy_manual[sessions][]',
                            'selected' => $selected_sessions,
                            'multiple' => true,
                            'available_only' => false,
                            'unavailable_dates' => \DayTidy\Config::module('booking')['schedule_picker_unavailable_dates'] ?? 'disabled',
                        ]) !!}
                    </div>
                @endif
            @endif
        </section>

        @if ($method !== \DayTidy\Data\BookingMethods::OPTION_SESSION)
            @include('metaboxes.booking.manual-options')
        @endif

        @if (count($resources))
            <section class="daytidy-manual-booking-section daytidy-manual-booking-section--resources">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Resources', 'daytidy') }}</h3>
                @foreach ($resources as $option_id => $requirement)
                    @php($choices = $requirement['choices'] ?? [])
                    <div class="daytidy-row daytidy-field-row">
                        <div class="daytidy-field-label">
                            <label for="daytidy-manual-resource-{{ esc_attr($option_id) }}" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ $requirement['option']->title() }}</label>
                        </div>
                        <div class="daytidy-field-control">
                            {!! \DayTidy\Forms\Fields\Dropdown::html([
                                'name' => 'daytidy_manual[resources][' . $option_id . ']',
                                'id' => 'daytidy-manual-resource-' . $option_id,
                                'class' => 'widefat',
                                'show_empty' => !$resource_override,
                                'empty_label' => esc_html__('Auto / no resource', 'daytidy'),
                                'options' => $choices,
                                'value' => absint($selected_resources[$option_id] ?? ($requirement['selected'] ?? 0)),
                                'required' => $resource_override,
                            ]) !!}
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <section class="daytidy-manual-booking-section daytidy-manual-booking-section--customer">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Customer', 'daytidy') }}</h3>
            <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <div class="daytidy-field-label"><label for="daytidy-manual-first-name" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('First Name', 'daytidy') }} {!! \DayTidy\Form::requiredStar() !!}</label></div>
                <div class="daytidy-field-control"><input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-manual-first-name" name="daytidy_manual[contact][first_name]" value="{!! esc_attr($contact['first_name']) !!}" required></div>
            </div>
            <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <div class="daytidy-field-label"><label for="daytidy-manual-last-name" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Last Name', 'daytidy') }} {!! \DayTidy\Form::requiredStar() !!}</label></div>
                <div class="daytidy-field-control"><input type="text" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-manual-last-name" name="daytidy_manual[contact][last_name]" value="{!! esc_attr($contact['last_name']) !!}" required></div>
            </div>
            <div class="daytidy-row daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <div class="daytidy-field-label"><label for="daytidy-manual-email" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Email', 'daytidy') }} {!! \DayTidy\Form::requiredStar() !!}</label></div>
                <div class="daytidy-field-control"><input type="email" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat" id="daytidy-manual-email" name="daytidy_manual[contact][email]" value="{!! esc_attr($contact['email']) !!}" required></div>
            </div>

            @if (count($booking_fields))
                {!! (new \DayTidy\Forms\Builder())->build([
                    'name' => 'daytidy_manual[form]',
                    'id' => 'daytidy-manual-booking-form',
                    'fields' => $booking_fields,
                    'values' => $form_values,
                    'errors' => [],
                    'native_date_fields' => true,
                ]) !!}
            @endif
        </section>

        @if (count($participant_fields) && $draft->getTotalOptions() > 0)
            <section class="daytidy-manual-booking-section daytidy-manual-booking-section--attendees">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Attendees', 'daytidy') }}</h3>
                @foreach ($draft->getRawParticipants() as $participant_id => $participant)
                    @php($option = \DayTidy\OfferingOptions\OfferingOption::getById($draft->getOffering(), (int) $participant['option_id']))
                    @if ($option)
                        <div class="wui-card wui-stack daytidy-manual-booking-participant">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ sprintf(esc_html__('Attendee #%s - %s', 'daytidy'), $loop->iteration, $option->title()) }}</h4>
                            <input type="hidden" name="daytidy_manual[participants][{{ $participant_id }}][option_id]" value="{!! esc_attr($participant['option_id']) !!}">
                            {!! (new \DayTidy\Forms\Builder())->build([
                                'name' => 'daytidy_manual[participants][' . $participant_id . ']',
                                'id' => 'daytidy-manual-participant-' . $participant_id,
                                'fields' => $participant_fields,
                                'values' => $participant_values[$participant_id] ?? [],
                                'errors' => [],
                                'native_date_fields' => true,
                            ]) !!}
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        <section class="daytidy-manual-booking-section daytidy-manual-booking-section--payment-status">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Payment and Status', 'daytidy') }}</h3>

            @if ($is_free_booking)
                <input type="hidden" name="daytidy_manual[gateway]" value="{!! esc_attr(\DayTidy\Data\Gateways::FREE) !!}">
                <div class="daytidy-row daytidy-field-row">
                    <div class="daytidy-field-label">{{ esc_html__('Gateway', 'daytidy') }}</div>
                    <div class="daytidy-field-control">
                        <span class="daytidy-manual-booking-static-value">{{ esc_html__('Free', 'daytidy') }}</span>
                    </div>
                </div>
            @else
                <div class="daytidy-row daytidy-field-row">
                    <div class="daytidy-field-label"><label for="daytidy-manual-gateway" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Gateway', 'daytidy') }}</label></div>
                    <div class="daytidy-field-control">
                        {!! \DayTidy\Forms\Fields\Dropdown::html([
                            'name' => 'daytidy_manual[gateway]',
                            'id' => 'daytidy-manual-gateway',
                            'class' => 'widefat',
                            'options' => $gateways,
                            'value' => $gateway,
                        ]) !!}
                    </div>
                </div>
            @endif

            <div class="daytidy-row daytidy-field-row">
                <div class="daytidy-field-label"><label for="daytidy-manual-booking-status" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Booking Status', 'daytidy') }}</label></div>
                <div class="daytidy-field-control">
                    {!! \DayTidy\Forms\Fields\Dropdown::html([
                        'name' => 'daytidy_manual[booking_status]',
                        'id' => 'daytidy-manual-booking-status',
                        'class' => 'widefat',
                        'options' => \DayTidy\Data\BookingStatus::options(),
                        'value' => $statuses['booking_status'],
                    ]) !!}
                </div>
            </div>
            <div class="daytidy-row daytidy-field-row">
                <div class="daytidy-field-label"><label for="daytidy-manual-payment" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Payment Status', 'daytidy') }}</label></div>
                <div class="daytidy-field-control">
                    {!! \DayTidy\Forms\Fields\Dropdown::html([
                        'name' => 'daytidy_manual[payment_status]',
                        'id' => 'daytidy-manual-payment',
                        'class' => 'widefat',
                        'options' => $payment_status_options,
                        'value' => $statuses['payment_status'],
                    ]) !!}
                </div>
            </div>
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-manual-booking-checkbox">
                <input type="hidden" name="daytidy_manual[send_notifications]" value="0">
                <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="daytidy_manual[send_notifications]" value="1" {{ !isset($manual['send_notifications']) || $manual['send_notifications'] ? 'checked' : '' }}>
                <span class="daytidy-manual-booking-notifications-label">{{ esc_html__('Send booking notifications', 'daytidy') }}</span>
            </label>
        </section>

        @if (count($warnings))
            <section class="daytidy-manual-booking-section daytidy-manual-booking-section--conflict-override">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Conflict Override', 'daytidy') }}</h3>
                {!! \Webilia\UI\Notice::render([
                    'tone' => 'warning',
                    'message_html' => wp_kses_post(\DayTidy\Html::listify($warnings, 'ul')),
                ]) !!}
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-manual-booking-checkbox">
                    <input type="hidden" name="daytidy_manual[allow_conflicts]" value="0">
                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="daytidy_manual[allow_conflicts]" value="1" {{ !empty($manual['allow_conflicts']) ? 'checked' : '' }}>
                    <span class="daytidy-manual-booking-conflict-override-label">{{ esc_html__('Create this booking despite the conflicts', 'daytidy') }}</span>
                </label>
                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                    <label for="daytidy-manual-override-reason" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Override Reason', 'daytidy') }}</label>
                    <textarea class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-textarea daytidy-textarea widefat" id="daytidy-manual-override-reason" name="daytidy_manual[override_reason]" rows="3">{!! esc_textarea($manual['override_reason'] ?? '') !!}</textarea>
                </div>
            </section>
        @endif

        <div class="daytidy-manual-booking-actions">
            <button type="button" class="wui-button daytidy-button daytidy-manual-booking-create">
                {{ esc_html__('Create Booking', 'daytidy') }}
            </button>
            <span class="daytidy-manual-booking-message" role="status" aria-live="polite"></span>
        </div>
    </div>

    <aside class="daytidy-manual-booking-side">
        <div class="daytidy-manual-booking-live-summary">
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Summary', 'daytidy') }}</h3>
            <dl class="daytidy-manual-booking-summary-data">
                <div class="daytidy-info-row-compact {{ \DayTidy\Html::get_daytidy_class('info-row-compact', 'admin') }}">
                    <dt class="daytidy-manual-booking-summary-label">{{ esc_html__('Offering', 'daytidy') }}</dt>
                    <dd class="daytidy-manual-booking-summary-value">{{ $offering->get()->post_title }}</dd>
                </div>
                <div class="daytidy-info-row-compact {{ \DayTidy\Html::get_daytidy_class('info-row-compact', 'admin') }}">
                    <dt class="daytidy-manual-booking-summary-label">{{ esc_html__('Selected Times', 'daytidy') }}</dt>
                    <dd class="daytidy-manual-booking-summary-value">{{ ($draft->usesAppointments() ? count($draft->getAppointments()) : count($draft->getAllSessions())) }}</dd>
                </div>
                <div class="daytidy-info-row-compact {{ \DayTidy\Html::get_daytidy_class('info-row-compact', 'admin') }}">
                    <dt class="daytidy-manual-booking-summary-label">{{ esc_html__('Selected Options', 'daytidy') }}</dt>
                    <dd class="daytidy-manual-booking-summary-value">{{ $draft->getTotalOptions() }}</dd>
                </div>
                @if (count($pricing))
                    <div class="daytidy-info-row-compact daytidy-info-row-compact--bold {{ \DayTidy\Html::get_daytidy_class(['info-row-compact', 'info-row-compact--bold'], 'admin') }}">
                        <dt class="daytidy-manual-booking-summary-label">{{ esc_html__('Total', 'daytidy') }}</dt>
                        <dd class="daytidy-manual-booking-summary-value">{{ $price->setAmount((float) ($pricing['total'] ?? 0))->render() }}</dd>
                    </div>
                    <div class="daytidy-info-row-compact daytidy-info-row-compact--bold {{ \DayTidy\Html::get_daytidy_class(['info-row-compact', 'info-row-compact--bold'], 'admin') }}">
                        <dt class="daytidy-manual-booking-summary-label">{{ esc_html__('Payable', 'daytidy') }}</dt>
                        <dd class="daytidy-manual-booking-summary-value">{{ $price->setAmount((float) ($pricing['payable'] ?? 0))->render() }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        @if ($has_validation)
            <div
                class="daytidy-manual-booking-validation {{ $show_errors ? 'daytidy-manual-booking-validation-error' : 'daytidy-manual-booking-validation-hint' }}"
                role="{{ $show_errors ? 'alert' : 'status' }}"
                aria-live="polite"
            >
                <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }}">{{ $show_errors ? esc_html__('Needs attention', 'daytidy') : esc_html__('Before creating', 'daytidy') }}</h4>

                @if (count($errors))
                    <ul class="daytidy-ul">
                        @foreach ($errors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                @if (count($warnings))
                    <ul class="daytidy-ul">
                        @foreach ($warnings as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </aside>
</div>
