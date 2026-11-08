import { notice } from '../core/ui/notices'
const { setBusy } = window.WebiliaUI.busy
import { Calendar } from '@fullcalendar/core'
import dayGridPlugin from '@fullcalendar/daygrid'
import timeGridPlugin from '@fullcalendar/timegrid'

const calendarViews = {
    month: 'dayGridMonth',
    week: 'timeGridWeek',
    day: 'timeGridDay'
}

const viewModes = {
    dayGridMonth: 'month',
    timeGridWeek: 'week',
    timeGridDay: 'day'
}

const modalSelector = '#daytidy-booking-calendar-detail-modal'

const ajaxUrl = () => daytidy.ajaxurl || ajaxurl

const statusErrorMessage = () => (daytidy.i18n && daytidy.i18n.error) || 'Booking status could not be updated.'

const calendarView = (mode) => calendarViews[mode] || calendarViews.month

const calendarContentHeight = (mode) => ({ week: 418, day: 344 })[mode] || 'auto'

const calendarMode = (view) => viewModes[view] || 'month'

const revealOperations = ($operations) =>
{
    $operations
        .removeClass('daytidy-is-hidden')
        .attr('aria-hidden', 'false')
}

const placeOperations = ($operations) =>
{
    const $wrap = jQuery('.post-type-daytidy-booking .wrap').first()
    if (!$wrap.length || $operations.parent().is($wrap))
    {
        revealOperations($operations)
        return
    }

    const $headerEnd = $wrap.children('.wp-header-end').first()
    const $titleAction = $wrap.children('.page-title-action').last()
    const $heading = $wrap.children('.wp-heading-inline').last()
    const $target = $headerEnd.length ? $headerEnd : ($titleAction.length ? $titleAction : $heading)

    if ($target.length)
    {
        $operations.detach().insertAfter($target)
        revealOperations($operations)
        return
    }

    $wrap.prepend($operations.detach())
    revealOperations($operations)
}

const setToggleState = ($buttons, attribute, value) =>
{
    $buttons.each(function()
    {
        const $button = jQuery(this)
        const active = $button.attr(attribute) === value

        $button
            .toggleClass('daytidy-is-active', active)
            .attr('aria-pressed', active ? 'true' : 'false')
    })
}

const setListVisibility = (visible) =>
{
    jQuery('body').toggleClass('daytidy-bookings-view-calendar', !visible)

    jQuery('#posts-filter, .post-type-daytidy-booking .subsubsub')
        .toggleClass('daytidy-is-hidden', !visible)
        .attr('aria-hidden', visible ? 'false' : 'true')
}

const savePreferences = ($operations, view, mode) =>
{
    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl(),
        dataType: 'JSON',
        data: {
            action: $operations.attr('data-daytidy-bookings-preferences-action'),
            _wpnonce: $operations.attr('data-daytidy-bookings-nonce'),
            daytidy_admin_bookings: {
                view,
                mode
            }
        }
    })
}

const statusOptions = ($operations) =>
{
    const cached = $operations.data('daytidyBookingsStatusOptions')
    if (cached) return cached

    let options

    try
    {
        options = JSON.parse($operations.attr('data-daytidy-bookings-status-options') || '{}') || {}
    }
    catch
    {
        options = {}
    }

    $operations.data('daytidyBookingsStatusOptions', options)

    return options
}

const statusValue = (value) => String(typeof value === 'undefined' || value === null ? '' : value)

const statusSelect = ($, item, options) =>
{
    const control = item.control || {}
    const dimension = statusValue(control.dimension)
    const current = statusValue(control.value)
    const choices = Array.isArray(options[dimension]) ? options[dimension] : []
    const $select = $('<select/>', {
        class: `wui-select daytidy-select ${daytidy.admin_classes.fields} daytidy-bookings-detail-status-select`,
        id: `daytidy-bookings-detail-status-${dimension}`,
        'data-daytidy-bookings-status-control': '1',
        'data-daytidy-bookings-status-dimension': dimension,
        'data-daytidy-bookings-status-current': current
    })
    let hasCurrent = false

    choices.forEach((choice) =>
    {
        const value = statusValue(choice.value)
        const label = statusValue(choice.label || value)

        $('<option/>', {
            value
        })
            .text(label)
            .prop('selected', value === current)
            .appendTo($select)

        if (value === current) hasCurrent = true
    })

    if (!hasCurrent && current !== '')
    {
        $('<option/>', {
            value: current
        })
            .text(item.value || current)
            .prop('selected', true)
            .appendTo($select)
    }

    return $select
}

