const threshold = 1
const shadowDirections = ['top', 'right', 'bottom', 'left']

function ensureScrollableContentShadows($element)
{
    if ($element.next('.daytidy-scrollable-content-shadows').length) return

    if (!$element.parent('.daytidy-scrollable-content-frame').length)
    {
        $element.wrap('<div class="daytidy-scrollable-content-frame"></div>')
    }

    // Keep the shadow layer outside the scroller so it stays fixed during native scrolling.
    const layer = document.createElement('div')
    layer.className = 'daytidy-scrollable-content-shadows'
    layer.setAttribute('aria-hidden', 'true')

    shadowDirections.forEach((direction) =>
    {
        const shadow = document.createElement('span')
        shadow.className = `daytidy-scrollable-content-shadow daytidy-scrollable-content-shadow-${direction}`
        layer.appendChild(shadow)
    })

    $element.after(layer)
}

function updateScrollEdges($element)
{
    const element = $element[0]
    const maxTop = element.scrollHeight - element.clientHeight
    const maxLeft = element.scrollWidth - element.clientWidth
    const isScrollableY = maxTop > threshold
    const isScrollableX = maxLeft > threshold
    const scrollTop = element.scrollTop
    const isRtl = isScrollableX && window.getComputedStyle(element).direction === 'rtl'
    const scrollLeft = isRtl ? maxLeft + element.scrollLeft : element.scrollLeft

    $element
        .toggleClass('daytidy-is-scrollable-y', isScrollableY)
        .toggleClass('daytidy-is-scrollable-x', isScrollableX)
        .toggleClass('daytidy-has-scroll-top', isScrollableY && scrollTop > threshold)
        .toggleClass('daytidy-has-scroll-bottom', isScrollableY && scrollTop < maxTop - threshold)
        .toggleClass('daytidy-has-scroll-left', isScrollableX && scrollLeft > threshold)
        .toggleClass('daytidy-has-scroll-right', isScrollableX && scrollLeft < maxLeft - threshold)
}

function updateScrollableContent($element)
{
    if (!$element.length) return

    const element = $element[0]
    const layer = $element.next('.daytidy-scrollable-content-shadows')[0]

    if (layer)
    {
        const { clientLeft, clientTop, clientWidth, clientHeight, offsetLeft, offsetTop } = element
        const style = window.getComputedStyle(element)
        const shadowColor = style.getPropertyValue('--daytidy-shadow-scroll')
        const shadowSize = style.getPropertyValue('--daytidy-scroll-shadow-size')
        const borderRadius = style.borderRadius

        Object.assign(layer.style, {
            top: `${offsetTop + clientTop}px`,
            left: `${offsetLeft + clientLeft}px`,
            width: `${clientWidth}px`,
            height: `${clientHeight}px`,
            borderRadius
        })
        layer.style.setProperty('--daytidy-shadow-scroll', shadowColor)
        layer.style.setProperty('--daytidy-scroll-shadow-size', shadowSize)
    }

    updateScrollEdges($element)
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
        .on('scroll.daytidyScrollableContent', () => updateScrollEdges($element))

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
