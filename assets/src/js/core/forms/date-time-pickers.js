export default function initDateTimePickers($, daytidy, { root = document } = {})
{
    if (typeof $.fn.daterangepicker === 'undefined') return
    const fields = (selector) => $(root).find(selector).addBack(selector).filter(function()
    {
        return !$(this).data('daterangepicker')
    })

    fields('input[data-daytidy="date"]').daterangepicker({
        singleDatePicker: true,
        autoApply: true,
        locale: {
            format: daytidy.get('js_date_format')
        }
    })

    const $dateEmpty = fields('input[data-daytidy="date-empty"]')
    $dateEmpty.daterangepicker({
        autoUpdateInput: false,
        singleDatePicker: true,
        autoApply: true,
        locale: {
            format: daytidy.get('js_date_format')
        }
    })

    $dateEmpty.off('apply.daterangepicker.daytidy cancel.daterangepicker.daytidy')
        .on('apply.daterangepicker.daytidy', function(ev, picker)
        {
            $(this).val(picker.startDate.format(daytidy.get('js_date_format')))
        })
        .on('cancel.daterangepicker.daytidy', function()
        {
            $(this).val('')
        })

    fields('input[data-daytidy="date-range"]').daterangepicker({
        autoApply: true,
        locale: {
            format: daytidy.get('js_date_format')
        }
    })

    const $dateRangeEmpty = fields('input[data-daytidy="date-range-empty"]')
    $dateRangeEmpty.daterangepicker({
        autoUpdateInput: false,
        autoApply: true,
        locale: {
            format: daytidy.get('js_date_format')
        }
    })

    $dateRangeEmpty.off('apply.daterangepicker.daytidy cancel.daterangepicker.daytidy')
        .on('apply.daterangepicker.daytidy', function(ev, picker)
        {
            $(this).val(`${picker.startDate.format(daytidy.get('js_date_format'))} - ${picker.endDate.format(daytidy.get('js_date_format'))}`)
        })
        .on('cancel.daterangepicker.daytidy', function()
        {
            $(this).val('')
        })

    fields('input[data-daytidy="datetime"]').daterangepicker({
        singleDatePicker: true,
        timePicker: true,
        timePicker24Hour: true,
        locale: {
            format: daytidy.get('js_datetime_format')
        }
    })

    const $dateTimeEmpty = fields('input[data-daytidy="datetime-empty"]')
    $dateTimeEmpty.daterangepicker({
        autoUpdateInput: false,
        singleDatePicker: true,
        timePicker: true,
        timePicker24Hour: true,
        locale: {
            format: daytidy.get('js_datetime_format')
        }
    })

    $dateTimeEmpty.off('apply.daterangepicker.daytidy cancel.daterangepicker.daytidy')
        .on('apply.daterangepicker.daytidy', function(ev, picker)
        {
            $(this).val(picker.startDate.format(daytidy.get('js_datetime_format')))
        })
        .on('cancel.daterangepicker.daytidy', function()
        {
            $(this).val('')
        })

    fields('input[data-daytidy="datetime-range"]').daterangepicker({
        timePicker: true,
        timePicker24Hour: true,
        locale: {
            format: daytidy.get('js_datetime_format')
        }
    })

    const $dateTimeRangeEmpty = fields('input[data-daytidy="datetime-range-empty"]')
    $dateTimeRangeEmpty.daterangepicker({
        autoUpdateInput: false,
        timePicker: true,
        timePicker24Hour: true,
        locale: {
            format: daytidy.get('js_datetime_format')
        }
    })

    $dateTimeRangeEmpty.off('apply.daterangepicker.daytidy cancel.daterangepicker.daytidy')
        .on('apply.daterangepicker.daytidy', function(ev, picker)
        {
            $(this).val(`${picker.startDate.format(daytidy.get('js_datetime_format'))} - ${picker.endDate.format(daytidy.get('js_datetime_format'))}`)
        })
        .on('cancel.daterangepicker.daytidy', function()
        {
            $(this).val('')
        })
}
