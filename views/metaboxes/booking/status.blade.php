<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox">
    <div class="daytidy-booking-status-fields">
        @php($state_service = new \DayTidy\Booking\StateService())
        @php($booking_status = $state_service->status($booking->id(), \DayTidy\Booking\StateService::DIMENSION_BOOKING))
        @php($payment_status = $state_service->status($booking->id(), \DayTidy\Booking\StateService::DIMENSION_PAYMENT))
        @php($show_cancellation_reason = $booking_status === \DayTidy\Data\BookingStatus::CANCELLED)
        <div class="daytidy-booking-status-field">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy_booking_status">{{ esc_html__('Booking Status', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Dropdown::html([
                'name' => 'daytidy[booking_status]',
                'class' => 'widefat',
                'id' => 'daytidy_booking_status',
                'value' => $booking_status,
                'options' => \DayTidy\Data\BookingStatus::options()
            ]) !!}
        </div>
        <div
            class="daytidy-booking-status-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }} {{ $show_cancellation_reason ? '' : 'daytidy-is-hidden' }}"
            data-daytidy-cancellation-reason-field
            aria-hidden="{{ $show_cancellation_reason ? 'false' : 'true' }}"
        >
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy_cancellation_reason">{{ esc_html__('Cancellation Reason', 'daytidy') }}</label>
            <textarea
                class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-textarea daytidy-textarea widefat"
                name="daytidy[cancellation][reason]"
                id="daytidy_cancellation_reason"
                rows="3"
                {{ $show_cancellation_reason ? '' : 'disabled' }}
            >{!! esc_textarea((string) $booking->meta_get(\DayTidy\Booking\Cancellation::META_REASON, '')) !!}</textarea>
        </div>
        @php($payment_summary = \DayTidy\Booking\DepositPayments::summary($booking->id()))
        @if ($payment_summary)
            @include('metaboxes.booking.installments')
        @else
        <div class="daytidy-booking-status-field">
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy_payment_status">{{ esc_html__('Payment Status', 'daytidy') }}</label>
            {!! \DayTidy\Forms\Fields\Dropdown::html([
                'name' => 'daytidy[payment_status]',
                'class' => 'widefat',
                'id' => 'daytidy_payment_status',
                'value' => $payment_status,
                'options' => \DayTidy\Data\PaymentStatus::editableOptions()
            ]) !!}
        </div>
        @if ($booking->canRefundCharge() && apply_filters('DayTidy/F__DayTidy/Modules/Booking/Core/Metaboxes/Status__refund_charge/enabled', false, $booking))
            @php($refund_amount = \DayTidy\Render\Price::value($booking->refundableAmount(), $booking->refundCurrency()))
            @php($refundable_statuses = [\DayTidy\Data\PaymentStatus::REFUNDED, \DayTidy\Data\PaymentStatus::PARTIALLY_REFUNDED])
            @php($show_refund_options = in_array($payment_status, $refundable_statuses, true))
            <div
                class="daytidy-refund-charge-options {{ $show_refund_options ? '' : 'daytidy-is-hidden' }}"
                data-daytidy-refund-charge-options
            >
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-refund-charge-checkbox">
                    <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox" name="daytidy[refund][charge]" id="daytidy_refund_charge" value="1">
                    {{ sprintf(esc_html__('Refund charges through %s', 'daytidy'), $booking->getGateway()->name()) }}
                </label>
                <div class="daytidy-refund-amount-options daytidy-is-hidden" data-daytidy-refund-amount-options>
                    <div class="daytidy-booking-status-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy_refund_amount">{{ esc_html__('Refund Amount', 'daytidy') }}</label>
                        <input
                            type="number"
                            class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat"
                            name="daytidy[refund][amount]"
                            id="daytidy_refund_amount"
                            min="0"
                            step="0.01"
                            value="{!! esc_attr($refund_amount) !!}"
                        >
                    </div>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }} daytidy-text-content-muted">
                        {{ esc_html__('Gateway charges are refunded only when this option is checked.', 'daytidy') }}
                    </p>
                </div>
            </div>
        @endif
        @endif
    </div>

    @php(wp_nonce_field(\DayTidy\Posts\Booking::PT, \DayTidy\Posts\Booking::NONCE))
</div>