const detailRow = ($, item, options) =>
{
    const $value = $('<td/>')

    if (item.control && item.control.dimension)
    {
        $value.append(statusSelect($, item, options))
    }
    else
    {
        $value.text(item.value || '')
    }

    const $term = $('<th/>', {scope: 'row'})

    if (item.control && item.control.dimension)
    {
        $('<label/>', {
            class: daytidy.admin_classes['fields-label'],
            for: `daytidy-bookings-detail-status-${statusValue(item.control.dimension)}`
        }).text(item.label || '').appendTo($term)
    }
    else
    {
        $term.text(item.label || '')
    }

    return $('<tr/>', {
        class: 'daytidy-bookings-detail-row'
    }).append(
        $term,
        $value
    )
}

const setDetailMessage = ($modal, message = '', type = 'error') =>
{
    const $message = $modal.find('[data-daytidy-bookings-detail-message]')
    if (!$message.length) return

    $message
        .toggleClass('daytidy-is-hidden', !message)
        .toggleClass('daytidy-is-error', !!message && type === 'error')
        .toggleClass('daytidy-is-success', !!message && type === 'success')

    if (message)
    {
        $message.html(notice(message, type || 'danger', { rich: true }))
        return
    }

    $message.empty()
}

const updateEventStatusDetails = (event, statuses) =>
{
    if (!event) return

    const props = event.extendedProps || {}
    const details = Array.isArray(props.details) ? props.details : []
    const updatedDetails = details.map((item) =>
    {
        if (!item || !item.control || !statuses[item.control.dimension]) return item

        const status = statuses[item.control.dimension]

        return Object.assign({}, item, {
            value: statusValue(status.label || item.value),
            control: Object.assign({}, item.control, {
                value: statusValue(status.value)
            })
        })
    })

    event.setExtendedProp('details', updatedDetails)
}

const matchingBookingEvents = (calendar, bookingId) =>
{
    if (!calendar || !bookingId || typeof calendar.getEvents !== 'function') return []

    return calendar.getEvents().filter((event) =>
    {
        const props = event && event.extendedProps ? event.extendedProps : {}

        return parseInt(props.bookingId, 10) === bookingId
    })
}

const syncBookingStatus = ($, $modal, calendar, event, data) =>
{
    const payload = data || {}
    const statuses = payload.statuses && typeof payload.statuses === 'object' ? payload.statuses : {}
    const props = event && event.extendedProps ? event.extendedProps : {}
    const bookingId = parseInt(props.bookingId, 10)
    const events = matchingBookingEvents(calendar, bookingId)
    const statusEvents = events.length ? events : [event].filter(Boolean)

    statusEvents.forEach((statusEvent) =>
    {
        if (Array.isArray(payload.classNames))
        {
            statusEvent.setProp('classNames', payload.classNames)
        }

        updateEventStatusDetails(statusEvent, statuses)
    })

    Object.keys(statuses).forEach((dimension) =>
    {
        const status = statuses[dimension] || {}
        const value = statusValue(status.value)

        $modal.find('[data-daytidy-bookings-status-control]').each(function()
        {
            const $control = $(this)
            if ($control.attr('data-daytidy-bookings-status-dimension') !== dimension) return

            $control
                .val(value)
                .attr('data-daytidy-bookings-status-current', value)
        })
    })

    setDetailMessage($modal)
}

const updateBookingStatus = ($, $operations, state, $control) =>
{
    const $modal = $(modalSelector)
    const event = $modal.data('daytidyBookingsEvent')
    const props = event && event.extendedProps ? event.extendedProps : {}
    const bookingId = parseInt(props.bookingId, 10)
    const previous = statusValue($control.attr('data-daytidy-bookings-status-current'))
    const dimension = statusValue($control.attr('data-daytidy-bookings-status-dimension'))
    const status = statusValue($control.val())

    if (!bookingId || !dimension || status === previous) return

    setDetailMessage($modal)

    $control
        .prop('disabled', true)
        .attr('aria-busy', 'true')

    $.ajax({
        type: 'POST',
        url: ajaxUrl(),
        dataType: 'JSON',
        data: {
            action: $operations.attr('data-daytidy-bookings-status-action'),
            _wpnonce: $operations.attr('data-daytidy-bookings-nonce'),
            daytidy_admin_bookings: {
                booking_id: bookingId,
                dimension,
                status
            }
        }
    })
        .done((response) =>
        {
            if (response && response.success === 1 && response.data)
            {
                syncBookingStatus($, $modal, state.calendar, event, response.data)
                return
            }

            $control.val(previous)
            setDetailMessage(
                $modal,
                response && response.message ? response.message : statusErrorMessage()
            )
        })
        .fail(() =>
        {
            $control.val(previous)
            setDetailMessage($modal, statusErrorMessage())
        })
        .always(() =>
        {
            $control
                .prop('disabled', false)
                .removeAttr('aria-busy')
        })
}

