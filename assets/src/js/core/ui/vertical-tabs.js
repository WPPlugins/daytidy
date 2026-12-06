export default function initVerticalTabs($)
{
    const allPanelLinks = ($tabs) => $tabs.find('a').filter(function()
    {
        return $(this).data('daytidyVerticalTabLink') !== 'page'
    })
    const panelLinks = ($tabs) => allPanelLinks($tabs).filter(function()
    {
        const $link = $(this)

        return !$link.closest('li').is('[hidden], .daytidy-is-hidden')
            && !$link.closest('details:not([open])').length
            && !$link.closest('.daytidy-disclosure-content[inert]').length
    })
    const allowDisclosureEntry = ($disclosure) =>
    {
        const $links = panelLinks($disclosure)
        if (!$links.filter('[tabindex="0"]').length) $links.first().attr('tabindex', '0')
    }

    // URL-backed panels opt in; legacy hash-only panels keep their existing behavior.
    const urlLinks = '[data-daytidy-vertical-tab-link="url"]'
    const activateUrlPanel = ($link) =>
    {
        const $tabs = $link.closest('.daytidy-vertical-tabs')
        const $contents = $tabs.siblings('.daytidy-vertical-tab-contents-wrapper')
        const target = document.getElementById($link.attr('aria-controls'))
        if (!target || !$contents.has(target).length) return

        $tabs.find(urlLinks).removeClass('daytidy-is-active').attr('aria-selected', 'false').attr('tabindex', '-1')
        $link.addClass('daytidy-is-active').attr('aria-selected', 'true').attr('tabindex', '0')
        $contents.find('.daytidy-vertical-tab-contents').removeClass('daytidy-is-active').attr('aria-hidden', 'true')
        $(target).addClass('daytidy-is-active').attr('aria-hidden', 'false')
    }
    const syncUrlPanels = () =>
    {
        const current = new URL(window.location.href)
        $('.daytidy-vertical-tabs').each(function()
        {
            const $links = $(this).find(urlLinks)
            if (!$links.length) return
            const section = current.searchParams.get(this.dataset.daytidySectionParameter || 'section')
            const $selected = $links.filter(function() { return this.dataset.daytidySection === section })
            activateUrlPanel($selected.length ? $selected.first() : $links.first())
        })
    }
    $(window).off('popstate.daytidyVerticalTabs hashchange.daytidyVerticalTabs')
        .on('popstate.daytidyVerticalTabs hashchange.daytidyVerticalTabs', syncUrlPanels)
    $(document).off('daytidy:vertical-tabs:refresh').on('daytidy:vertical-tabs:refresh', syncUrlPanels)
    $(document).off('click.daytidyUrlPanels').on('click.daytidyUrlPanels', 'a', function(event)
    {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || (event.button && event.button !== 0)
            || this.target === '_blank' || this.hasAttribute('download')) return
        const destination = new URL(this.href, window.location.href)
        const current = new URL(window.location.href)
        const $available = $(urlLinks)
        if (!$available.length) return
        const canonical = new URL($available.first().prop('href'))
        if (destination.origin !== current.origin || destination.pathname !== current.pathname
            || ['page', 'tab'].some(key => destination.searchParams.get(key) !== canonical.searchParams.get(key)
                || current.searchParams.get(key) !== canonical.searchParams.get(key))) return
        const section = destination.searchParams.get('section') || 'overview'
        const $link = $(urlLinks).filter(function() { return this.dataset.daytidySection === section }).first()
        if (!$link.length) return
        event.preventDefault()
        if (destination.href !== current.href) window.history.pushState(null, '', destination.href)
        activateUrlPanel($link)
        if (destination.hash)
        {
            const target = document.getElementById(destination.hash.slice(1))
            target?.scrollIntoView({ block: 'nearest' })
        }
        if (!$(this).is(urlLinks)) document.getElementById($link.attr('aria-controls'))?.focus({ preventScroll: true })
    })
    syncUrlPanels()

    $(document).off('click.daytidyVerticalTabs', '.daytidy-vertical-tabs li a').on('click.daytidyVerticalTabs', '.daytidy-vertical-tabs li a', function(e)
    {
        const $link = $(this)
        const $tabs = $link.closest('.daytidy-vertical-tabs')
        const $contents = $tabs.siblings('.daytidy-vertical-tab-contents-wrapper')
        const href = $link.attr('href')

        if (['page', 'url'].includes($link.data('daytidyVerticalTabLink'))) return
        if (!href || href.charAt(0) !== '#') return

        const $target = $contents.find(href)
        if (!$contents.length || !$target.length) return

        e.preventDefault()

        allPanelLinks($tabs)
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

        $tabs.find('.daytidy-disclosure[open]').each(function() { allowDisclosureEntry($(this)) })
    })

    $(document).off('daytidy:disclosure:opening.daytidyVerticalTabs', '.daytidy-vertical-tabs .daytidy-disclosure').on('daytidy:disclosure:opening.daytidyVerticalTabs', '.daytidy-vertical-tabs .daytidy-disclosure', function()
    {
        allowDisclosureEntry($(this))
    })

    $(document).off('daytidy:disclosure:closing.daytidyVerticalTabs', '.daytidy-vertical-tabs .daytidy-disclosure').on('daytidy:disclosure:closing.daytidyVerticalTabs', '.daytidy-vertical-tabs .daytidy-disclosure', function()
    {
        if (!$(this).find('a.daytidy-is-active').length) return

        const $tabs = $(this).closest('.daytidy-vertical-tabs')
        panelLinks($tabs).first().trigger('click')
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
