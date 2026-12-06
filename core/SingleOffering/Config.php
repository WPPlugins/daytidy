<?php
namespace DayTidy\SingleOffering;

use DayTidy\Config as DayTidyConfig;

class Config
{
    const MODULE = 'offering/single_page';
    const STYLE_META = 'daytidy_single_page_style';
    const STICKY_META = 'daytidy_single_page_sticky_sidebar';
    const MODE_META = 'daytidy_single_page_mode';
    const TARGET_TYPE_META = 'daytidy_single_page_target_type';
    const TARGET_PAGE_META = 'daytidy_single_page_target_page_id';
    const TARGET_URL_META = 'daytidy_single_page_target_url';

    const MODE_INHERIT = 'inherit';
    const MODE_GENERATED = 'generated';
    const MODE_THEME = 'theme';
    const MODE_CUSTOM_TARGET = 'custom_target';
    const MODE_DISABLED = 'disabled';

    const TARGET_INHERIT = 'inherit';
    const TARGET_NONE = 'none';
    const TARGET_PAGE = 'page';
    const TARGET_URL = 'url';

    const LINK_RESOLVED = 'resolved';
    const LINK_HIDE = 'hide_actions';
    const LINK_PERMALINK = 'permalink';

    /**
     * @return mixed[]
     */
    public static function defaults(): array
    {
        $elements = [];

        foreach (Registry::elements() as $key => $_element)
        {
            $elements[$key] = [
                'enabled' => 1,
                'show_title' => $_element->defaultTitleVisible() ? 1 : 0,
                'title' => '',
            ];
        }

        return [
            'mode' => self::MODE_GENERATED,
            'target' => [
                'type' => self::TARGET_NONE,
                'page_id' => 0,
                'url' => '',
            ],
            'view_link_behavior' => self::LINK_RESOLVED,
            'style' => Registry::DEFAULT_STYLE,
            'sticky_sidebar' => 0,
            'elements' => $elements,
        ];
    }

    /**
     * @return mixed[]
     */
    public static function global(): array
    {
        return self::normalize(DayTidyConfig::module(self::MODULE));
    }

    /**
     * @return mixed[]
     */
    public static function forOffering(int $offering_id): array
    {
        $config = self::global();
        $style = sanitize_key((string) get_post_meta($offering_id, self::STYLE_META, true));

        if ($style !== '' && Registry::hasStyle($style))
        {
            $config['style'] = $style;
        }

        $sticky_meta = get_post_meta($offering_id, self::STICKY_META, true);
        $sticky_sidebar = is_scalar($sticky_meta) ? (string) $sticky_meta : '';
        if (in_array($sticky_sidebar, ['0', '1'], true))
        {
            $config['sticky_sidebar'] = (int) $sticky_sidebar;
        }

        return $config;
    }

