<?php
namespace DayTidy;

use Webilia\WP\Interfaces\Initiable;
use Webilia\WP\FlashMessage as CoreFlashMessage;

class FlashMessage extends CoreFlashMessage implements Initiable
{
    public static function key(): string
    {
        return 'daytidy_flash_messages';
    }
}
