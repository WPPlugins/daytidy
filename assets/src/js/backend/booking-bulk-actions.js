export default function initBookingBulkActions($, context = {})
{
    const root = context.root || document

    $(root).find('[data-daytidy-booking-bulk-actions]').each(function()
    {
        const $actions = $(this)
        let statuses

        try
        {
            statuses = JSON.parse($actions.attr('data-daytidy-booking-bulk-actions') || '{}') || {}
        }
        catch
        {
            return
        }

        Object.entries(statuses).forEach(([action, label]) =>
        {
            $("select[name='action'], select[name='action2']")
                .filter(function()
                {
                    return !$(this).find('option').filter(function()
                    {
                        return $(this).val() === action
                    }).length
                })
                .append($('<option>', {value: action, text: label}))
        })
    })
}
