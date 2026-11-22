import { Calendar } from '@fullcalendar/core'
import dayGridPlugin from '@fullcalendar/daygrid'
import timeGridPlugin from '@fullcalendar/timegrid'

const ajaxUrl = () => daytidy.ajaxurl || ajaxurl

const parseCalendarOptions = ($calendar) =>
{
    try
    {
        return JSON.parse($calendar.attr('data-daytidy-calendar-options') || '{}')
    }
    catch
    {
        return {}
    }
}

const calendarHeaderViews = (views) =>
{
    const enabled = Array.isArray(views) && views.length ? views : ['dayGridMonth', 'timeGridWeek', 'timeGridDay']

    return enabled.join(',')
}

const fitPopoverInViewport = ($calendar) =>
{
    const popover = $calendar.find('.fc-more-popover').get(0)
    if (!popover) return

    const padding = 8
    const view = $calendar.find('.fc-view').get(0)
    const viewBounds = view && view.getBoundingClientRect()
    popover.style.transform = ''

    const bounds = popover.getBoundingClientRect()
    const top = Math.min(Math.max(bounds.top, padding), Math.max(padding, window.innerHeight - padding - bounds.height))
    const leftEdge = Math.max(padding, viewBounds ? viewBounds.left + padding : padding)
    const rightEdge = Math.min(window.innerWidth - padding, viewBounds ? viewBounds.right - padding : window.innerWidth - padding)
    const left = Math.min(Math.max(bounds.left, leftEdge), Math.max(leftEdge, rightEdge - bounds.width))
    popover.style.transform = `translate(${left - bounds.left}px, ${top - bounds.top}px)`
}

const originalPosition = (element) =>
({ start: parseFloat(element.style.top), end: -parseFloat(element.style.bottom) })

const resetTimeGridSlotHeights = (root) =>
{
    root.querySelectorAll('.fc-timegrid-slot-lane').forEach((slot) => { slot.style.removeProperty('height') })
}

// FullCalendar positions concurrent time grid events in columns; keep its time axis and stack event rows within each affected slot.
const stackTimeGridEvents = (root) =>
{
    if (!root.querySelector('.fc-timegrid')) return

    const slots = [...root.querySelectorAll('.fc-timegrid-slot-lane')]
    resetTimeGridSlotHeights(root)
    const firstColumn = root.querySelector('.fc-timegrid-col-events')
    if (!firstColumn) return

    const columnTop = firstColumn.getBoundingClientRect().top
    const rows = slots.map((element) =>
    {
        const bounds = element.getBoundingClientRect()
        return { element, start: bounds.top - columnTop, height: bounds.height, growth: 0 }
    })
    const rowGap = 4
    const slotGrowth = new Map()
    const columns = []
    root.querySelectorAll('.fc-timegrid-col-events').forEach((column) =>
    {
        column.querySelectorAll('.daytidy-timegrid-stacked-event, .daytidy-timegrid-stacked-more').forEach((element) =>
        {
            element.classList.remove('daytidy-timegrid-stacked-event', 'daytidy-timegrid-stacked-more')
            element.style.removeProperty('--daytidy-stack-top')
        })

        const events = [...column.querySelectorAll(':scope > .fc-timegrid-event-harness')]
            .map((element) => ({ element, ...originalPosition(element) }))
            .sort((a, b) => a.start - b.start || a.end - b.end)
        const moreLinks = [...column.querySelectorAll(':scope > .fc-timegrid-more-link')]
            .map((element) => ({ element, ...originalPosition(element) }))
        const groups = []

        events.forEach((event) =>
        {
            const group = groups[groups.length - 1]
            if (group && event.start < group.end)
            {
                group.events.push(event)
                group.end = Math.max(group.end, event.end)
            }
            else groups.push({ start: event.start, end: event.end, events: [event] })
        })

        groups.forEach((group) =>
        {
            group.moreLinks = moreLinks.filter((link) => link.start >= group.start && link.start < group.end)
            const items = [...group.events, ...group.moreLinks]
            let requiredHeight = 0
            items.forEach(({ element }, index) =>
            {
                element.style.setProperty('--daytidy-stack-top', `${group.start}px`)
                element.classList.add(element.classList.contains('fc-timegrid-more-link') ? 'daytidy-timegrid-stacked-more' : 'daytidy-timegrid-stacked-event')
                requiredHeight += element.getBoundingClientRect().height + (index ? rowGap : 0)
            })

            if (requiredHeight <= group.end - group.start) return

            const row = rows.find((slot) => slot.start <= group.start && group.start < slot.start + slot.height)
            if (!row) return

            const covered = Math.min(group.end, row.start + row.height) - group.start
            const fraction = Math.max(covered / row.height, 0.25)
            const growth = Math.ceil((requiredHeight - (group.end - group.start) + rowGap) / fraction)
            slotGrowth.set(row, Math.max(slotGrowth.get(row) || 0, growth))
        })

        columns.push({ groups })
    })

    rows.forEach((row) =>
    {
        row.growth = slotGrowth.get(row) || 0
        if (row.growth) row.element.style.height = `${row.height + row.growth}px`
    })

    const positionWithGrowth = (position) =>
    {
        let offset = 0
        rows.forEach((row) =>
        {
            if (position >= row.start + row.height) offset += row.growth
            else if (position > row.start) offset += row.growth * (position - row.start) / row.height
        })
        return position + offset
    }

    columns.forEach(({ groups }) =>
    {
        let visualEnd = 0
        groups.forEach((group) =>
        {
            let nextTop = Math.max(positionWithGrowth(group.start), visualEnd)
            const items = [...group.events, ...group.moreLinks]
            items.forEach(({ element, start }) =>
            {
                nextTop = Math.max(positionWithGrowth(start), nextTop)
                element.style.setProperty('--daytidy-stack-top', `${nextTop}px`)
                nextTop += element.getBoundingClientRect().height + rowGap
            })
            visualEnd = Math.max(positionWithGrowth(group.end), nextTop)
        })
    })
}

