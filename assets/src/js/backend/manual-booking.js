import { notice } from '../core/ui/notices'
const { isBusy, setBusy } = window.WebiliaUI.busy
import DayTidy from '../core/daytidy'

const namespace = '.daytidyManualBooking'
const dateSelectSelector = '.daytidy-manual-booking-content select[data-daytidy-manual-date-select]'
const fileCacheKey = 'daytidyManualBookingFiles'
const offeringChangedKey = 'daytidyManualOfferingChanged'

const safeOfferingChangeField = (name) =>
{
    return name.indexOf('daytidy_manual[contact]') === 0 || name === 'daytidy_manual[send_notifications]'
}

const skipStaleOfferingField = ($wizard, $input) =>
{
    const name = $input.attr('name') || ''

    if (!$wizard.data(offeringChangedKey)) return false
    if (!$input.closest('.daytidy-manual-booking-content').length) return false
    if (safeOfferingChangeField(name)) return false

    return name.indexOf('daytidy_manual[') === 0
}

const appendValue = (data, name, value) =>
{
    if (Array.isArray(value))
    {
        value.forEach((item) => data.append(name, item))
        return
    }

    if (value === null || value === undefined) return

    data.append(name, value)
}

const appendFileValue = ($wizard, data, input) =>
{
    const files = Array.from(input.files || [])
    const cache = $wizard.data(fileCacheKey) || {}

    if (files.length) cache[input.name] = files
    $wizard.data(fileCacheKey, cache)

    const cachedFiles = cache[input.name] || []

    cachedFiles.forEach((file) =>
    {
        data.append(input.name, file, file.name)
    })
}

const clearFileValues = ($wizard) =>
{
    $wizard.removeData(fileCacheKey)
}

const formData = ($wizard, action) =>
{
    const data = new FormData()

    $wizard.find(':input[name]').each(function()
    {
        const input = this
        const $input = jQuery(input)

        if (input.disabled || $input.is(':button, :submit, :reset')) return
        if (skipStaleOfferingField($wizard, $input)) return

        if ($input.is('input[type="file"]'))
        {
            appendFileValue($wizard, data, input)
            return
        }

        if (($input.is(':checkbox') || $input.is(':radio')) && !input.checked) return

        appendValue(data, input.name, $input.val())
    })

    data.append('action', action)
    data.append('_wpnonce', $wizard.attr('data-nonce') || '')

    return data
}

const message = ($wizard, text, type = '') =>
{
    const $message = $wizard.find('.daytidy-manual-booking-message').first()

    $message
        .removeClass('daytidy-manual-booking-message-error daytidy-manual-booking-message-success')
        .toggleClass(`daytidy-manual-booking-message-${type}`, Boolean(type))
        .html(text ? notice(text, type || 'info', { rich: true }) : '')
}

const preview = ($wizard, daytidy) =>
{
    const action = $wizard.attr('data-preview-action')
    const $content = $wizard.find('.daytidy-manual-booking-content').first()

    if (!action || isBusy($wizard[0])) return

    const previousRequest = $wizard.data('daytidyManualPreviewRequest')
    if (previousRequest) previousRequest.abort()

    setBusy($content[0], true, {
        disableControls: false
    })

    const request = jQuery.ajax({
        type: 'POST',
        url: daytidy.get('ajaxurl'),
        data: formData($wizard, action),
        processData: false,
        contentType: false,
        cache: false,
        enctype: 'multipart/form-data',
        dataType: 'JSON'
    }).done((response) =>
    {
        if (response && response.success && response.data && response.data.html)
        {
            $content.html(response.data.html)
            $wizard.removeData(offeringChangedKey)
            message($wizard, '')
            return
        }

        message($wizard, response && response.message ? response.message : 'Preview could not be loaded.', 'error')
    }).fail((xhr, status) =>
    {
        if (status === 'abort') return

        message($wizard, 'Preview could not be loaded.', 'error')
    }).always(() =>
    {
        setBusy($content[0], false, {
            disableControls: false
        })
        $wizard.removeData('daytidyManualPreviewRequest')
    })

    $wizard.data('daytidyManualPreviewRequest', request)
}

