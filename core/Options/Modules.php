<?php
namespace DayTidy\Options;

use DayTidy\Application\Configuration\WriteLock;
use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class Modules extends Option implements OptionInterface
{
    public function merge($value): bool
    {
        return (new WriteLock())->run(fn(): bool => parent::merge($value));
    }

    public function key(): string
    {
        return 'daytidy_modules';
    }
}
