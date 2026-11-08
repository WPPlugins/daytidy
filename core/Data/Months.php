<?php
namespace DayTidy\Data;

class Months
{
    const JANUARY = 1;
    const FEBRUARY = 2;
    const MARCH = 3;
    const APRIL = 4;
    const MAY = 5;
    const JUNE = 6;
    const JULY = 7;
    const AUGUST = 8;
    const SEPTEMBER = 9;
    const OCTOBER = 10;
    const NOVEMBER = 11;
    const DECEMBER = 12;

    /**
     * @return array<string>
     */
    public static function get(): array
    {
        $months = [
            Months::JANUARY => esc_html__('January', 'daytidy'),
            Months::FEBRUARY => esc_html__('February', 'daytidy'),
            Months::MARCH => esc_html__('March', 'daytidy'),
            Months::APRIL => esc_html__('April', 'daytidy'),
            Months::MAY => esc_html__('May', 'daytidy'),
            Months::JUNE => esc_html__('June', 'daytidy'),
            Months::JULY => esc_html__('July', 'daytidy'),
            Months::AUGUST => esc_html__('August', 'daytidy'),
            Months::SEPTEMBER => esc_html__('September', 'daytidy'),
            Months::OCTOBER => esc_html__('October', 'daytidy'),
            Months::NOVEMBER => esc_html__('November', 'daytidy'),
            Months::DECEMBER => esc_html__('December', 'daytidy'),
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Data/Months__get/months', $months);
    }

    /**
     * @return array<string>
     */
    public static function days(): array
    {
        $days = [];
        for ($i = 1; $i <= 31; $i++) $days[$i] = $i;

        return (array) apply_filters('DayTidy/F__DayTidy/Data/Months__days/days', $days);
    }
}