const renderDetails = ($, $operations, event) =>
{
    const props = event.extendedProps || {}
    const details = Array.isArray(props.details) ? props.details : []
    const $modal = $(modalSelector)
    const options = statusOptions($operations)

    $modal.find('[data-daytidy-bookings-detail-body]')
        .empty()
        .append(
            $('<div/>', {
                class: 'daytidy-bookings-detail-message daytidy-is-hidden',
                'data-daytidy-bookings-detail-message': '1',
                role: 'status',
                'aria-live': 'polite'
            }),
            $('<table/>', {
                class: 'daytidy-admin-table daytidy-bookings-detail-list'
            }).append($('<tbody/>').append(details.map((item) => detailRow($, item, options))))
        )

    $modal.data('daytidyBookingsEvent', event)

    $modal.find('[data-daytidy-bookings-detail-link]')
        .attr('href', props.editUrl || '#')
        .toggleClass('daytidy-is-disabled', !props.editUrl)
        .attr('aria-disabled', props.editUrl ? 'false' : 'true')
}

const eventContent = (info) =>
{
    const wrapper = document.createElement('div')
    const time = document.createElement('div')
    const title = document.createElement('div')

    wrapper.className = 'daytidy-bookings-calendar-event'
    time.className = 'daytidy-bookings-calendar-event-time'
    title.className = 'daytidy-bookings-calendar-event-title'

    time.textContent = info.timeText || ''
    title.textContent = info.event.title

    if (time.textContent) wrapper.append(time)
    wrapper.append(title)
    wrapper.title = [time.textContent, title.textContent].filter(Boolean).join(' ')

    return {
        domNodes: [wrapper]
    }
}

const initCalendar = ($, $operations, state) =>
{
    const root = $operations.find('[data-daytidy-bookings-calendar]').get(0)
    if (!root || state.calendar) return state.calendar

    const $panel = $operations.find('[data-daytidy-bookings-calendar-panel]')

    state.calendar = new Calendar(root, {
        plugins: [dayGridPlugin, timeGridPlugin],
        initialView: calendarView(state.mode),
        views: {
            timeGridWeek: {
                slotDuration: '01:00:00',
                scrollTime: '07:00:00',
                dayHeaderFormat: { weekday: 'short', month: 'numeric', day: 'numeric' },
                eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                eventMinHeight: 36
            },
            timeGridDay: {
                dayHeaders: false,
                slotDuration: '01:00:00',
                scrollTime: '08:00:00',
                eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                eventMinHeight: 32
            }
        },
        headerToolbar: {
            start: 'prev,next today',
            center: 'title',
            end: ''
        },
        contentHeight: calendarContentHeight(state.mode),
        nowIndicator: true,
        displayEventTime: true,
        eventContent,
        loading: (busy) =>
        {
            setBusy($panel[0], busy, {
                disableControls: false
            })
        },
        datesSet: (info) =>
        {
            const mode = calendarMode(info.view.type)
            state.mode = mode
            $operations.attr('data-daytidy-bookings-mode', mode)
            if (mode === 'day')
            {
                root.setAttribute('data-daytidy-day-label', state.calendar.formatDate(info.start, { weekday: 'long' }))
                root.setAttribute('role', 'region')
                root.setAttribute('aria-label', info.view.title)
            }
            else
            {
                root.removeAttribute('data-daytidy-day-label')
                root.removeAttribute('role')
                root.removeAttribute('aria-label')
            }
            setToggleState(
                $operations.find('[data-daytidy-bookings-mode-button]'),
                'data-daytidy-bookings-mode-button',
                mode
            )
        },
        events: (fetchInfo, successCallback, failureCallback) =>
        {
            $.ajax({
                type: 'POST',
                url: ajaxUrl(),
                dataType: 'JSON',
                data: {
                    action: $operations.attr('data-daytidy-bookings-events-action'),
                    _wpnonce: $operations.attr('data-daytidy-bookings-nonce'),
                    daytidy_admin_bookings: {
                        start: fetchInfo.startStr,
                        end: fetchInfo.endStr
                    }
                }
            })
                .done((response) =>
                {
                    if (response.success === 1 && response.data && Array.isArray(response.data.events))
                    {
                        $operations.find('[data-daytidy-bookings-calendar-limit]')
                            .toggleClass('daytidy-is-hidden', response.data.has_more !== true)

                        successCallback(response.data.events)
                        return
                    }

                    failureCallback()
                })
                .fail(() =>
                {
                    failureCallback()
                })
        },
        eventClick: (info) =>
        {
            info.jsEvent.preventDefault()
            renderDetails($, $operations, info.event)

            if (window.WebiliaUI?.modal)
            {
                info.el.focus()
                window.WebiliaUI.modal.open(modalSelector)
            }
        }
    })

    state.calendar.render()

        root.querySelector('.fc-toolbar-title')?.classList.add(daytidy.admin_classes['title--lg'])

    return state.calendar
}

