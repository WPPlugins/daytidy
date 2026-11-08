const DAYTIDY_LIST_POST_TYPES = [
    'post-type-daytidy-booking',
    'post-type-daytidy-coupon',
    'post-type-daytidy-notification',
    'post-type-daytidy-offering',
    'post-type-daytidy-view'
]

const hasDayTidyListPostType = ($body) => DAYTIDY_LIST_POST_TYPES.some((className) => $body.hasClass(className))

const groupStatusAndSearch = ($, $form, $views) =>
{
    const $search = $form.children('.search-box').first()

    if (!$views.length || !$search.length || $views.parent().hasClass('daytidy-list-table-status-search')) return false

    const $statusSearch = $('<div class="daytidy-list-table-status-search"></div>')
    $statusSearch.append($views, $search)
    $form.prepend($statusSearch)

    return true
}

const initListTableSurface = ($) =>
{
    const $body = $('body')

    if ($body.hasClass('edit-php') && hasDayTidyListPostType($body)) {
        $('.wrap').each(function ()
        {
            const $wrap = $(this)
            const $views = $wrap.children('.subsubsub').first()
            const $form = $wrap.children('#posts-filter').first()

            if (!$views.length || !$form.length || $views.parent().hasClass('daytidy-list-table-surface')) return

            if ($body.hasClass('post-type-daytidy-offering'))
            {
                $form.find('#post-search-input').attr('placeholder', window.daytidy.i18n.search_offerings)
            }

            const $surface = $('<div class="daytidy-list-table-surface"></div>')
            const hasStatusSearch = groupStatusAndSearch($, $form, $views)
            $surface.insertBefore(hasStatusSearch ? $form : $views)

            if (!hasStatusSearch) $surface.append($views)

            $surface.append($form)
        })
    }

    $('.daytidy-resources-list-panel').each(function ()
    {
        const $form = $(this)
        groupStatusAndSearch($, $form, $form.children('.subsubsub').first())
    })
}

export default initListTableSurface
