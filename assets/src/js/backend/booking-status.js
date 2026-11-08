const namespace = '.daytidyBookingStatus'
const cancelledStatus = 'cancelled'
const refundableStatuses = ['refunded', 'partially_refunded']

const toggleCancellationReason = ($field) =>
{
    const $box = $field.closest('.daytidy-metabox')
    const $status = $box.find('#daytidy_booking_status').first()
    const $reason = $field.find('#daytidy_cancellation_reason').first()
    const show = $status.val() === cancelledStatus

    $field
        .toggleClass('daytidy-is-hidden', !show)
        .attr('aria-hidden', show ? 'false' : 'true')
    $reason.prop('disabled', !show)
}

const toggleRefundOptions = ($box) =>
{
    const $payment = $box.find('#daytidy_payment_status').first()
    const $refund = $box.find('[data-daytidy-refund-charge-options]').first()
    const $amount = $refund.find('[data-daytidy-refund-amount-options]').first()
    const $charge = $refund.find('#daytidy_refund_charge').first()
    const show = refundableStatuses.includes($payment.val())

    $refund.toggleClass('daytidy-is-hidden', !show)
    $amount.toggleClass('daytidy-is-hidden', !$charge.is(':checked'))
}

export default function initBookingStatus($, context = {})
{
    const root = context.root || document

    $(root)
        .find('[data-daytidy-cancellation-reason-field]')
        .each(function()
        {
            toggleCancellationReason($(this))
        })

    $(root).find('[data-daytidy-refund-charge-options]').each(function()
    {
        toggleRefundOptions($(this).closest('.daytidy-metabox'))
    })

    $(root)
        .off(`change${namespace}`, '#daytidy_booking_status')
        .on(`change${namespace}`, '#daytidy_booking_status', function()
        {
            const $box = $(this).closest('.daytidy-metabox')
            $box.find('[data-daytidy-cancellation-reason-field]').each(function()
            {
                toggleCancellationReason($(this))
            })
        })

    $(root)
        .off(`change${namespace}`, '#daytidy_payment_status, #daytidy_refund_charge')
        .on(`change${namespace}`, '#daytidy_payment_status, #daytidy_refund_charge', function()
        {
            toggleRefundOptions($(this).closest('.daytidy-metabox'))
        })
}
