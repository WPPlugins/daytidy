import initAppointments from './appointments'
import { controller, initControllers } from '../init-controllers'
import initColorPicker from './color-picker'
import initDisclosure from './disclosure'
import initImagePicker from './image-picker'
import initScrollableContent from './scrollable-content'
import initSchedulePicker from './schedule-picker'
import initToggles from './toggle'
import initVerticalTabs from './vertical-tabs'
import initWidgets from './widgets'

export function initUIControllers($, context = {})
{
    initControllers($, [
        controller('color-picker', initColorPicker),
        controller('disclosure', initDisclosure),
        controller('image-picker', initImagePicker),
        controller('scrollable-content', initScrollableContent),
        controller('schedule-picker', initSchedulePicker),
        controller('appointments', initAppointments),
        controller('toggles', initToggles),
        controller('vertical-tabs', initVerticalTabs),
        controller('widgets', initWidgets)
    ], context)
}

