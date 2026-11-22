<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-booking-step-thankyou daytidy-booking-step-layout daytidy-form-stack">
    {!! $booking->progress(true) !!}
    <div class="daytidy-booking-step-content daytidy-form-stack">
        @if (!empty($appointment_summary))
            @include('booking.module.partials.appointment-summary', [
                'context' => 'fe',
                'appointment_summary_heading' => __('Booked Appointment', 'daytidy'),
            ])
        @else
            <div class="daytidy-booking-step-intro">
                @if ($selection_summary !== '')
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'fe') }}">{{ $selection_summary }}</p>
                @endif
            </div>
        @endif
        @if (trim($message) !== '')
            {!! $message !!}
        @else
            <div class="daytidy-booking-confirmation-message">
                <p class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{{ esc_html__('Your reservation has been received. Please check your email for the booking details.', 'daytidy') }}</p>
                <p class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}">{{ esc_html__('If you have any questions or need assistance, please contact us.', 'daytidy') }}</p>
            </div>
        @endif
    </div>
</div>