const applyView = ($, $operations, state, view, persist = true) =>
{
    state.view = view === 'calendar' ? 'calendar' : 'table'
    $operations.attr('data-daytidy-bookings-view', state.view)

    const calendarActive = state.view === 'calendar'
    setListVisibility(!calendarActive)

    $operations.find('[data-daytidy-bookings-calendar-panel]')
        .toggleClass('daytidy-is-hidden', !calendarActive)

    $operations.find('.daytidy-bookings-mode-toggle')
        .toggleClass('daytidy-is-hidden', !calendarActive)

    setToggleState(
        $operations.find('[data-daytidy-bookings-view-button]'),
        'data-daytidy-bookings-view-button',
        state.view
    )

    if (calendarActive)
    {
        const calendar = initCalendar($, $operations, state)

        if (calendar)
        {
            calendar.changeView(calendarView(state.mode))
            window.setTimeout(() => calendar.updateSize(), 0)
        }
    }

    if (persist) savePreferences($operations, state.view, state.mode)
}

const applyMode = ($, $operations, state, mode, persist = true) =>
{
    state.mode = calendarViews[mode] ? mode : 'month'
    $operations.attr('data-daytidy-bookings-mode', state.mode)

    setToggleState(
        $operations.find('[data-daytidy-bookings-mode-button]'),
        'data-daytidy-bookings-mode-button',
        state.mode
    )

    if (state.calendar)
    {
        state.calendar.setOption('contentHeight', calendarContentHeight(state.mode))
        state.calendar.changeView(calendarView(state.mode))
    }
    if (persist) savePreferences($operations, state.view, state.mode)
}

export default function initBookingsOperations($)
{
    $('[data-daytidy-bookings-operations]').each(function()
    {
        const $operations = $(this)
        if ($operations.data('daytidyBookingsOperationsReady')) return

        $operations.data('daytidyBookingsOperationsReady', true)
        placeOperations($operations)

        const state = {
            view: $operations.attr('data-daytidy-bookings-view') || 'table',
            mode: $operations.attr('data-daytidy-bookings-mode') || 'month',
            calendar: null
        }

        $operations
            .off('click.daytidyBookingsView')
            .on('click.daytidyBookingsView', '[data-daytidy-bookings-view-button]', function()
            {
                applyView($, $operations, state, $(this).attr('data-daytidy-bookings-view-button'))
            })
            .off('click.daytidyBookingsMode')
            .on('click.daytidyBookingsMode', '[data-daytidy-bookings-mode-button]', function()
            {
                applyMode($, $operations, state, $(this).attr('data-daytidy-bookings-mode-button'))
            })

        $(modalSelector)
            .off('change.daytidyBookingsStatus')
            .on('change.daytidyBookingsStatus', '[data-daytidy-bookings-status-control]', function()
            {
                updateBookingStatus($, $operations, state, $(this))
            })

        applyMode($, $operations, state, state.mode, false)
        applyView($, $operations, state, state.view, false)
    })
}