const initCalendars = ($, { root: scope = document } = {}) =>
{
    $(scope).find('[data-daytidy-full-calendar]').addBack('[data-daytidy-full-calendar]').each(function()
    {
        const $calendar = $(this)
        const root = $calendar.find('[data-daytidy-calendar-root]').get(0)

        if (!root || $calendar.data('daytidyCalendarReady')) return
        $calendar.data('daytidyCalendarReady', true)

        const options = parseCalendarOptions($calendar)
        root.addEventListener('click', (event) =>
        {
            // FullCalendar measures the next view during its button handler.
            if (event.target.closest('.fc-header-toolbar .fc-button')) resetTimeGridSlotHeights(root)
        }, true)
        let stackFrame = 0
        const scheduleTimeGridStack = () =>
        {
            if (stackFrame) cancelAnimationFrame(stackFrame)
            stackFrame = requestAnimationFrame(() =>
            {
                stackFrame = 0
                stackTimeGridEvents(root)
            })
        }
        const calendar = new Calendar(root, {
            plugins: [dayGridPlugin, timeGridPlugin],
            initialView: options.defaultView || 'dayGridMonth',
            firstDay: 1,
            headerToolbar: {
                start: 'today prev,next',
                center: 'title',
                end: calendarHeaderViews(options.enabledViews)
            },
            buttonText: {
                today: 'Today',
                month: 'Month',
                week: 'Week',
                day: 'Day'
            },
            dayMaxEvents: 2,
            views: {
                dayGridMonth: { displayEventTime: false },
                timeGridWeek: { eventMaxStack: 2, slotEventOverlap: false, displayEventTime: false },
                timeGridDay: { eventMaxStack: 2, slotEventOverlap: false, displayEventTime: false }
            },
            eventDidMount: scheduleTimeGridStack,
            moreLinkDidMount: scheduleTimeGridStack,
            datesSet: scheduleTimeGridStack,
            viewWillUnmount: () => resetTimeGridSlotHeights(root),
            moreLinkContent: (info) => `+${info.num} more`,
            displayEventTime: options.showSessionTime === true,
            height: options.height || 'auto',
            aspectRatio: parseFloat(options.aspectRatio || '1.35') || 1.35,
            moreLinkClick: () =>
            {
                requestAnimationFrame(() => requestAnimationFrame(() => fitPopoverInViewport($calendar)))

                return 'popover'
            },
            events: (fetchInfo, successCallback, failureCallback) =>
            {
                $.ajax({
                    type: 'POST',
                    url: ajaxUrl(),
                    dataType: 'JSON',
                    data: {
                        action: $calendar.attr('data-daytidy-view-action'),
                        _wpnonce: $calendar.attr('data-daytidy-view-nonce'),
                        daytidy: {
                            view_id: $calendar.attr('data-daytidy-view-id'),
                            start: fetchInfo.startStr,
                            end: fetchInfo.endStr
                        }
                    }
                })
                    .done((response) =>
                    {
                        if (response.success === 1 && response.data && Array.isArray(response.data.offerings))
                        {
                            successCallback(response.data.offerings)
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
                if (!info.event.url) return
                if (info.event.extendedProps.target !== '_blank') return

                info.jsEvent.preventDefault()
                window.open(info.event.url, '_blank', 'noopener')
            }
        })

        calendar.render()

        if (typeof ResizeObserver !== 'undefined')
        {
            let previousWidth
            const observer = new ResizeObserver(([entry]) =>
            {
                const width = entry.contentRect.width
                if (width === previousWidth) return
                previousWidth = width
                if (!width) return

                resetTimeGridSlotHeights(root)
                calendar.updateSize()
                scheduleTimeGridStack()
                fitPopoverInViewport($calendar)
            })
            observer.observe(root)
        }
        else
        {
            window.addEventListener('resize', () =>
            {
                resetTimeGridSlotHeights(root)
                scheduleTimeGridStack()
            })
        }
    })
}

export default initCalendars
