const originalButtonLabels = new WeakMap()

export function setButtonLoading(button, active)
{
    if (!button || !button.matches('button:not(.wui-button--icon), input[type="submit"]')) return

    if (active)
    {
        if (originalButtonLabels.has(button)) return
        originalButtonLabels.set(button, button.tagName === 'INPUT' ? button.value : [...button.childNodes])
        const label = window.daytidy?.i18n?.loading || 'Loading...'
        if (button.tagName === 'INPUT') button.value = label
        else button.replaceChildren(document.createTextNode(label))
        button.classList.add('daytidy-is-loading')
        return
    }

    if (!originalButtonLabels.has(button)) return
    if (button.tagName === 'INPUT') button.value = originalButtonLabels.get(button)
    else button.replaceChildren(...originalButtonLabels.get(button))
    originalButtonLabels.delete(button)
    button.classList.remove('daytidy-is-loading')
}

export function setElementHidden($elements, hidden)
{
    $elements
        .toggleClass('daytidy-is-hidden', hidden)
        .attr('aria-hidden', hidden ? 'true' : 'false')
}

export function isElementHidden($element)
{
    return $element.hasClass('daytidy-is-hidden') || !$element.is(':visible')
}

export function toggleTarget($trigger)
{
    const target = $trigger.data('for')

    if (!target) return

    const target2 = $trigger.data('for2')
    const all = $trigger.data('all')
    const $target = jQuery(target)
    const $target2 = target2 ? jQuery(target2) : jQuery()
    const willShow = isElementHidden($target)

    if ($trigger.is(`.daytidy-accordion-header, .${daytidy.admin_classes['accordion-header']}, .${daytidy.fe_classes['accordion-header']}`))
    {
        const shouldOpen = $trigger.attr('aria-expanded') !== 'true'
        const transition = window.getComputedStyle($trigger[0]).getPropertyValue('--daytidy-transition-base')
        const duration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
            ? 0
            : Math.max(0, ...(transition.match(/[\d.]+(?:ms|s)/g) || []).map((value) => value.endsWith('ms') ? parseFloat(value) : parseFloat(value) * 1000))
        const animate = ($panel, open) =>
        {
            $panel.stop(true, false)

            if (open)
            {
                $panel.removeClass('daytidy-is-hidden').attr('aria-hidden', 'false').hide().slideDown(duration, function()
                {
                    jQuery(this).removeAttr('style')
                })
            }
            else
            {
                $panel.slideUp(duration, function()
                {
                    jQuery(this).addClass('daytidy-is-hidden').attr('aria-hidden', 'true').removeAttr('style')
                })
            }
        }

        if (all)
        {
            jQuery(all).not($target).each(function()
            {
                animate(jQuery(this), false)
            })

            jQuery('.daytidy-toggle-simple').filter(function()
            {
                return jQuery(this).data('all') === all
            }).attr('aria-expanded', 'false')
        }

        animate($target, shouldOpen)
        $trigger.attr('aria-expanded', shouldOpen ? 'true' : 'false')

        return
    }

    if (all)
    {
        setElementHidden(jQuery(all), true)

        jQuery('.daytidy-toggle-simple')
            .filter(function()
            {
                return jQuery(this).data('all') === all
            })
            .attr('aria-expanded', 'false')
    }

    setElementHidden($target, !willShow)
    setElementHidden($target2, willShow)

    $trigger.attr('aria-expanded', willShow ? 'true' : 'false')
    $trigger.data('triggered', 1)

    setTimeout(() =>
    {
        $trigger.data('triggered', 0)
    }, 200)
}

export default function initToggles($)
{
    const switchSelector = `.daytidy-switch input[type=checkbox], .${daytidy.admin_classes.switch} input[type=checkbox], .${daytidy.fe_classes.switch} input[type=checkbox]`

    $(document)
        .off('change.daytidyToggle', switchSelector)
        .on('change.daytidyToggle', switchSelector, function()
        {
            toggleTarget($(this).next())
        })
        .off('click.daytidyToggle', '.daytidy-toggle-simple')
        .on('click.daytidyToggle', '.daytidy-toggle-simple', function()
        {
            toggleTarget($(this))
        })
}
