<?php
namespace DayTidy\Options;

use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class General extends Option implements OptionInterface
{
    public function key(): string
    {
        return 'daytidy_settings';
    }

    /**
     * @param mixed $value
     */
    public function merge($value): bool
    {
        return (new \DayTidy\Application\Configuration\WriteLock())->run(function () use ($value): bool
        {
            return $this->mergeLocked($value);
        });
    }

    /**
     * @param mixed $value
     */
    private function mergeLocked($value): bool
    {
        if (!is_array($value))
        {
            return parent::merge($value);
        }

        if (isset($value['modules']) && is_array($value['modules']))
        {
            $current = $this->get();
            $current_modules = is_array($current) && isset($current['modules']) && is_array($current['modules'])
                ? $current['modules']
                : [];

            foreach ($value['modules'] as $module => $settings)
            {
                $current_modules[$module] = $settings;
            }

            $value['modules'] = $current_modules;
        }

        return parent::merge($value);
    }
}
