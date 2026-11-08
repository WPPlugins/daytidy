export default function initAgendaBuilder($, { root = document } = {})
{
    $(root).find('.daytidy-metabox-agenda').addBack('.daytidy-metabox-agenda').each(function()
    {
        const $metabox = $(this)
        const $addButton = $metabox.find($('.daytidy-agenda-add-day-button'))
        const $agendaWrapper = $metabox.find($('.daytidy-agenda-wrapper'))
        const templateDay = $metabox.find($('.daytidy-agenda-day-template')).html()
        const templateRow = $metabox.find($('.daytidy-agenda-row-template')).html()
        let day = $metabox.data('next-day')

        bindAgenda()

        $addButton.off('click.daytidyAgenda').on('click.daytidyAgenda', () =>
        {
            const html = templateDay.replace(/:d:/g, parseInt(day))

            $agendaWrapper.append(html)
            bindAgenda()
            day++
        })

        function bindAgenda()
        {
            $agendaWrapper.find($('.daytidy-agenda-day-remove')).off('click.daytidyAgenda').on('click.daytidyAgenda', function()
            {
                const dayId = $(this).data('day-id')

                $agendaWrapper.find($(`.daytidy-agenda-day[data-day-id=${dayId}]`)).remove()
            })

            $agendaWrapper.find($('.daytidy-agenda-day-add-row')).off('click.daytidyAgenda').on('click.daytidyAgenda', function()
            {
                const $day = $(this).closest($('.daytidy-agenda-day'))
                const dayId = $(this).data('day-id')
                const rowId = $day.data('next-row')
                const html = templateRow.replace(/:d:/g, parseInt(dayId)).replace(/:r:/g, parseInt(rowId))

                $day.find($('.daytidy-agenda-day-row-wrapper')).append(html)
                bindAgenda()
                $day.data('next-row', parseInt(rowId) + 1)
            })

            $agendaWrapper.find($('.daytidy-agenda-day-row-remove')).off('click.daytidyAgenda').on('click.daytidyAgenda', function()
            {
                const dayId = $(this).data('day-id')
                const rowId = $(this).data('row-id')

                $agendaWrapper.find($(`.daytidy-agenda-day[data-day-id=${dayId}] .daytidy-agenda-day-row[data-row-id=${rowId}]`)).remove()
            })
        }
    })
}
