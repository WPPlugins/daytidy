<?php
namespace DayTidy;

use DayTidy\Plugin\Profile;
use Webilia\WP\Traits\View;
use Webilia\WP\Helpers\Str;
use DayTidy\Interfaces\Shortcode as ShortcodeInterface;

abstract class Shortcode implements ShortcodeInterface
{
    use View;

    protected string $shortcode;

    /**
     * Constructor
     *
     * @param mixed[] $args
     */
    public function __construct(array $args)
    {
        $this->shortcode = (string) $args['shortcode'];

        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    public function init(): void
    {
        add_shortcode($this->shortcode, [$this, 'generate']);
    }

    /**
     * Generate Output
     *
     * @param mixed $atts
     * @return string
     */
    public function generate($atts = []): string
    {
        // Force to Array
        if (Str::is($atts) and Str::trim($atts) === '') $atts = [];

        // DayTidy Pre Shortcode
        $pre = apply_filters('DayTidy/F__DayTidy/Shortcode__generate/pre', '', $atts, $this->shortcode);
        if (Str::trim($pre))
        {
            Assets::enqueueFrontend(['base']);
            return Kses::page('<div class="' . esc_attr($this->uiRootClasses()) . '">' . $pre . '</div>');
        }

        // Return Content
        return Kses::page('<div class="' . esc_attr($this->uiRootClasses()) . '">' . $this->output($atts) . '</div>');
    }

    protected function uiRootClasses(): string
    {
        return 'wui daytidy-ui';
    }

    abstract public function output(array $atts = []): string;
}
