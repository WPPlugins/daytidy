<?php
namespace DayTidy;

class Slug
{
    /**
     * Offerings' Slug
     *
     * @return string
     */
    public static function offerings(): string
    {
        return apply_filters('DayTidy/F__DayTidy/Slug__offerings/slug', 'offerings');
    }

    /**
     * sessions' Slug
     *
     * @return string
     */
    public static function sessions(): string
    {
        return apply_filters('DayTidy/F__DayTidy/Slug__sessions/slug', 'd');
    }

}
