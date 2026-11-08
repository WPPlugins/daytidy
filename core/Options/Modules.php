<?php
namespace DayTidy\Options;

use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class Modules extends Option implements OptionInterface
{
    public function key(): string
    {
        return 'daytidy_modules';
    }
}
