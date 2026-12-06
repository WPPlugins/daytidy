<?php
namespace DayTidy;

final class TabSections
{
    /**
     * @param array<int, array<string, mixed>> $tabs
     * @param string[] $section_keys
     * @return array{primary: array<int, array<string, mixed>>, more: array<int, array<string, mixed>>}
     */
    public static function split(array $tabs, array $section_keys): array
    {
        $sections = ['primary' => [], 'more' => []];
        $keys = array_fill_keys($section_keys, true);

        foreach ($tabs as $tab)
        {
            $section = isset($keys[$tab['key'] ?? '']) ? 'more' : 'primary';
            $sections[$section][] = $tab;
        }

        return $sections;
    }

    /**
     * @param array<int, array<string, mixed>> $tabs
     */
    public static function contains(array $tabs, string $selected): bool
    {
        foreach ($tabs as $tab)
        {
            if (($tab['key'] ?? '') === $selected) return true;
        }

        return false;
    }
}
