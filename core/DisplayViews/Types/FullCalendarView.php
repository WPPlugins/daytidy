<?php
namespace DayTidy\DisplayViews\Types;

use DayTidy\DisplayViews\Query\OfferingSessionQuery;
use DateTime;

class FullCalendarView extends AbstractView
{
    public function render(): string
    {
        $display = $this->config['display']['full_calendar'] ?? [];

        return self::renderView('views.full-calendar.default', [
            'view_id' => $this->view_id,
            'config' => $this->config,
            'options' => [
                'defaultView' => $display['default_view'] ?? 'dayGridMonth',
                'enabledViews' => $display['enabled_views'] ?? ['dayGridMonth', 'timeGridWeek', 'timeGridDay'],
                'showSessionTime' => !empty($display['show_session_time']),
                'height' => $display['height'] ?? '',
                'aspectRatio' => $display['aspect_ratio'] ?? '1.35',
            ],
        ] + $this->requestArgs('daytidy-view-calendar-offerings'));
    }

    /**
     * @return mixed[]
     */
    public function offerings(DateTime $start, DateTime $end): array
    {
        return (new OfferingSessionQuery($this->config, $this->public_only))->calendar($start, $end);
    }

    /**
     * @param mixed $record
     * @return mixed[]
     */
    public function calendarSession($record): array
    {
        $item = $this->item($record);
        if (!$item) return [];

        return [
            'id' => (string) $item['id'],
            'title' => html_entity_decode((string) $item['title'], ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8'),
            'start' => $item['start']->format(DateTime::ATOM),
            'end' => $item['end']->format(DateTime::ATOM),
            'url' => $item['url'],
            'extendedProps' => [
                'target' => $item['target'],
                'datetime' => $item['datetime'],
                'image' => $item['image'],
            ],
        ];
    }
}
