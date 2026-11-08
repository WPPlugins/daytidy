<?php
namespace DayTidy\Data;

class Fees
{
    const PERCENTAGE = 'percentage';
    const PER_OPTION = 'per-option';
    const PER_BOOKING = 'per-booking';
    const PER_SESSION = 'per-session';

    /**
     * @return string[]
     */
    public static function types(): array
    {
        return (array) apply_filters('DayTidy/F__DayTidy/Data/Fees__types/types', [
            self::PERCENTAGE => esc_html__('% of Booking Total', 'daytidy'),
            self::PER_OPTION => esc_html__('Flat Fee (Per Option)', 'daytidy'),
            self::PER_BOOKING => esc_html__('Flat Fee (Per Booking)', 'daytidy'),
            self::PER_SESSION => esc_html__('Flat Fee (Per Session)', 'daytidy'),
        ]);
    }
}
