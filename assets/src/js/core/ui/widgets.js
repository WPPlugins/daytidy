export default function initWidgets($, { root = document } = {})
{
    const transitionDuration = () =>
    {
        const value = window.getComputedStyle($(root).find('.daytidy-ui').addBack('.daytidy-ui')[0] || document.documentElement).getPropertyValue('--daytidy-transition-base')
        const durations = value.match(/[\d.]+(?:ms|s)/g) || []

        return Math.max(0, ...durations.map((duration) =>
        {
            const amount = parseFloat(duration)

            return duration.endsWith('ms') ? amount : amount * 1000
        }))
    }
    const accordionDuration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 0 : transitionDuration()
    const syncCheckboxSwitcherItem = ($input) =>
    {
        $input.closest('label').toggleClass('daytidy-is-selected', $input.prop('checked'))
    }

    const checkboxSwitcherSelector = `.daytidy-checkbox-switcher input[type="checkbox"], .${daytidy.admin_classes['checkbox-switcher']} input[type="checkbox"], .${daytidy.fe_classes['checkbox-switcher']} input[type="checkbox"]`
    const accordionSummarySelector = `details.daytidy-accordion-section > summary, details.${daytidy.admin_classes.accordion} > summary, details.${daytidy.fe_classes.accordion} > summary`

    $(root).find(checkboxSwitcherSelector).addBack(checkboxSwitcherSelector).each(function()
    {
        syncCheckboxSwitcherItem($(this))
    })

    $(document)
        .off('change.daytidyCheckboxSwitcher', checkboxSwitcherSelector)
        .on('change.daytidyCheckboxSwitcher', checkboxSwitcherSelector, function()
        {
            syncCheckboxSwitcherItem($(this))
        })
        .off('click.daytidyAccordion', '.daytidy-accordion-wrapper .daytidy-accordion-title')
        .on('click.daytidyAccordion', '.daytidy-accordion-wrapper .daytidy-accordion-title', function()
        {
            const $title = $(this)
            const $item = $title.closest('li')
            const $wrapper = $title.closest('.daytidy-accordion-wrapper')
            const $content = $item.children('.daytidy-accordion-content')
            const shouldOpen = $title.attr('aria-expanded') !== 'true'
            const $openContents = $wrapper.find('.daytidy-accordion-content.daytidy-is-visible')

            $openContents
                .not($content)
                .stop(true, false)
                .css('display', 'block')
                .removeClass('daytidy-is-visible')
                .slideUp(accordionDuration, function()
                {
                    $(this).attr('aria-hidden', 'true').removeAttr('style')
                })

            $wrapper.find('.daytidy-accordion-title')
                .attr('aria-expanded', 'false')

            if (shouldOpen)
            {
                $content
                    .attr('aria-hidden', 'false')
                    .stop(true, false)
                    .hide()
                    .slideDown(accordionDuration, function()
                    {
                        $(this).addClass('daytidy-is-visible').removeAttr('style')
                    })
            }
            else
            {
                $content
                    .stop(true, false)
                    .css('display', 'block')
                    .removeClass('daytidy-is-visible')
                    .slideUp(accordionDuration, function()
                    {
                        $(this).attr('aria-hidden', 'true').removeAttr('style')
                    })
            }

            $title.attr('aria-expanded', shouldOpen ? 'true' : 'false')
        })
        .off('click.daytidyToggleBar', '.daytidy-toggle-bar')
        .on('click.daytidyToggleBar', '.daytidy-toggle-bar', function()
        {
            const $button = $(this)
            const $target = $($button.data('toggle'))
            const $down = $button.find('.wui-icon--down-arrow-s')
            const $up = $button.find('.wui-icon--up-arrow-s')
            const shouldOpen = $button.attr('aria-expanded') !== 'true'

            $target.stop(true, true)

            if (shouldOpen)
            {
                $target
                    .removeClass('daytidy-is-hidden')
                    .hide()
                    .slideDown(accordionDuration)

                $down.addClass('daytidy-is-hidden')
                $up.removeClass('daytidy-is-hidden')
            }
            else
            {
                $target.slideUp(accordionDuration, function()
                {
                    $(this).addClass('daytidy-is-hidden')
                })

                $down.removeClass('daytidy-is-hidden')
                $up.addClass('daytidy-is-hidden')
            }

            $button.attr('aria-expanded', shouldOpen ? 'true' : 'false')
        })
        .off('click.daytidyDetailsMotion', accordionSummarySelector)
        .on('click.daytidyDetailsMotion', accordionSummarySelector, function(event)
        {
            const $summary = $(this)
            const $details = $summary.parent()
            const $content = $details.children('.daytidy-admin-accordion-body, .daytidy-fe-accordion-body, .daytidy-offering-resource-body, .daytidy-offering-resource-step-body, p').first()

            if (!$content.length) return

            event.preventDefault()

            const shouldOpen = !($details.data('daytidyAccordionOpen') ?? $details.prop('open'))
            $details.data('daytidyAccordionOpen', shouldOpen)

            $content.stop(true, false)

            if (shouldOpen)
            {
                $content.hide()
                $details.prop('open', true)

                $content.slideDown(accordionDuration, function()
                {
                    $(this).removeAttr('style')
                })
            }
            else
            {
                $content.slideUp(accordionDuration, function()
                {
                    if (!$details.data('daytidyAccordionOpen'))
                    {
                        $details.prop('open', false)
                        $content.removeAttr('style')
                    }
                })
            }

            $summary.attr('aria-expanded', shouldOpen ? 'true' : 'false')
        })
}
