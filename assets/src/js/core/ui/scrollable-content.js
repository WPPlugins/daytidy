const threshold = 1
const shadowDirections = ['top', 'right', 'bottom', 'left']

function setStyleProperty(element, name, value)
{
    if (element.style.getPropertyValue(name) === value) return

    element.style.setProperty(name, value)
}

function ensureScrollableContentShadows($element)
{
    const element = $element[0]

    shadowDirections.forEach((direction) =>
    {
        if ($element.children(`.daytidy-scrollable-content-shadow-${direction}`).length) return

        const shadow = document.createElement('span')
        shadow.setAttribute('aria-hidden', 'true')
        shadow.className = `daytidy-scrollable-content-shadow daytidy-scrollable-content-shadow-${direction}`
        element.appendChild(shadow)
    })
}

function updateScrollableContent($element)
{
    if (!$element.length) return

    const element = $element[0]
    const maxTop = element.scrollHeight - element.clientHeight
    const maxLeft = element.scrollWidth - element.clientWidth
    const isScrollableY = maxTop > threshold
    const isScrollableX = maxLeft > threshold
    const scrollTop = element.scrollTop
    const scrollLeft = element.scrollLeft

    setStyleProperty(element, '--daytidy-scroll-top', `${scrollTop}px`)
    setStyleProperty(element, '--daytidy-scroll-left', `${scrollLeft}px`)
    setStyleProperty(element, '--daytidy-scroll-client-width', `${element.clientWidth}px`)
    setStyleProperty(element, '--daytidy-scroll-client-height', `${element.clientHeight}px`)

    $element
        .toggleClass('daytidy-is-scrollable-y', isScrollableY)
        .toggleClass('daytidy-is-scrollable-x', isScrollableX)
        .toggleClass('daytidy-has-scroll-top', isScrollableY && scrollTop > threshold)
        .toggleClass('daytidy-has-scroll-bottom', isScrollableY && scrollTop < maxTop - threshold)
        .toggleClass('daytidy-has-scroll-left', isScrollableX && scrollLeft > threshold)
        .toggleClass('daytidy-has-scroll-right', isScrollableX && scrollLeft < maxLeft - threshold)
}

function observeScrollableContent($element)
{
    if ($element.data('daytidyScrollableContentObserved')) return

    const element = $element[0]

    if (typeof ResizeObserver !== 'undefined')
    {
        const resizeObserver = new ResizeObserver(() => updateScrollableContent($element))
        resizeObserver.observe(element)
        $element.data('daytidyScrollableContentResizeObserver', resizeObserver)
    }

    if (typeof MutationObserver !== 'undefined')
    {
        const mutationObserver = new MutationObserver(() => updateScrollableContent($element))

        mutationObserver.observe(element, {
            attributes: true,
            childList: true,
            subtree: true
        })

        $element.data('daytidyScrollableContentMutationObserver', mutationObserver)
    }

    $element.data('daytidyScrollableContentObserved', true)
}

function initScrollableContentElement($element)
{
    ensureScrollableContentShadows($element)
    observeScrollableContent($element)
    $element
        .off('scroll.daytidyScrollableContent')
        .on('scroll.daytidyScrollableContent', () => updateScrollableContent($element))

    updateScrollableContent($element)
}

function refreshScrollableContent($, scope = document)
{
    $(scope).find('.daytidy-scrollable-content').addBack('.daytidy-scrollable-content').each(function()
    {
        initScrollableContentElement($(this))
    })
}

export default function initScrollableContent($, { root = document } = {})
{
    refreshScrollableContent($, root)

    $(document)
        .off('wui:modal:opened.daytidyScrollableContent')
        .on('wui:modal:opened.daytidyScrollableContent', '[data-wui-modal]', function()
        {
            window.requestAnimationFrame(() => refreshScrollableContent($, this))
        })

    $(window)
        .off('resize.daytidyScrollableContent')
        .on('resize.daytidyScrollableContent', () => refreshScrollableContent($))
}

export { refreshScrollableContent, updateScrollableContent }
