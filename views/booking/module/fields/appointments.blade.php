<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-form-stack" data-daytidy-appointments>
    <input type="hidden" name="daytidy[appointments_version]" value="1">
    @if (count($appointments) > 1)
        <fieldset class="{{ \DayTidy\Html::get_daytidy_class('fields-gap', $context) }}" aria-label="{{ __('Appointment timing', 'daytidy') }}">
            <div class="daytidy-appointment-modes">
                @foreach ([
                    'separate' => [__('Separate times', 'daytidy'), __('Choose a date, time and staff for each appointment.', 'daytidy'), 'git-fork'],
                    'same_time' => [__('Same start time', 'daytidy'), __('Start together with different available staff.', 'daytidy'), 'group-items'],
                    'back_to_back' => [__('Back-to-back times', 'daytidy'), __('Use one staff member in order. Gaps may apply.', 'daytidy'), 'left-to-right-list-star'],
                ] as $value => $choice)
                    @php($choice_id = 'daytidy-appointment-mode-' . $booking->getId() . '-' . $value)
                    <label class="daytidy-choice-card" for="{{ $choice_id }}">
                        <input type="radio" id="{{ $choice_id }}" name="daytidy[appointment_mode]" value="{{ $value }}"
                            aria-labelledby="{{ $choice_id }}-title" aria-describedby="{{ $choice_id }}-description"
                            data-appointment-mode {{ $booking->getAppointmentMode() === $value ? 'checked' : '' }}>
                        <span class="daytidy-choice-card-body">
                            <span class="daytidy-choice-card-heading">
                                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--{{ $choice[2] }}" aria-hidden="true"></span></span>
                                <span class="daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('title--sm', $context) }}" id="{{ $choice_id }}-title">{{ $choice[0] }}</span>
                            </span>
                            <span class="daytidy-choice-card-description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', $context) }}" id="{{ $choice_id }}-description">{{ $choice[1] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @else
        <input type="hidden" name="daytidy[appointment_mode]" value="separate" data-appointment-mode>
    @endif
    @if ($booking->getAppointmentMode() === 'back_to_back')
        <?php
            $common_staff = $scheduler->eligibleStaff();
            $common_preference_unavailable = $common_preference && !isset($common_staff[$common_preference]);
        ?>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', $context) }}">{{ __('Appointments are scheduled in the order below on the selected date, using one staff member where required. Availability may create gaps. Check the proposed times before continuing.', 'daytidy') }}</p>
        @if ($customer_staff && count($common_staff))
            @include('booking.module.fields.resource-choices', [
                'resource_choices' => [0 => sprintf(__('Any %s', 'daytidy'), $scheduler->resourceLabel())] + $common_staff,
                'selected_resource' => $common_preference_unavailable ? -1 : $common_preference,
                'resource_legend' => sprintf(__('%s for the sequence', 'daytidy'), $scheduler->resourceLabel()),
                'resource_hide_legend' => true,
                'resource_input_name' => '', 'resource_marker' => 'common-staff',
                'resource_context' => $context, 'resource_icon' => 'user-circle',
                'resource_status' => $common_preference < 0
                    ? __('Different staff preferences — choose one for the sequence', 'daytidy')
                    : ($common_preference_unavailable ? __('Previously selected staff is not eligible for every service', 'daytidy') : ''),
            ])
        @elseif ($resource_items && !count($common_staff))
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', $context) }}" role="status">{{ __('No common staff member is eligible for every selected service. Choose separately or change your services.', 'daytidy') }}</p>
        @endif
    @endif
    <div class="daytidy-form-stack{{ count($appointments) > 1 ? ' daytidy-appointment-list' : '' }}" data-appointment-list>
        @foreach ($appointments as $id => $item)
            @php($option = $booking->getOffering()->getOptions()->get($item['option_id']))
            @continue(!$option)
            <fieldset class="daytidy-appointment-item" data-appointment-item="{{ $id }}" @if (count($appointments) === 1) aria-label="{{ $option->title() }}" @endif>
                @if (count($appointments) > 1)
                    <legend class="daytidy-appointment-heading {{ \DayTidy\Html::get_daytidy_class('title--md', $context) }}">
                        <span class="daytidy-appointment-heading-row">
                            <span>{{ $option->title() }} #{{ explode('_', $id)[1] }}</span>
                            @if ($booking->getAppointmentMode() === 'back_to_back')
                                <span class="daytidy-appointment-actions">
                                    <button type="button" class="wui-button wui-button--tertiary wui-button--icon" data-appointment-move="up" aria-label="{{ sprintf(__('Move %s up', 'daytidy'), $option->title() . ' #' . explode('_', $id)[1]) }}" {{ $loop->first ? 'disabled' : '' }}>
                                        <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--move-up" aria-hidden="true"></span></span>
                                    </button>
                                    <button type="button" class="wui-button wui-button--tertiary wui-button--icon" data-appointment-move="down" aria-label="{{ sprintf(__('Move %s down', 'daytidy'), $option->title() . ' #' . explode('_', $id)[1]) }}" {{ $loop->last ? 'disabled' : '' }}>
                                        <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--move-down" aria-hidden="true"></span></span>
                                    </button>
                                </span>
                            @endif
                        </span>
                    </legend>
                @endif
                <div class="daytidy-form-stack">
                    <input type="hidden" name="daytidy[appointments][{{ $id }}][option_id]" value="{{ $item['option_id'] }}">
                    <input type="hidden" name="daytidy[appointments][{{ $id }}][resource_id]" value="{{ $item['resource_id'] }}" data-appointment-assigned>
                    @if ($booking->getAppointmentMode() !== 'back_to_back' && $option->resourceSelectionMode() === \DayTidy\Data\ResourceSelectionModes::CUSTOMER)
                        <?php
                            $staff_choices = [0 => sprintf(__('Any %s', 'daytidy'), $scheduler->resourceLabel($id))] + $scheduler->eligibleStaff($id);
                            if ($item['preferred_resource_id'] && !isset($staff_choices[$item['preferred_resource_id']]))
                                $staff_choices[$item['preferred_resource_id']] = __('Previously selected staff (unavailable)', 'daytidy');
                        ?>
                        @include('booking.module.fields.resource-choices', [
                            'resource_choices' => $staff_choices, 'selected_resource' => $item['preferred_resource_id'],
                            'resource_legend' => $scheduler->resourceLabel($id), 'resource_hide_legend' => true,
                            'resource_input_name' => 'daytidy[appointments][' . $id . '][preferred_resource_id]',
                            'resource_marker' => 'staff', 'resource_context' => $context, 'resource_icon' => 'user-circle',
                        ])
                    @else
                        <input type="hidden" name="daytidy[appointments][{{ $id }}][preferred_resource_id]" value="{{ $item['preferred_resource_id'] }}" {{ $option->resourceSelectionMode() === \DayTidy\Data\ResourceSelectionModes::CUSTOMER ? 'data-appointment-preferred' : '' }}>
                    @endif
                    @if ($booking->getAppointmentMode() === 'separate' || $loop->first)
                        {!! $fields->appointmentCalendar($id) !!}
                    @else
                        <input type="hidden" name="daytidy[appointments][{{ $id }}][start]" value="{{ $item['start'] }}" data-appointment-start>
                    @endif
                </div>
            </fieldset>
        @endforeach
    </div>
    <div class="daytidy-form-stack" aria-live="polite" data-appointment-summary>
        @include('booking.module.partials.appointment-summary', ['appointment_summary' => $scheduler->summary(), 'context' => $context])
    </div>
</div>
