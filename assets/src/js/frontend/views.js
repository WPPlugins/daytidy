import { notice } from '../core/ui/notices'
import { setButtonLoading } from '../core/ui/toggle'

const ajaxUrl = () => daytidy.ajaxurl || ajaxurl

const setBusy = ($view, active) =>
{
    const button = $view.find('[data-daytidy-view-load-more]').get(0)
    if (active) setButtonLoading(button, true)
    window.WebiliaUI.busy.setBusy($view[0], active, { controls: button ? [button] : [] })
    if (!active) setButtonLoading(button, false)
}

const hasMore = ($view) => String($view.attr('data-daytidy-view-has-more')) === '1'

const usesInfiniteScroll = ($view) => $view.attr('data-daytidy-view-pagination') === 'infinite_scroll'

const requestItems = ($, $view) => $.ajax({
    type: 'POST',
    url: ajaxUrl(),
    dataType: 'JSON',
    data: {
        action: $view.attr('data-daytidy-view-action'),
        _wpnonce: $view.attr('data-daytidy-view-nonce'),
        daytidy: {
            view_id: $view.attr('data-daytidy-view-id'),
            cursor: $view.attr('data-daytidy-view-cursor') || ''
        }
    }
})

const updatePagination = ($view, data) =>
{
    const hasNext = data.has_more ? '1' : '0'

    $view.attr('data-daytidy-view-cursor', data.next_cursor || '')
    $view.attr('data-daytidy-view-has-more', hasNext)
    $view.find('[data-daytidy-view-load-more]').toggleClass(
        'daytidy-is-hidden',
        hasNext !== '1' || $view.data('daytidyInfiniteScrollReady') === true
    )
}

const loadMore = async ($, $view) =>
{
    if (window.WebiliaUI.busy.isBusy($view[0]) || !hasMore($view)) return
    setBusy($view, true)
    try
    {
        const response = await requestItems($, $view)
        if (response.success !== 1 || !response.data) throw new Error(response.message || 'Unable to load offerings.')
        await window.DayTidyFrontend.ensureAssets(response.assets || {})
        const $items = $view.find('[data-daytidy-view-items]')
        if (response.data.html) $items.append(response.data.html)
        await window.DayTidyFrontend.mount($items[0])
        $view.find('[data-daytidy-view-message]').remove()
        updatePagination($view, response.data)
    }
    catch (error)
    {
        let $message = $view.find('[data-daytidy-view-message]')
        if (!$message.length) $message = $('<div data-daytidy-view-message>').appendTo($view)
        $message.html(notice(error.message || error.statusText || 'Unable to load offerings.', 'danger'))
        // Stop automatic retries after an error; retain an operable manual retry.
        $view.data('daytidyInfiniteScrollReady', false)
        $view.find('[data-daytidy-view-load-more]').removeClass('daytidy-is-hidden')
        $view.data('daytidyViewObserver')?.disconnect()
    }
    finally { setBusy($view, false) }
}

const initInfiniteScroll = ($, $view) =>
{
    if (!usesInfiniteScroll($view)) return

    const sentinel = $view.find('[data-daytidy-view-sentinel]').get(0)
    if (!sentinel || !('IntersectionObserver' in window)) return

    $view.data('daytidyInfiniteScrollReady', true)
    $view.find('[data-daytidy-view-load-more]').addClass('daytidy-is-hidden')

    const observer = new IntersectionObserver((entries) =>
    {
        entries.forEach((entry) =>
        {
            if (entry.isIntersecting && hasMore($view)) loadMore($, $view)
            if (!hasMore($view)) observer.disconnect()
        })
    }, {
        rootMargin: '200px 0px'
    })

    $view.data('daytidyViewObserver', observer)
    observer.observe(sentinel)
}

const initListAndGrid = ($, { root = document } = {}) =>
{
    $(root).find('[data-daytidy-view]').addBack('[data-daytidy-view]').each(function()
    {
        const $view = $(this)

        if ($view.data('daytidyViewReady')) return
        $view.data('daytidyViewReady', true)

        initInfiniteScroll($, $view)
    })

    $(document)
        .off('click.daytidyViews', '[data-daytidy-view-load-more]')
        .on('click.daytidyViews', '[data-daytidy-view-load-more]', function()
        {
            loadMore($, $(this).closest('[data-daytidy-view]'))
        })
}

export default initListAndGrid
