export default function initVerticalTabs($)
{
    const panelLinks = ($tabs) => $tabs.find('a').filter(function()
    {
        const $link = $(this)

        return $link.data('daytidyVerticalTabLink') !== 'page' && !$link.closest('li').is('[hidden], .daytidy-is-hidden')
    })

    $(document).off('click.daytidyVerticalTabs', '.daytidy-vertical-tabs li a').on('click.daytidyVerticalTabs', '.daytidy-vertical-tabs li a', function(e)
    {
        const $link = $(this)
        const $tabs = $link.parent().parent()
        const $contents = $tabs.siblings('.daytidy-vertical-tab-contents-wrapper')
        const href = $link.attr('href')

        if ($link.data('daytidyVerticalTabLink') === 'page') return
        if (!href || href.charAt(0) !== '#') return

        const $target = $contents.find(href)
        if (!$contents.length || !$target.length) return

        e.preventDefault()

        panelLinks($tabs)
            .removeClass('daytidy-is-active')
            .removeClass('daytidy-vertical-tab-active')
            .attr('aria-selected', 'false')
            .attr('tabindex', '-1')

        $link
            .addClass('daytidy-is-active')
            .attr('aria-selected', 'true')
            .attr('tabindex', '0')

        $contents.find('.daytidy-vertical-tab-contents')
            .removeClass('daytidy-is-active')
            .attr('aria-hidden', 'true')

        $target
            .addClass('daytidy-is-active')
            .attr('aria-hidden', 'false')
    })

    $(document).off('keydown.daytidyVerticalTabs', '.daytidy-vertical-tabs li a:not([data-daytidy-vertical-tab-link="page"])').on('keydown.daytidyVerticalTabs', '.daytidy-vertical-tabs li a:not([data-daytidy-vertical-tab-link="page"])', function(e)
    {
        const $link = $(this)
        const $tabs = $link.closest('.daytidy-vertical-tabs')
        const $links = panelLinks($tabs)
        const index = $links.index(this)
        let nextIndex

        if (e.key === 'ArrowDown' || e.key === 'ArrowRight') nextIndex = (index + 1) % $links.length
        else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') nextIndex = (index - 1 + $links.length) % $links.length
        else if (e.key === 'Home') nextIndex = 0
        else if (e.key === 'End') nextIndex = $links.length - 1
        else return

        e.preventDefault()

        $links.eq(nextIndex).trigger('click').trigger('focus')
    })
}
