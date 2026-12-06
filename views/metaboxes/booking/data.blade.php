<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-booking-options daytidy-booking-data-panel" data-offering-id="{{ $post_id }}">

    <div class="daytidy-flex daytidy-flex-col daytidy-gap-4">

        <div class="daytidy-booking-data-summary">
            <div class="daytidy-booking-data-summary-item">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ esc_html__('Status', 'daytidy') }}</h3>
                <ul class="daytidy-ul daytidy-flex daytidy-flex-col daytidy-gap-2">
                    <li class="daytidy-flex daytidy-gap-4">
                        <div class="daytidy-booking-data-summary-label">{{ esc_html__('Booking', 'daytidy') }}</div>
                        {!! $booking->bookingBadge() !!}
                    </li>
                    <li class="daytidy-flex daytidy-gap-4">
                        <div class="daytidy-booking-data-summary-label">{{ esc_html__('Payment', 'daytidy') }}</div>
                        {!! $booking->paymentBadge() !!}
                    </li>
                </ul>
            </div>
            <div class="daytidy-booking-data-summary-item">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ sprintf(esc_html__('%s Summary', 'daytidy'), $offering->getTypeLabel('option')) }}</h3>
                <div class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'admin') }} daytidy-leading-snug daytidy-text-neutral-800">{!! $booking->optionsSummary() !!}</div>
            </div>
            <div class="daytidy-booking-data-summary-item">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{!! esc_html($offering->getTypeLabel('time')) !!}</h3>
                <div class="{{ \DayTidy\Html::get_daytidy_class('description--md', 'admin') }} daytidy-leading-snug daytidy-text-neutral-800">{!! $booking->sessionSummary() !!}</div>
            </div>
        </div>

        <section class="daytidy-booking-data-section">
        <h3 id="daytidy-booking-data-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Booking', 'daytidy') }}</h3>
        <table class="{{ \DayTidy\Html::get_daytidy_class('table', 'admin') }} daytidy-booking-info-table" aria-labelledby="daytidy-booking-data-heading">
            <tbody>
            <tr>
                <th scope="row">{!! esc_html__('Offering', 'daytidy') !!}</th>
                <td class="daytidy-booking-value"><a class="daytidy-booking-offering-edit-link" href="{!! esc_url_raw(get_edit_post_link($offering->get())) !!}">{{ $offering->get()->post_title }}</a></td>
            </tr>
            <tr>
                <th scope="row">{!! esc_html__('Ref', 'daytidy') !!}</th>
                <td>{!! $ref_id !!}</td>
            </tr>
            <tr>
                <th scope="row">{!! esc_html__('Total Participants', 'daytidy') !!}</th>
                <td>{!! $total_participants !!}</td>
            </tr>
            <tr>
                <th scope="row">{!! esc_html__('Capacity Units', 'daytidy') !!}</th>
                <td>{!! $capacity_units !!}</td>
            </tr>
            @php($resource_summary = $booking->resourcesSummary())
            @if ($resource_summary)
                <tr>
                    <th scope="row">{{ esc_html__('Resources', 'daytidy') }}</th>
                    <td>{!! $resource_summary !!}</td>
                </tr>
            @endif
            </tbody>
        </table>
        </section>

        <section class="daytidy-booking-data-section">
        <h3 id="daytidy-booking-payment-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Payment', 'daytidy') }}</h3>
        <table class="{{ \DayTidy\Html::get_daytidy_class('table', 'admin') }} daytidy-booking-info-table" aria-labelledby="daytidy-booking-payment-heading">
            <tbody>
            <tr>
                <th scope="row">{{ esc_html__('Gateway', 'daytidy') }}</th>
                <td>{{ $gateway->name() }}</td>
            </tr>
            @if ($gateway_ref_id)
                <tr>
                    <th scope="row">{{ esc_html__('Gateway Ref Id', 'daytidy') }}</th>
                    <td>{{ $gateway_ref_id }}</td>
                </tr>
            @endif
            @foreach ($pricing as $key => $value)
                @continue(is_array($value))
                <tr class="{{ in_array($key, ['total', 'payable'], true) ? 'daytidy-booking-info-row-strong' : '' }}">
                    <th scope="row">{{ ucfirst($key) }}</th>
                    <td>{{ $booking->price($value)->render() }}</td>
                </tr>
            @endforeach

            @if ($coupon)
                <tr>
                    <th scope="row">{{ esc_html__('Coupon', 'daytidy') }}</th>
                    <td>{{ $coupon }}</td>
                </tr>
            @endif
            </tbody>
        </table>
        </section>

        <section class="daytidy-booking-data-section">
        <h3 id="daytidy-booking-payment-history-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Payment History', 'daytidy') }}</h3>
        <table class="{{ \DayTidy\Html::get_daytidy_class('table', 'admin') }} daytidy-booking-info-table" aria-labelledby="daytidy-booking-payment-history-heading">
            <tbody>
            <tr>
                <th scope="row">{{ esc_html__('Derived Status', 'daytidy') }}</th>
                <td>{{ \DayTidy\Data\PaymentStatus::label((string) $derived_payment_status) }}</td>
            </tr>
            @forelse ($payment_history as $payment_event)
                @php($payment_status = \DayTidy\Booking\PaymentTransactionLedger::statusValue((string) ($payment_event['status'] ?? '')))
                @php($amount = (float) ($payment_event['amount'] ?? 0))
                @php($currency = strtoupper((string) ($payment_event['currency'] ?? '')))
                @php($source_context = json_decode((string) ($payment_event['context'] ?? '{}'), true))
                @php($source = is_array($source_context) ? (string) ($source_context['source'] ?? '') : '')
                <tr>
                    <th scope="row">{{ esc_html(ucwords(str_replace('_', ' ', (string) ($payment_event['event_type'] ?? '')))) }}</th>
                    <td>
                        <div class="daytidy-flex daytidy-flex-col daytidy-gap-2">
                            <span class="daytidy-booking-payment-event-status">
                                {{ esc_html($payment_status !== null ? \DayTidy\Data\PaymentStatus::label($payment_status) : (string) ($payment_event['status'] ?? '')) }}
                                @if ($amount > 0)
                                    - {{ esc_html(number_format_i18n($amount, 2)) }} {{ esc_html($currency) }}
                                @endif
                            </span>
                            @if (!empty($payment_event['gateway_ref_id']))
                                <span class="daytidy-booking-payment-event-reference">{{ esc_html__('Gateway Ref Id', 'daytidy') }}: {{ esc_html((string) $payment_event['gateway_ref_id']) }}</span>
                            @endif
                            @if (($payment_event['event_type'] ?? '') === 'installment_refund_review' && !empty($source_context['id']))
                                <span class="daytidy-booking-payment-event-reference">{{ esc_html__('Refund request', 'daytidy') }}: {{ esc_html((string) $source_context['id']) }}</span>
                            @endif
                            @if (!empty($payment_event['gateway_name']))
                                <span class="daytidy-booking-payment-event-gateway">{{ esc_html__('Gateway', 'daytidy') }}: {{ esc_html((string) $payment_event['gateway_name']) }}</span>
                            @endif
                            @if ($source)
                                <span class="daytidy-booking-payment-event-source">{{ esc_html__('Source', 'daytidy') }}: {{ esc_html($source) }}</span>
                            @endif
                            <span class="daytidy-booking-payment-event-date">{{ esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string) ($payment_event['created_at'] ?? ''), true)) }}</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2">{!! \DayTidy\EmptyState::info(esc_html__('No payment history has been recorded yet.', 'daytidy')) !!}</td>
                </tr>
            @endforelse
            </tbody>
        </table>
        </section>

        <section class="daytidy-booking-data-section">
        <h3 id="daytidy-booking-form-heading" class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Booking Form', 'daytidy') }}</h3>
        <table class="{{ \DayTidy\Html::get_daytidy_class('table', 'admin') }} daytidy-booking-info-table" aria-labelledby="daytidy-booking-form-heading">
            <tbody>
            @foreach ($form as $field)
                @continue($field['type'] !== 'separator' && !$field['value'])
                @if ($field['type'] === 'separator')
                    <tr>
                        <th scope="row" colspan="2">{!! $field['label'] !!}</th>
                    </tr>
                @else
                    <tr>
                        <th scope="row">{!! $field['label'] !!}</th>
                        <td>{!! is_array($field['value']) ? implode(', ', $field['value']) : $field['value'] !!}</td>
                    </tr>
                @endif
            @endforeach
            </tbody>
        </table>
        </section>
    </div>

    @php(do_action('DayTidy/A__views/metaboxes/booking/data__default', $booking, $post_id))

</div>
