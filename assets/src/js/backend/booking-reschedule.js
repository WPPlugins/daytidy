import { notice } from '../core/ui/notices'
const { isBusy, setBusy } = window.WebiliaUI.busy

const namespace = '.daytidyBookingReschedule'

const ajaxUrl = () => daytidy.ajaxurl || ajaxurl

const formData = ($root, action) =>
{
    const data = new FormData()

    $root.find(':input[name]').each(function()
    {
        const input = this
        const $input = jQuery(input)

        if (input.disabled || $input.is(':button, :submit, :reset')) return
        if (($input.is(':checkbox') || $input.is(':radio')) && !input.checked) return

        data.append(input.name, $input.val())
    })

    data.append('action', action)
    data.append('_wpnonce', $root.attr('data-nonce') || '')

    return data
}

const message = ($root, text, type = '') =>
{
    const $message = $root.find('[data-daytidy-booking-reschedule-message]').first()

    $message
        .removeClass('daytidy-is-error daytidy-is-success')
        .toggleClass('daytidy-is-error', type === 'error')
        .toggleClass('daytidy-is-success', type === 'success')
        .html(text ? notice(text, type || 'info', { rich: true }) : '')
}

const replaceContent = ($root, html) =>
{
    if (!html) return

    $root.find('[data-daytidy-booking-reschedule-content]').first().html(html)
}

const syncResourceOverride = ($input) =>
{
    if (!$input.is('[data-daytidy-booking-reschedule-resource]')) return

    const optionId = $input.attr('data-daytidy-booking-reschedule-resource-option') || ''
    if (!optionId) return

    $input
        .closest('[data-daytidy-booking-reschedule-content]')
        .find(`[data-daytidy-booking-reschedule-resource-override="${optionId}"]`)
        .val($input.val() ? '1' : '0')
}

const preview = ($root) =>
{
    const action = $root.attr('data-preview-action')
    const $content = $root.find('[data-daytidy-booking-reschedule-content]').first()

    const previousRequest = $root.data('daytidyBookingReschedulePreviewRequest')
    if (previousRequest) previousRequest.abort()

    if (!action || (isBusy($content[0]) && !previousRequest)) return

    setBusy($content[0], true, {
        disableControls: false
    })

    const request = jQuery.ajax({
        type: 'POST',
        url: ajaxUrl(),
        data: formData($root, action),
        processData: false,
        contentType: false,
        cache: false,
        dataType: 'JSON'
    }).done((response) =>
    {
        if (response && response.success && response.data && response.data.html)
        {
            replaceContent($root, response.data.html)
            message($root, '')
            return
        }

        message($root, response && response.message ? response.message : 'Reschedule preview could not be loaded.', 'error')
    }).fail((xhr, status) =>
    {
        if (status === 'abort') return

        message($root, 'Reschedule preview could not be loaded.', 'error')
    }).always(() =>
    {
        if ($root.data('daytidyBookingReschedulePreviewRequest') !== request) return

        setBusy($content[0], false, {
            disableControls: false
        })
        $root.removeData('daytidyBookingReschedulePreviewRequest')
    })

    $root.data('daytidyBookingReschedulePreviewRequest', request)
}

const save = ($root) =>
{
    const action = $root.attr('data-save-action')

    if (!action || isBusy($root[0])) return

    const previousRequest = $root.data('daytidyBookingReschedulePreviewRequest')
    if (previousRequest) previousRequest.abort()

    const data = formData($root, action)

    message($root, '')
    setBusy($root[0], true, { controls: $root.find(':input').add($root.filter(':input')).get() })

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl(),
        data,
        processData: false,
        contentType: false,
        cache: false,
        dataType: 'JSON'
    }).done((response) =>
    {
        if (response && response.success)
        {
            message($root, response.message || 'Booking rescheduled successfully.', 'success')
            window.location.href = response.data && response.data.redirect ? response.data.redirect : window.location.href
            return
        }

        if (response && response.data && response.data.html) replaceContent($root, response.data.html)
        message($root, response && response.message ? response.message : 'Booking could not be rescheduled.', 'error')
    }).fail(() =>
    {
        message($root, 'Booking could not be rescheduled.', 'error')
    }).always(() =>
    {
        setBusy($root[0], false, { controls: $root.find(':input').add($root.filter(':input')).get() })
    })
}

export default function initBookingReschedule($, context = {})
{
    const root = context.root || document

    $(root)
        .off(`change${namespace}`, '[data-daytidy-booking-reschedule-content] :input')
        .on(`change${namespace}`, '[data-daytidy-booking-reschedule-content] :input', function()
        {
            const $input = $(this)
            if ($input.is('[data-appointment-mode], [data-appointment-staff], [data-appointment-common-staff]')) return
            const name = $input.attr('name') || ''

            syncResourceOverride($input)

            if (name.indexOf('[reason]') !== -1 || name.indexOf('[send_notifications]') !== -1) return

            preview($input.closest('[data-daytidy-booking-reschedule]'))
        })
        .off(`click${namespace}`, '[data-daytidy-booking-reschedule-save]')
        .on(`click${namespace}`, '[data-daytidy-booking-reschedule-save]', function(event)
        {
            event.preventDefault()

            save($(this).closest('[data-daytidy-booking-reschedule]'))
        })
}
