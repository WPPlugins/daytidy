<?php
namespace DayTidy\Calendar;

trait QueryInput
{
    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_scalar($value) ? sanitize_text_field(wp_unslash((string) $value)) : '';
    }

    private function queryId(string $key): int
    {
        $value = $_GET[$key] ?? 0;

        return is_scalar($value) ? absint(wp_unslash((string) $value)) : 0;
    }
}
