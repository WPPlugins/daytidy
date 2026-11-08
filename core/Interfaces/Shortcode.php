<?php
namespace DayTidy\Interfaces;

use Webilia\WP\Interfaces\Initiable;

interface Shortcode extends Initiable
{
    /**
     * @param mixed[] $atts
     * @return string
     */
    public function output(array $atts = []): string;
}
