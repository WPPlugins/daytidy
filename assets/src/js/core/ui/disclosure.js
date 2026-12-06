const animations = new WeakMap()

export default function initDisclosure($, { root = document } = {})
{
    const selector = 'details[data-daytidy-disclosure]'

    $(root).find(selector).addBack(selector).each(function()
    {
        const content = $(this).children('.daytidy-disclosure-content')[0]
        if (!content) return

        this.classList.toggle('daytidy-is-expanded', this.open)
        content.inert = !this.open
    })

    $(document).off('click.daytidyDisclosure', `${selector} > summary`).on('click.daytidyDisclosure', `${selector} > summary`, function(event)
    {
        const details = this.parentElement
        const content = $(details).children('.daytidy-disclosure-content')[0]
        if (!content) return

        event.preventDefault()

        const opening = !details.open || content.inert
        const previous = animations.get(details)
        const startHeight = previous ? content.getBoundingClientRect().height : (opening ? 0 : content.scrollHeight)
        if (previous) previous.cancel()
        animations.delete(details)

        if (opening) details.open = true
        details.classList.toggle('daytidy-is-expanded', opening)
        content.inert = !opening
        $(details).trigger(opening ? 'daytidy:disclosure:opening' : 'daytidy:disclosure:closing')

        const [time, easing = 'ease'] = getComputedStyle(details).getPropertyValue('--daytidy-transition-medium').trim().split(/\s+/)
        const duration = parseFloat(time) * (time && time.endsWith('ms') ? 1 : 1000)
        if (!duration || duration < 1 || !content.animate || details.closest('.daytidy-motion-none'))
        {
            details.open = opening
            return
        }

        const animation = content.animate(
            [{ height: `${startHeight}px` }, { height: `${opening ? content.scrollHeight : 0}px` }],
            { duration, easing }
        )
        animations.set(details, animation)
        animation.onfinish = () =>
        {
            if (animations.get(details) !== animation) return
            animations.delete(details)
            if (!opening) details.open = false
        }
    })
}
