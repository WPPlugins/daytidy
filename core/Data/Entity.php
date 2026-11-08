<?php
namespace DayTidy\Data;

class Entity
{
    /**
     * @return array<string>
     */
    public static function taxonomies(): array
    {
        $taxonomies = [];
        return (array) apply_filters('DayTidy/F__DayTidy/Data/Entity__taxonomies/taxonomies', $taxonomies);
    }

    /**
     * @return array<string>
     */
    public static function postTypes(): array
    {
        $post_types = [];
        return (array) apply_filters('DayTidy/F__DayTidy/Data/Entity__post_types/post_types', $post_types);
    }
}