    /**
     * @return array<string, string>
     */
    public static function modeOptions(bool $include_inherit = false): array
    {
        $options = [];

        if ($include_inherit)
        {
            $options[self::MODE_INHERIT] = esc_html__('Inherit Global', 'daytidy');
        }

        return $options + [
            self::MODE_GENERATED => esc_html__('DayTidy Page', 'daytidy'),
            self::MODE_THEME => esc_html__('Theme Template', 'daytidy'),
            self::MODE_CUSTOM_TARGET => esc_html__('Custom Page / URL', 'daytidy'),
            self::MODE_DISABLED => esc_html__('Disabled', 'daytidy'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function targetOptions(bool $include_inherit = false): array
    {
        $options = [];

        if ($include_inherit)
        {
            $options[self::TARGET_INHERIT] = esc_html__('Inherit Global', 'daytidy');
        }

        return $options + [
            self::TARGET_NONE => esc_html__('No redirect target', 'daytidy'),
            self::TARGET_PAGE => esc_html__('WordPress Page', 'daytidy'),
            self::TARGET_URL => esc_html__('Custom URL', 'daytidy'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function viewLinkOptions(): array
    {
        return [
            self::LINK_RESOLVED => esc_html__('Use resolved single page target', 'daytidy'),
            self::LINK_HIDE => esc_html__('Hide links when no local offering page exists', 'daytidy'),
            self::LINK_PERMALINK => esc_html__('Always use offering permalink', 'daytidy'),
        ];
    }

    /**
     * @param mixed[] $config
     * @return mixed[]
     */
    public static function normalize(array $config): array
    {
        $defaults = self::defaults();
        $styles = Registry::styles();
        $mode = self::normalizeMode((string) ($config['mode'] ?? $defaults['mode']), false);
        $target = self::normalizeTarget(isset($config['target']) && is_array($config['target']) ? $config['target'] : []);
        $link_options = self::viewLinkOptions();
        $view_link_behavior = sanitize_key((string) ($config['view_link_behavior'] ?? self::LINK_RESOLVED));
        $style = sanitize_key((string) ($config['style'] ?? $defaults['style']));

        if (!isset($link_options[$view_link_behavior]))
        {
            $view_link_behavior = self::LINK_RESOLVED;
        }

        if (!isset($styles[$style]))
        {
            $style = Registry::DEFAULT_STYLE;
        }

        $submitted_elements = isset($config['elements']) && is_array($config['elements'])
            ? $config['elements']
            : [];

        $submitted_order = isset($config['order']) && is_array($config['order'])
            ? $config['order']
            : array_keys($submitted_elements);

        $elements = [];
        $registered = Registry::elements();

        foreach ($submitted_order as $key)
        {
            $key = sanitize_key((string) $key);
            if (!isset($registered[$key]) || isset($elements[$key])) continue;

            $element = isset($submitted_elements[$key]) && is_array($submitted_elements[$key])
                ? $submitted_elements[$key]
                : [];
            $default_element = $defaults['elements'][$key] ?? [];

            $elements[$key] = [
                'enabled' => !empty($element['enabled']) ? 1 : 0,
                'show_title' => array_key_exists('show_title', $element)
                    ? (!empty($element['show_title']) ? 1 : 0)
                    : (!empty($default_element['show_title']) ? 1 : 0),
                'title' => sanitize_text_field((string) ($element['title'] ?? '')),
            ];
        }

        foreach ($defaults['elements'] as $key => $element)
        {
            if (isset($elements[$key])) continue;

            $elements[$key] = [
                'enabled' => !empty($element['enabled']) ? 1 : 0,
                'show_title' => !empty($element['show_title']) ? 1 : 0,
                'title' => sanitize_text_field((string) ($element['title'] ?? '')),
            ];
        }

        return [
            'mode' => $mode === self::MODE_INHERIT ? self::MODE_GENERATED : $mode,
            'target' => $target,
            'view_link_behavior' => $view_link_behavior,
            'style' => $style,
            'sticky_sidebar' => !empty($config['sticky_sidebar'] ?? $defaults['sticky_sidebar']) ? 1 : 0,
            'elements' => $elements,
        ];
    }

    public static function configuredMode(int $offering_id): string
    {
        return self::normalizeMode((string) get_post_meta($offering_id, self::MODE_META, true));
    }

    /** @return array{configured: ?string, effective: string, source: string} */
    public static function modeProjection(?int $offering_id = null, ?string $proposed = null): array
    {
        $configured = $offering_id === null ? null : ($proposed ?? self::configuredMode($offering_id));
        if ($configured !== null && $configured !== self::MODE_INHERIT)
            return ['configured' => $configured, 'effective' => $configured, 'source' => 'offering'];

        $global = DayTidyConfig::module(self::MODULE)['mode'] ?? null;
        $global = is_string($global) ? sanitize_key($global) : '';
        $global = isset(self::modeOptions()[$global]) ? $global : null;
        if ($offering_id === null)
        {
            $configured = $proposed ?? $global;
            return ['configured' => $configured, 'effective' => $configured ?? self::MODE_GENERATED,
                'source' => $configured === null ? 'default' : 'global'];
        }

        return ['configured' => self::MODE_INHERIT, 'effective' => $global ?? self::MODE_GENERATED, 'source' => 'inherited'];
    }

    public static function storeMode(int $offering_id, string $mode): void
    {
        if ($mode === self::MODE_INHERIT) delete_post_meta($offering_id, self::MODE_META);
        else update_post_meta($offering_id, self::MODE_META, $mode);
    }

    public static function normalizeMode(string $mode, bool $allow_inherit = true): string
    {
        $mode = sanitize_key($mode);
        $allowed = array_keys(self::modeOptions($allow_inherit));

        return in_array($mode, $allowed, true) ? $mode : ($allow_inherit ? self::MODE_INHERIT : self::MODE_GENERATED);
    }

    /**
     * @param mixed[] $target
     * @return mixed[]
     */
    public static function normalizeTarget(array $target, bool $allow_inherit = false): array
    {
        $type = sanitize_key((string) ($target['type'] ?? ($allow_inherit ? self::TARGET_INHERIT : self::TARGET_NONE)));
        $allowed = array_keys(self::targetOptions($allow_inherit));

        if (!in_array($type, $allowed, true))
        {
            $type = $allow_inherit ? self::TARGET_INHERIT : self::TARGET_NONE;
        }

        return [
            'type' => $type,
            'page_id' => absint($target['page_id'] ?? 0),
            'url' => esc_url_raw((string) ($target['url'] ?? '')),
        ];
    }
}
