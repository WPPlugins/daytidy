<?php
namespace DayTidy\DisplayViews;

use DayTidy\Config;

class CardCtaLabel
{
    const META = 'daytidy_card_cta_label';

    public static function default(): string
    {
        return __('View Offering', 'daytidy');
    }

    public static function global(): string
    {
        $config = Config::module('offering/core');

        return self::sanitize($config['card_cta_label'] ?? '');
    }

    public static function override(int $offering_id): string
    {
        return self::sanitize(get_post_meta($offering_id, self::META, true));
    }

    public static function forOffering(int $offering_id): string
    {
        $label = self::override($offering_id);
        if ($label !== '') return $label;

        $label = self::global();
        return $label !== '' ? $label : self::default();
    }

    /**
     * @param mixed $value
     */
    public static function sanitize($value): string
    {
        return is_scalar($value) ? sanitize_text_field((string) $value) : '';
    }
}
