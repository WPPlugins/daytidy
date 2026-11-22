const namespace = '.daytidyAppointments'

export default function initAppointments($)
{
    const mode = ($root) => $root.find('[data-appointment-mode]:checked, input[type="hidden"][data-appointment-mode]').val() || 'separate'
    const refresh = ($root, focusMode = null) =>
    {
        const $module = $root.closest('.daytidy-booking-module')
        if ($module.length) $module.trigger('daytidy:appointments:refresh', [focusMode])
        else $root.find(':input[name]').first().trigger('change')
    }
    const clear = ($root) =>
    {
        $root.find('input[name$="[start]"], [data-appointment-assigned]').val('')
    }
    $(document).off(`change${namespace}`, '[data-appointment-mode], [data-appointment-staff], [data-appointment-common-staff]')
        .on(`change${namespace}`, '[data-appointment-mode], [data-appointment-staff], [data-appointment-common-staff]', function(event)
        {
            const $input = $(this)
            const $root = $input.closest('[data-daytidy-appointments]')
            event.stopPropagation()
            if ($input.is('[data-appointment-common-staff]'))
                $root.find('[data-appointment-preferred]').val($input.val())
            if ($input.is('[data-appointment-staff]') && mode($root) === 'separate')
                clear($input.closest('[data-appointment-item]'))
            else clear($root)
            refresh($root, $input.is('[data-appointment-mode]') ? mode($root) : null)
        })
    $(document).off(`click${namespace}`, '[data-appointment-move]')
        .on(`click${namespace}`, '[data-appointment-move]', function()
        {
            const $item = $(this).closest('[data-appointment-item]')
            const $root = $item.closest('[data-daytidy-appointments]')
            if ($(this).attr('data-appointment-move') === 'up') $item.insertBefore($item.prev('[data-appointment-item]'))
            else $item.insertAfter($item.next('[data-appointment-item]'))
            clear($root)
            refresh($root)
        })
    $(document).off(`daytidy:schedule-picker:change${namespace}`, '[data-daytidy-appointments] [data-daytidy-schedule-picker]')
        .on(`daytidy:schedule-picker:change${namespace}`, '[data-daytidy-appointments] [data-daytidy-schedule-picker]', function(event, values, context)
        {
            if (context?.reason === 'month') return
            const $picker = $(this)
            const $root = $picker.closest('[data-daytidy-appointments]')
            const $item = $picker.closest('[data-appointment-item]')
            $item.find('[data-appointment-assigned]').val('')
            if (mode($root) !== 'separate')
                clear($root.find('[data-appointment-item]').not($item))
            $root.find('[data-appointment-summary]').addClass('daytidy-is-hidden')
            if (values?.length && $root.closest('.daytidy-booking-module').length) refresh($root)
        })
}
