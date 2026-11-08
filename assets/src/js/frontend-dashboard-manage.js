import './frontend/dashboard/manage'
import { initDashboardNav } from './core/ui/dashboard-nav'

window.DayTidyFrontend.register('dashboard-manage', ($, { root }) =>
{
    initDashboardNav()
    $(root).find('[data-daytidy-dashboard-manage-nonce]').addBack('[data-daytidy-dashboard-manage-nonce]').each(function()
    {
        $(this).daytidyDashboardOfferingManage({ nonce: $(this).attr('data-daytidy-dashboard-manage-nonce') })
    })
})
