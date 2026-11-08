import { initFormControllers } from './core/forms'
import { initUIControllers } from './core/ui'
import DayTidy from './core/daytidy'

window.DayTidyFrontend.register('forms', ($, context) =>
{
    initFormControllers($, new DayTidy(), context)
    initUIControllers($, context)
})
