<?php
namespace DayTidy;

use Webilia\WP\RewriteRules as CoreRewriteRules;

class RewriteRules extends CoreRewriteRules
{
    public static function key(): string
    {
        return 'daytidy_todo_rr_flush';
    }
}
