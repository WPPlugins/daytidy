<?php
namespace DayTidy\Data;

class BookingProgressStyles
{
    public const HORIZONTAL_1 = 'horizontal-1';
    public const HORIZONTAL_2 = 'horizontal-2';
    public const VERTICAL_1 = 'vertical-1';

    /**
     * @return array<string, string>
     */
    public static function get(): array
    {
        return [
            self::HORIZONTAL_1 => esc_html__('Horizontal 1', 'daytidy'),
            self::HORIZONTAL_2 => esc_html__('Horizontal 2', 'daytidy'),
            self::VERTICAL_1 => esc_html__('Vertical 1', 'daytidy'),
        ];
    }

    /**
     * @param mixed $style
     */
    public static function normalize($style): ?string
    {
        return in_array($style, [self::HORIZONTAL_1, self::HORIZONTAL_2, self::VERTICAL_1], true) ? $style : null;
    }
}