const debouncedPreview = ($wizard, daytidy) =>
{
    const previousTimer = $wizard.data('daytidyManualPreviewTimer')
    if (previousTimer) clearTimeout(previousTimer)

    $wizard.data('daytidyManualPreviewTimer', setTimeout(() =>
    {
        preview($wizard, daytidy)
    }, 250))
}

const loadMoreDates = ($select, daytidy) =>
{
    const $wizard = $select.closest('.daytidy-manual-booking')
    const $limit = $wizard.find('input[data-daytidy-manual-date-limit]').first()
    const batchSize = parseInt($select.attr('data-daytidy-manual-date-batch-size'), 10) || 20
    const currentLimit = parseInt($limit.val(), 10) || batchSize
    const previousValue = $select.data('daytidyManualPreviousDate') || ''

    $select.val(previousValue)
    $limit.val(currentLimit + batchSize)
    preview($wizard, daytidy)
}

const createBooking = ($wizard, daytidy) =>
{
    const action = $wizard.attr('data-create-action')

    if (!action || isBusy($wizard[0])) return

    const data = formData($wizard, action)

    setBusy($wizard[0], true, { controls: $wizard.find(':input').add($wizard.filter(':input')).get() })
    message($wizard, '')

    jQuery.ajax({
        type: 'POST',
        url: daytidy.get('ajaxurl'),
        data,
        processData: false,
        contentType: false,
        cache: false,
        enctype: 'multipart/form-data',
        dataType: 'JSON'
    }).done((response) =>
    {
        if (response && response.success && response.data && response.data.redirect)
        {
            message($wizard, response.message || 'Booking created successfully.', 'success')
            window.location.href = response.data.redirect
            return
        }

        if (response && response.data && response.data.html)
        {
            $wizard.find('.daytidy-manual-booking-content').first().html(response.data.html)
            message(
                $wizard,
                response && response.message ? response.message : 'Booking could not be created.',
                response && response.success ? '' : 'error'
            )
            return
        }

        message($wizard, response && response.message ? response.message : 'Booking could not be created.', 'error')
    }).fail(() =>
    {
        message($wizard, 'Booking could not be created.', 'error')
    }).always(() =>
    {
        setBusy($wizard[0], false, { controls: $wizard.find(':input').add($wizard.filter(':input')).get() })
    })
}

export default function initManualBooking($, context = {})
{
    const root = context.root || document
    const daytidy = new DayTidy()

    $(root)
        .off(`daytidy:autosuggest:changed${namespace}`, '.daytidy-manual-booking .daytidy-autosuggest')
        .on(`daytidy:autosuggest:changed${namespace}`, '.daytidy-manual-booking .daytidy-autosuggest', function()
        {
            const $wizard = $(this).closest('.daytidy-manual-booking')
            const previousTimer = $wizard.data('daytidyManualPreviewTimer')
            if (previousTimer) clearTimeout(previousTimer)

            $wizard.data(offeringChangedKey, true)
            clearFileValues($wizard)
            preview($wizard, daytidy)
        })
        .off(`focusin${namespace} mousedown${namespace}`, dateSelectSelector)
        .on(`focusin${namespace} mousedown${namespace}`, dateSelectSelector, function()
        {
            $(this).data('daytidyManualPreviousDate', $(this).val() || '')
        })
        .off(`change${namespace}`, '.daytidy-manual-booking-content :input')
        .on(`change${namespace}`, '.daytidy-manual-booking-content :input', function()
        {
            const $input = $(this)
            if ($input.is('[data-appointment-mode], [data-appointment-staff], [data-appointment-common-staff]')) return

            if ($input.is(dateSelectSelector) && $input.val() === $input.attr('data-daytidy-manual-date-next-value'))
            {
                loadMoreDates($input, daytidy)
                return
            }

            preview($input.closest('.daytidy-manual-booking'), daytidy)
        })
        .off(`input${namespace}`, '.daytidy-manual-booking-content input[type="number"]')
        .on(`input${namespace}`, '.daytidy-manual-booking-content input[type="number"]', function()
        {
            debouncedPreview($(this).closest('.daytidy-manual-booking'), daytidy)
        })
        .off(`click${namespace}`, '.daytidy-manual-booking-create')
        .on(`click${namespace}`, '.daytidy-manual-booking-create', function(event)
        {
            event.preventDefault()

            createBooking($(this).closest('.daytidy-manual-booking'), daytidy)
        })
}
