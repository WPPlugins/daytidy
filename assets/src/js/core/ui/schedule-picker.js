const { setBusy } = window.WebiliaUI.busy
import DayTidy from '../daytidy'
import { notice } from './notices'
import { mountBusyFeedback } from './busy-feedback'

const namespace = '.daytidySchedulePicker'

const pickerData = ($root) =>
{
    try
    {
        return JSON.parse($root.attr('data-daytidy-schedule-picker-data') || '{}') || {}
    }
    catch
    {
        return {}
    }
}

const data = ($root) => pickerData($root).days || {}

const messageText = (message) => String(message || '')
    .replace(/<[^>]*>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

const selected = ($root) =>
{
    const name = $root.attr('data-daytidy-schedule-picker-input-name') || ''
    if (!name)
    {
        const dateName = $root.attr('data-daytidy-schedule-picker-date-name') || ''
        const timeName = $root.attr('data-daytidy-schedule-picker-time-name') || ''
        if (!dateName || !timeName) return []

        const date = $root.find(`[data-daytidy-schedule-picker-inputs] input[name="${dateName}"]`).val() || ''
        const time = $root.find(`[data-daytidy-schedule-picker-inputs] input[name="${timeName}"]`).val() || ''
        if (!date || !time) return []

        const day = data($root)[date]
        const session = day && (day.sessions || []).find((candidate) => candidate.time === time)

        return session ? [session.value] : []
    }

    return $root.find(`[data-daytidy-schedule-picker-inputs] input[name="${name}"]`).map(function()
    {
        return jQuery(this).val()
    }).get().filter(Boolean)
}

const hasSelection = ($root) =>
{
    const inputName = $root.attr('data-daytidy-schedule-picker-input-name') || ''
    if (inputName) return selected($root).length > 0

    const dateName = $root.attr('data-daytidy-schedule-picker-date-name') || ''
    const timeName = $root.attr('data-daytidy-schedule-picker-time-name') || ''
    if (!dateName || !timeName) return false

    const date = $root.find(`[data-daytidy-schedule-picker-inputs] input[name="${dateName}"]`).val() || ''
    const time = $root.find(`[data-daytidy-schedule-picker-inputs] input[name="${timeName}"]`).val() || ''

    return Boolean(date && time)
}

const renderInputs = ($root, sessions, slot) =>
{
    const $inputs = $root.find('[data-daytidy-schedule-picker-inputs]').first().empty()
    const inputName = $root.attr('data-daytidy-schedule-picker-input-name') || ''
    const dateName = $root.attr('data-daytidy-schedule-picker-date-name') || ''
    const timeName = $root.attr('data-daytidy-schedule-picker-time-name') || ''
    const monthName = $root.attr('data-daytidy-schedule-picker-month-name') || ''

    if (dateName && timeName)
    {
        $inputs.append(jQuery('<input>', {type: 'hidden', name: dateName, value: slot ? slot.date : ''}))
        $inputs.append(jQuery('<input>', {type: 'hidden', name: timeName, value: slot ? slot.time : ''}))
    }
    else if (inputName)
    {
        const values = sessions.length ? sessions : ['']
        values.forEach((value) => $inputs.append(jQuery('<input>', {type: 'hidden', name: inputName, value})))
    }

    if (monthName)
    {
        $inputs.append(jQuery('<input>', {
            type: 'hidden',
            name: monthName,
            value: $root.attr('data-daytidy-schedule-picker-month') || ''
        }))
    }
}

const synchronizeMonth = ($root, monthName, month) =>
{
    const $container = $root.closest('.daytidy-manual-booking, [data-daytidy-booking-reschedule], form').first()
    const $scope = $container.length ? $container : $root.parent()

    $scope.find('[data-daytidy-schedule-picker]').each(function()
    {
        const $picker = jQuery(this)
        if (($picker.attr('data-daytidy-schedule-picker-month-name') || '') !== monthName) return

        $picker.attr('data-daytidy-schedule-picker-month', month)

        const $inputs = $picker.find('[data-daytidy-schedule-picker-inputs]').first()
        const $monthInputs = $inputs.find('input').filter(function()
        {
            return jQuery(this).attr('name') === monthName
        })

        if ($monthInputs.length) $monthInputs.val(month)
        else $inputs.append(jQuery('<input>', {type: 'hidden', name: monthName, value: month}))
    })
}

const notifyInputChange = ($root) =>
{
    const $inputs = $root.find('[data-daytidy-schedule-picker-inputs]').first()
    const $input = $inputs.find('input').first()
    if ($input.length)
    {
        $input.trigger('change')
        return
    }

    jQuery('<input>', {type: 'hidden'})
        .appendTo($inputs)
        .trigger('change')
        .remove()
}

const renderSummary = ($root, sessions) =>
{
    const $summary = $root.find('[data-daytidy-schedule-picker-summary]').first().empty()
    if (!$summary.length) return
    const iconClass = $root.attr('data-daytidy-icon-class') || 'daytidy-fe-icon'

    if (sessions.length)
    {
        $summary.append(jQuery('<p>', { 'class': window.daytidy.fe_classes['description--xs'] })
            .text(`${sessions.length} ${$summary.attr('data-daytidy-selected-summary-label') || ''}`))
    }

    sessions.forEach((value) =>
    {
        let label = pickerData($root).selected_summary?.[value] || value
        Object.values(data($root)).some((day) =>
        {
            const match = (day.sessions || []).find((session) => session.value === value)
            if (!match) return false
            label = `${day.label} · ${match.time_label || match.label}`
            return true
        })
        const $row = jQuery('<div>', {
            'class': 'daytidy-schedule-picker-selected-session'
        })
        const $icon = jQuery('<i>', {
            'class': `daytidy-schedule-picker-selected-session-icon daytidy-schedule-picker-selected-session-remove wui-icon ${iconClass} wui-icon--delete`,
            'data-daytidy-schedule-picker-remove': value,
            role: 'button',
            tabindex: 0,
            'aria-label': `${$summary.attr('data-daytidy-remove-session-label') || 'Remove selected session'}: ${label}`
        })
        $row.append(jQuery('<span>', {'class': 'wui daytidy-icon-scope'}).append($icon), jQuery('<span>', {'class': 'daytidy-schedule-picker-selected-session-label'}).text(label))
        $summary.append($row)
    })
}

const renderSlots = ($root, date) =>
{
    const days = data($root)
    const sessions = days[date] ? days[date].sessions || [] : []
    const picked = selected($root)
    const $slots = $root.find('[data-daytidy-schedule-picker-slots]').first().empty()

    if (!sessions.length)
    {
        $slots.text('No sessions are available on this date. Select another date to continue.')
        return
    }

    const heading = $root.attr('data-daytidy-schedule-picker-compact-time-labels') === '1'
        ? days[date].time_heading || days[date].label
        : days[date].label
    const titleClass = $root.attr('data-daytidy-schedule-picker-title-class') || window.daytidy.fe_classes.title
    $slots.append(jQuery('<h4>', {'class': `daytidy-schedule-picker-slots-title ${titleClass}`}).text(heading || date))
    const $list = jQuery('<div>', {'class': 'daytidy-cluster daytidy-schedule-picker-slot-list'})
    sessions.forEach((session) =>
    {
        const isSelected = picked.indexOf(session.value) !== -1
        const $button = jQuery('<button>', {
            type: 'button',
            'class': `daytidy-schedule-picker-slot${isSelected ? ' daytidy-is-selected' : ''}`,
            'data-daytidy-schedule-picker-slot': session.value,
            'data-daytidy-schedule-picker-slot-date': session.date,
            'data-daytidy-schedule-picker-slot-time': session.time,
            'aria-pressed': isSelected ? 'true' : 'false',
            'aria-label': session.label
        }).append(jQuery('<span>', {'class': 'daytidy-schedule-picker-checkbox', 'aria-hidden': 'true'}))
            .append(jQuery('<span>', {'class': 'daytidy-schedule-picker-slot-label'}).text($root.attr('data-daytidy-schedule-picker-compact-time-labels') === '1' ? session.time_label : session.label))
        $list.append(jQuery('<div>', {'class': 'daytidy-schedule-picker-slot-item'}).append($button))
    })
    $slots.append($list)
}

const replaceMonth = ($root, html) =>
{
    if (!html) return

    const $replacement = jQuery(html)
    $root.replaceWith($replacement)
    $replacement.trigger('daytidy:schedule-picker:change', [selected($replacement), { reason: 'month' }])
}

const loadMonth = ($root, month, daytidy) =>
{
    const action = $root.attr('data-daytidy-schedule-picker-action') || ''
    const monthName = $root.attr('data-daytidy-schedule-picker-month-name') || ''

    if (!action && monthName)
    {
        synchronizeMonth($root, monthName, month)
        notifyInputChange($root)
        return
    }

    if (!action) return

    const $form = $root.closest('form')
    if (!$form.length) return

    const request = new FormData($form.get(0))
    request.set('action', action)
    request.set('daytidy[schedule_month]', month)
    request.set('daytidy[schedule_picker_input_name]', $root.attr('data-daytidy-schedule-picker-input-name') || '')
    request.set('daytidy[schedule_picker_options]', JSON.stringify(pickerData($root).options || {}))
    request.set('daytidy[schedule_picker_multiple]', $root.attr('data-daytidy-schedule-picker-multiple') || '0')

    if ($root.closest('.daytidy-booking-module').length) mountBusyFeedback($root[0])
    setBusy($root[0], true, { controls: $root.find(':input').add($root.filter(':input')).get() })
    jQuery.ajax({
        type: 'POST',
        url: daytidy.get('ajaxurl'),
        data: request,
        processData: false,
        contentType: false,
        dataType: 'JSON'
    }).done((response) =>
    {
        if (response && response.success && response.data && response.data.html)
        {
            replaceMonth($root, response.data.html)
            return
        }

        $root.find('[data-daytidy-schedule-picker-message]').html(notice(messageText(response && response.message ? response.message : 'Calendar could not be loaded.'), 'danger'))
    }).fail(() =>
    {
        $root.find('[data-daytidy-schedule-picker-message]').html(notice('Calendar could not be loaded.', 'danger'))
    }).always(() => setBusy($root[0], false, { controls: $root.find(':input').add($root.filter(':input')).get() }))
}

export default function initSchedulePicker($)
{
    const daytidy = new DayTidy()

    $(document)
        .off(`click${namespace}`, '[data-daytidy-schedule-picker-day]')
        .on(`click${namespace}`, '[data-daytidy-schedule-picker-day]', function()
        {
            const $day = $(this)
            const $root = $day.closest('[data-daytidy-schedule-picker]')
            const date = $day.attr('data-daytidy-schedule-picker-day') || ''
            const currentDate = $root.find('[data-daytidy-schedule-picker-day].daytidy-is-selected').attr('data-daytidy-schedule-picker-day') || ''
            const multiple = $root.attr('data-daytidy-schedule-picker-multiple') === '1'
            const inputName = $root.attr('data-daytidy-schedule-picker-input-name') || ''
            const dateName = $root.attr('data-daytidy-schedule-picker-date-name') || ''
            const timeName = $root.attr('data-daytidy-schedule-picker-time-name') || ''
            const dateTimePicker = !inputName && dateName && timeName
            const selectedBefore = hasSelection($root)
            let selectionChanged = false

            if (!multiple && currentDate !== date && selectedBefore)
            {
                renderInputs($root, [])
                renderSummary($root, [])
                selectionChanged = true
            }

            if (dateTimePicker && (!selectedBefore || currentDate !== date))
            {
                renderInputs($root, [], {date, time: ''})
                selectionChanged = true
            }

            $root.find('[data-daytidy-schedule-picker-day]').removeClass('daytidy-is-selected').attr('aria-pressed', 'false')
            $day.addClass('daytidy-is-selected').attr('aria-pressed', 'true')
            renderSlots($root, date)
            if (selectionChanged)
            {
                $root.trigger('daytidy:schedule-picker:change', [[]])
                if (!$root.closest('[data-daytidy-appointments]').length) notifyInputChange($root)
            }
        })
        .off(`click${namespace}`, '[data-daytidy-schedule-picker-slot]')
        .on(`click${namespace}`, '[data-daytidy-schedule-picker-slot]', function()
        {
            const $slot = $(this)
            const $root = $slot.closest('[data-daytidy-schedule-picker]')
            const multiple = $root.attr('data-daytidy-schedule-picker-multiple') === '1'
            let values = selected($root)
            const value = $slot.attr('data-daytidy-schedule-picker-slot') || ''
            const position = values.indexOf(value)

            if (multiple)
            {
                if (position === -1) values.push(value)
                else values.splice(position, 1)
            }
            else values = [value]

            renderInputs($root, values, {
                date: $slot.attr('data-daytidy-schedule-picker-slot-date') || '',
                time: $slot.attr('data-daytidy-schedule-picker-slot-time') || ''
            })
            renderSummary($root, values)
            $root.find('[data-daytidy-schedule-picker-slot]').each(function()
            {
                const active = values.indexOf($(this).attr('data-daytidy-schedule-picker-slot') || '') !== -1
                $(this).toggleClass('daytidy-is-selected', active).attr('aria-pressed', active ? 'true' : 'false')
            })
            $root.trigger('daytidy:schedule-picker:change', [values])
            notifyInputChange($root)
        })
        .off(`click${namespace}`, '[data-daytidy-schedule-picker-remove]')
        .on(`click${namespace}`, '[data-daytidy-schedule-picker-remove]', function()
        {
            const $button = $(this)
            const $root = $button.closest('[data-daytidy-schedule-picker]')
            const value = $button.attr('data-daytidy-schedule-picker-remove') || ''
            const values = selected($root).filter((selectedValue) => selectedValue !== value)

            renderInputs($root, values)
            renderSummary($root, values)
            renderSlots($root, $root.find('[data-daytidy-schedule-picker-day].daytidy-is-selected').attr('data-daytidy-schedule-picker-day') || '')
            $root.trigger('daytidy:schedule-picker:change', [values])
            notifyInputChange($root)
        })
        .off(`keydown${namespace}`, '[data-daytidy-schedule-picker-remove][role="button"]')
        .on(`keydown${namespace}`, '[data-daytidy-schedule-picker-remove][role="button"]', function(event)
        {
            if (event.key !== 'Enter' && event.key !== ' ') return
            event.preventDefault()
            $(this).trigger('click')
        })
        .off(`click${namespace}`, '[data-daytidy-schedule-picker-prev]')
        .on(`click${namespace}`, '[data-daytidy-schedule-picker-prev]', function()
        {
            const $root = $(this).closest('[data-daytidy-schedule-picker]')
            const current = $root.attr('data-daytidy-schedule-picker-month') || ''
            const date = new Date(`${current}-01T12:00:00`)
            date.setMonth(date.getMonth() - 1)
            loadMonth($root, `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`, daytidy)
        })
        .off(`click${namespace}`, '[data-daytidy-schedule-picker-next]')
        .on(`click${namespace}`, '[data-daytidy-schedule-picker-next]', function()
        {
            const $root = $(this).closest('[data-daytidy-schedule-picker]')
            loadMonth($root, $root.attr('data-daytidy-schedule-picker-next-month') || '', daytidy)
        })
}
