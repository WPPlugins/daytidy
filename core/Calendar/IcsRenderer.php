<?php
namespace DayTidy\Calendar;

use DateTimeInterface;
use DateTimeImmutable;
use DateTimeZone;

class IcsRenderer
{
    /**
     * @param array<int, array<string, mixed>> $events
     */
    public function render(array $events, string $name = 'DayTidy Bookings'): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//DayTidy//Calendar Feed//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->text($name),
            'X-WR-TIMEZONE:UTC',
        ];

        foreach ($events as $event)
        {
            $event = $this->normalizeEvent($event);
            if (!$event) continue;

            /**
             * @param array<string, string> $event
             */
            $event = (array) apply_filters('DayTidy/F__DayTidy/Calendar/IcsRenderer__event/event', $event);

            $lines[] = 'BEGIN:VEVENT';
            foreach ($event as $key => $value)
            {
                if ($value === '') continue;

                $lines[] = strtoupper($key) . ':' . $value;
            }

            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'fold'], $lines)) . "\r\n";
    }

    public function date(DateTimeInterface $date): string
    {
        return (new DateTimeImmutable('@' . $date->getTimestamp()))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Ymd\THis\Z');
    }

    public function text(string $text): string
    {
        $text = str_replace("\\", "\\\\", $text);
        $text = str_replace(["\r\n", "\r", "\n"], '\\n', $text);
        $text = str_replace([',', ';'], ['\\,', '\\;'], $text);

        return $text;
    }

    /**
     * @param array<string, mixed> $event
     * @return array<string, string>
     */
    private function normalizeEvent(array $event): array
    {
        $start = $event['start'] ?? null;
        $end = $event['end'] ?? null;
        if (!$start instanceof DateTimeInterface || !$end instanceof DateTimeInterface) return [];

        $uid = (string) ($event['uid'] ?? '');
        $summary = (string) ($event['summary'] ?? '');
        if ($uid === '' || $summary === '') return [];

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $status = strtoupper((string) ($event['status'] ?? 'CONFIRMED'));
        if (!in_array($status, ['CONFIRMED', 'TENTATIVE', 'CANCELLED'], true)) $status = 'CONFIRMED';

        return [
            'uid' => $this->text($uid),
            'dtstamp' => $this->date($now),
            'dtstart' => $this->date($start),
            'dtend' => $this->date($end),
            'summary' => $this->text($summary),
            'description' => $this->text((string) ($event['description'] ?? '')),
            'status' => $status,
            'url' => esc_url_raw((string) ($event['url'] ?? '')),
        ];
    }

    private function fold(string $line): string
    {
        if (strlen($line) <= 75) return $line;

        $folded = '';
        while (strlen($line) > 75)
        {
            $folded .= substr($line, 0, 75) . "\r\n ";
            $line = substr($line, 75);
        }

        return $folded . $line;
    }
}
