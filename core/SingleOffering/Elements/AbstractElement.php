<?php
namespace DayTidy\SingleOffering\Elements;

use DayTidy\Config;
use DayTidy\Modules;
use DayTidy\Modules\Base;

abstract class AbstractElement implements ElementInterface
{
    protected string $key;
    protected string $label;
    protected string $module_key;

    public function __construct(string $key, string $label, string $module_key = '')
    {
        $this->key = $key;
        $this->label = $label;
        $this->module_key = $module_key;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function defaultTitleVisible(): bool
    {
        return false;
    }

    protected function available(): bool
    {
        if ($this->module_key === '') return true;

        $config = Config::modules();

        foreach (Modules::get() as $module)
        {
            if (!$module instanceof Base || $module->key !== $this->module_key) continue;

            return $module->enabled($config);
        }

        return Modules::enabled($this->module_key);
    }

    /**
     * @param mixed[] $settings
     */
    protected function title(array $settings = []): string
    {
        $title = trim((string) ($settings['title'] ?? ''));

        return $title !== '' ? $title : $this->label;
    }

    /**
     * @param mixed[] $settings
     */
    protected function titleVisible(array $settings = []): bool
    {
        if (array_key_exists('show_title', $settings)) return !empty($settings['show_title']);

        return $this->defaultTitleVisible();
    }

    /**
     * @param mixed[] $settings
     */
    protected function wrap(string $content, string $class = '', array $settings = []): string
    {
        $content = trim($content);
        if ($content === '') return '';

        $key_class = sanitize_html_class($this->key);
        $dash_key_class = sanitize_html_class(str_replace('_', '-', $this->key));
        $element_class = 'daytidy-single-offering-element-' . $key_class;

        if ($dash_key_class !== $key_class)
        {
            $element_class .= ' daytidy-single-offering-element-' . $dash_key_class;
        }

        $classes = trim('daytidy-single-offering-element ' . $element_class . ' ' . $class);
        $output = '<section class="' . esc_attr($classes) . '">';

        if ($this->titleVisible($settings))
        {
            $output .= '<h2 class="daytidy-single-offering-element-title daytidy-single-offering-card-title daytidy-fe-heading-2">' . esc_html($this->title($settings)) . '</h2>';
        }

        $output .= '<div class="daytidy-single-offering-element-content">' . $content . '</div>';
        $output .= '</section>';

        return $output;
    }
}
