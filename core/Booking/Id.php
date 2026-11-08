<?php
namespace DayTidy\Booking;

/**
 * Booking Id
 */
class Id
{
    /**
     * Generate a Booking ID
     *
     * @return string
     */
    public static function generate(): string
    {
        $first = substr(str_shuffle('webilia'), 0, 1);
        $second = wp_rand(10000, 99999);
        $third = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz'), 0, 6);

        return (string) apply_filters('DayTidy/F__DayTidy/Booking/Id__generate/id', $first.'-'.$second.'-'.$third);
    }
}
