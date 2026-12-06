import './frontend/dashboard/editor'
import { initDashboardNav } from './core/ui/dashboard-nav'
import initOfferingResourceDrafts from './core/ui/offering-resource-drafts'
import initSingleOfferingSettings from './backend/single-offering'

window.DayTidyFrontend.register('dashboard-editor', ($, { root }) =>
{
    initDashboardNav()
    initOfferingResourceDrafts($, root)
    initSingleOfferingSettings($, { root })
    $(root).find('[data-daytidy-dashboard-editor-nonce]').addBack('[data-daytidy-dashboard-editor-nonce]').each(function()
    {
        $(this).closest('.daytidy-dashboard').daytidyDashboardOfferingEditor({ nonce: $(this).attr('data-daytidy-dashboard-editor-nonce') })
    })
})

window.DayTidyFrontend.register('dashboard-resources', ($, { root }) =>
{
    initDashboardNav()
    initOfferingResourceDrafts($, root)
})
