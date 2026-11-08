<?php
namespace DayTidy;

use DayTidy\Plugin\Profile;
use Webilia\WP\View;

class Html
{
    private static ?string $classContext = null;

    public static function class_context(): string
    {
        return self::$classContext ?? (is_admin() ? 'admin' : 'fe');
    }

    public static function is_admin_context(): bool
    {
        return self::class_context() === 'admin';
    }

    /** @param callable(): string $render */
    public static function with_daytidy_context(string $context, callable $render): string
    {
        $previous = self::$classContext;
        self::$classContext = $context;

        try
        {
            return $render();
        }
        finally
        {
            self::$classContext = $previous;
        }
    }

    /** @param string|string[] $base */
    public static function get_daytidy_class($base, ?string $context = null): string
    {
        $context = $context ?? self::class_context();

        $bases = is_array($base) ? $base : [$base];

        return implode(' ', array_map(static function ($item) use ($context): string {
            return 'daytidy-'.$context.'-'.$item;
        }, array_unique($bases)));
    }

    /**
     * Generate menu tabs
     *
     * @param mixed[] $config
     * @return string
     */
    public static function tabs(array $config): string
    {
        // Plugin Profile
        $profile = Profile::getInstance();

        return (new View($profile))->render('partials.tabs', $config);
    }

    /**
     * Create an HTML list by items
     *
     * @param array<string> $items
     * @param string $tag
     * @return string
     */
    public static function listify(array $items, string $tag = 'ul'): string
    {
        return '<'.$tag.'><li>'.implode('</li><li>', $items).'</li></'.$tag.'>';
    }

    /**
     * Generate accordion
     *
     * @param mixed[] $items
     * @return string
     */
    public static function accordion(array $items): string
    {
        // Plugin Profile
        $profile = Profile::getInstance();

        return (new View($profile))->render('partials.accordions', compact('items'));
    }
}
