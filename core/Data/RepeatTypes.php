<?php
namespace DayTidy\Data;

class RepeatTypes
{
    const CUSTOM = 'custom';
    const MINUTELY = 'minutely';
    const HOURLY = 'hourly';
    const DAILY = 'daily';
    const WEEKLY = 'weekly';
    const MONTHLY = 'monthly';
    const YEARLY = 'yearly';

    /**
     * Setpos
     */
    const SETPOS_FIRST = 1;
    const SETPOS_SECOND = 2;
    const SETPOS_THIRD = 3;
    const SETPOS_FOURTH = 4;
    const SETPOS_LAST = -1;

    /**
     * @return array<string>
     */
    public static function get(): array
    {
        $types = [
            RepeatTypes::CUSTOM => esc_html__('Custom Date and Times', 'daytidy'),
            RepeatTypes::MINUTELY => esc_html__('Minutely', 'daytidy'),
            RepeatTypes::HOURLY => esc_html__('Hourly', 'daytidy'),
            RepeatTypes::DAILY => esc_html__('Daily', 'daytidy'),
            RepeatTypes::WEEKLY => esc_html__('Weekly', 'daytidy'),
            RepeatTypes::MONTHLY => esc_html__('Monthly', 'daytidy'),
            RepeatTypes::YEARLY => esc_html__('Yearly', 'daytidy'),
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Data/RepeatTypes__get/types', $types);
    }

    /**
     * @return array<string>
     */
    public static function setPositions(): array
    {
        $set_positions = [
            RepeatTypes::SETPOS_FIRST => esc_html__('First', 'daytidy'),
            RepeatTypes::SETPOS_SECOND => esc_html__('Second', 'daytidy'),
            RepeatTypes::SETPOS_THIRD => esc_html__('Third', 'daytidy'),
            RepeatTypes::SETPOS_FOURTH => esc_html__('Fourth', 'daytidy'),
            RepeatTypes::SETPOS_LAST => esc_html__('Last', 'daytidy'),
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Data/RepeatTypes__setpos/setpos', $set_positions);
    }
}
