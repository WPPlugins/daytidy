const CUSTOM_PERIOD = 'custom'

const refreshReportsFilter = ($form) =>
{
    const custom = $form.find('[data-daytidy-reports-period]').val() === CUSTOM_PERIOD
    const $dates = $form.find('[data-daytidy-reports-custom-date]')

    $form.toggleClass('daytidy-reports-filter-form--custom', custom)
    $dates.toggleClass('daytidy-is-hidden', !custom).prop('hidden', !custom)
    $dates.find(':input').prop('disabled', !custom)
}

const initReports = ($) =>
{
    $('[data-daytidy-reports-filter]').each(function()
    {
        refreshReportsFilter($(this))
    })

    $(document)
        .off('change.daytidyReportsPeriod', '[data-daytidy-reports-filter] [data-daytidy-reports-period]')
        .on('change.daytidyReportsPeriod', '[data-daytidy-reports-filter] [data-daytidy-reports-period]', function()
        {
            refreshReportsFilter($(this).closest('[data-daytidy-reports-filter]'))
        })
}

export default initReports
