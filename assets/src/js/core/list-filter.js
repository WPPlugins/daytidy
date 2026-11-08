export function applyFilter($, $filter, $item)
{
    const target = $filter.data('target')
    const targetKey = $filter.data('target-key')
    const term = $item.data('term')
    const $targets = $(target)

    $filter
        .find('li')
        .removeClass('daytidy-selected daytidy-is-selected')
        .attr('aria-selected', 'false')
        .find('button').attr('aria-pressed', 'false')

    $item
        .addClass('daytidy-selected daytidy-is-selected')
        .attr('aria-selected', 'true')
        .find('button').attr('aria-pressed', 'true')

    if (!term)
    {
        $targets
            .removeClass('daytidy-is-hidden')
            .attr('aria-hidden', 'false')

        return
    }

    $targets
        .addClass('daytidy-is-hidden')
        .attr('aria-hidden', 'true')

    $(`${target}[data-${targetKey}="${term}"]`)
        .removeClass('daytidy-is-hidden')
        .attr('aria-hidden', 'false')
}

export default function initListFilter($)
{
    $(document)
        .off('click.daytidyListFilter', '.daytidy-list-filter li')
        .on('click.daytidyListFilter', '.daytidy-list-filter li', function()
        {
            const $item = $(this)
            applyFilter($, $item.closest('.daytidy-list-filter'), $item)
        })

    $('.daytidy-list-filter').each(function()
    {
        const $filter = $(this)
        const $selected = $filter.find('li.daytidy-is-selected, li.daytidy-selected').first()
        const $initial = $selected.length ? $selected : $filter.find('li').first()

        if ($initial.length) applyFilter($, $filter, $initial)
    })
}
