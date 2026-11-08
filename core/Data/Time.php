<?php
namespace DayTidy\Data;

class Time
{
    /**
     * @return int[]
     */
    public static function hours(): array
    {
        $hours = [];
        for ($i = 0; $i < 24; $i++) $hours[$i] = $i;

        return (array) apply_filters('DayTidy/F__DayTidy/Data/Time__hours/hours', $hours);
    }

    /**
     * @return int[]
     */
    public static function minutes(): array
    {
        $minutes = [];
        for ($i = 0; $i < 60; $i++) $minutes[$i] = $i;

        return (array) apply_filters('DayTidy/F__DayTidy/Data/Time__minutes/minutes', $minutes);
    }
}
