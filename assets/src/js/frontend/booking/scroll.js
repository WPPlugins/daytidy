import { updateScrollableContent } from '../../core/ui/scrollable-content'

export function scrollBookingToTop($module)
{
    window.requestAnimationFrame(() =>
    {
        const module = $module[0]
        if (!module?.isConnected) return

        module.scrollTo({ top: 0, behavior: 'instant' })
        // The page or a containing dialog can own the scroll instead of the module.
        module.scrollIntoView({ block: 'start', inline: 'nearest', behavior: 'instant' })
        updateScrollableContent($module)
    })
}
