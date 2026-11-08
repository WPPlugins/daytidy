export default function initAdminBar($, context = {})
{
    const root = context.root || document
    const $adminBar = $('#wp-admin-bar-root-default').first()
    if (!$adminBar.length) return

    $(root).find('[data-daytidy-admin-bar-menu]').each(function()
    {
        const $menu = $(this)
        const markup = $menu.attr('data-daytidy-admin-bar-menu') || ''
        if (markup) $adminBar.append(markup)
        $menu.remove()
    })
}
