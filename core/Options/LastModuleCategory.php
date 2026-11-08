<?php
namespace DayTidy\Options;

use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class LastModuleCategory extends Option implements OptionInterface
{
    public function key(): string
    {
        return 'daytidy_last_module_category';
    }

    /**
     * @return mixed
     */
    public function default()
    {
        return '';
    }
}
