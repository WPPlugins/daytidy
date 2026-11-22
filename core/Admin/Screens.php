<?php
namespace DayTidy\Admin;

use DayTidy\Html;
use DayTidy\Data\Entity;
use DayTidy\Interfaces\Menu;
use DayTidy\Menu\Header;
use DayTidy\Menu\Menus\AiAgents;
use DayTidy\Menu\Menus\Settings;
use DayTidy\Plugin\Engagement;
use DayTidy\Menu\Menus\WebiliaConnect;
use DayTidy\Connect\Permissions;

/** Product ownership, capability and component registry; native chrome stays native. */
final class Screens
{
    /** @var array<string, Menu> */
    private static array $menus = [];

    public static function init(): void
    {
        add_action('current_screen', [self::class, 'registerHeader']);
        add_filter('admin_body_class', [self::class, 'bodyClass']);
    }

    public static function bodyClass(string $classes): string
    {
        $screen = get_current_screen();
        if (!self::owns($screen)) return $classes;

        $classes .= ' ' . Html::get_daytidy_class('screen', 'admin');
        if (in_array($screen->base, ['edit', 'post', 'edit-tags', 'term'], true))
        {
            $classes .= ' daytidy-native-screen';
        }

        return $classes;
    }

    public static function menu(string $hook, Menu $menu): void
    {
        self::$menus[$hook] = $menu;
        Engagement::announcements();
    }

    public static function currentMenu(): ?Menu
    {
        $screen = get_current_screen();

        return $screen ? (self::$menus[$screen->id] ?? null) : null;
    }

    /** @return string[] */
    public static function ids(): array
    {
        $ids = array_keys(self::$menus);
        foreach (Entity::postTypes() as $type)
        {
            if (!post_type_exists($type)) continue;
            $ids[] = $type;
            $ids[] = 'edit-' . $type;
        }

        foreach (Entity::taxonomies() as $taxonomy)
        {
            if (taxonomy_exists($taxonomy)) $ids[] = 'edit-' . $taxonomy;
        }

        return array_values(array_unique($ids));
    }

    /** @param object|null $screen */
    public static function owns($screen): bool
    {
        if (!$screen) return false;
        $menu = self::$menus[$screen->id] ?? null;
        if ($menu instanceof WebiliaConnect) return Permissions::manage();
        if ($menu) return current_user_can($menu->capability());
        if (in_array($screen->base, ['edit', 'post'], true)
            && in_array($screen->post_type, Entity::postTypes(), true))
        {
            $object = get_post_type_object($screen->post_type);
            return $object && current_user_can($object->cap->edit_posts);
        }

        if (in_array($screen->base, ['edit-tags', 'term'], true)
            && in_array($screen->taxonomy, Entity::taxonomies(), true))
        {
            $object = get_taxonomy($screen->taxonomy);
            return $object && current_user_can($object->cap->manage_terms);
        }

        return false;
    }

    /** @return string[] */
    public static function components(): array
    {
        $screen = get_current_screen();
        if (!self::owns($screen)) return [];
        // Owned menus, metaboxes and taxonomy fields share these primitives.
        // Feature libraries (calendar, media, date range) retain separate eligibility.
        $components = ['header', 'layout', 'surfaces', 'forms', 'badge', 'notice-dismiss', 'modal', 'busy'];
        $menu = self::$menus[$screen->id] ?? null;
        if ($menu instanceof Settings || $menu instanceof AiAgents) $components[] = 'toast';
        return $components;
    }

    public static function registerHeader(): void
    {
        $screen = get_current_screen();
        if (!self::owns($screen)) return;
        Engagement::announcements();
        $menu = self::$menus[$screen->id] ?? null;
        // Hidden custom pages have no visible submenu for WordPress's title lookup.
        if ($menu && empty($GLOBALS['title'])) $GLOBALS['title'] = $menu->title();
        $props = Header::props($screen, $menu);
        $class = 'daytidy-ui ' . Html::get_daytidy_class('header', 'admin');
        if (!$menu && in_array($screen->base, ['edit', 'post', 'edit-tags', 'term'], true))
        {
            if (!empty($props['page_title'])) $class .= ' daytidy-native-header-title';
            if (!empty($props['title_actions'])) $class .= ' daytidy-native-header-actions';
        }

        $screen_id = (string) $GLOBALS['hook_suffix'];
        add_action('in_admin_header', static function () use ($screen_id, $props, $class): void
        {
            $current = get_current_screen();
            if (!$current || ($GLOBALS['hook_suffix'] ?? null) !== $screen_id) return;

            echo '<div class="' . esc_attr('wui wui-admin-header ' . $class) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shared header and DayTidy navigation escape their respective content.
            echo Header::render($props);
            echo '</div>';
        });
    }
}
