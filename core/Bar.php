<?php
namespace DayTidy;

use DayTidy\Plugin\Profile;
use DayTidy\Posts\Offering;
use DayTidy\Posts\View;
use WP_Post;

class Bar
{
    protected static ?Bar $instance = null;

    /**
     * @var array<int|string>
     */
    protected static array $list = [];

    public static function instance(): Bar
    {
        if (self::$instance === null) self::$instance = new self();

        return self::$instance;
    }

    public function init(): void
    {
        add_action('wp_footer', [$this, 'menus'], 1);
    }

    public function menus(): void
    {
        if (is_admin()) return;
        if (function_exists('is_admin_bar_showing') && !is_admin_bar_showing()) return;
        if (!$this->canRenderForCurrentUser()) return;
        if (!count(self::$list)) return;

        $items = '';
        foreach (array_unique(self::$list, SORT_REGULAR) as $item)
        {
            if (is_string($item))
            {
                $items .= $item;
                continue;
            }

            $items .= $this->postItem((int) $item);
        }

        if ($items === '') return;

        $profile = Profile::getInstance();
        $this->enqueueAdminBarScript($profile);
        $root_url = current_user_can(Capabilities::ACCESS_ADMIN) ? admin_url('admin.php?page=daytidy') : '#';
        $menu = implode('', [
            '<li id="wp-admin-bar-daytidy" class="menupop">',
            '<a aria-haspopup="true" class="ab-item" href="' . esc_url($root_url) . '">',
            '<span class="daytidy-bar-link-title">',
            '<img class="daytidy-bar-icon" src="' . esc_url($profile->url() . '/assets/img/daytidy-mark.svg') . '" alt="">',
            '<span class="ab-label daytidy-bar-link-label">' . esc_html__('DayTidy', 'daytidy') . '</span>',
            '</span></a><div class="ab-sub-wrapper">',
            '<ul class="ab-submenu" id="wp-admin-bar-daytidy-default">' . $items . '</ul>',
            '</div></li>',
        ]);

        echo '<span class="daytidy-bar-menu-data" data-daytidy-admin-bar-menu="' . esc_attr($menu) . '" hidden></span>';
    }

    private function enqueueAdminBarScript(Profile $profile): void
    {
        wp_enqueue_script(
            'daytidy-admin-bar',
            Assets::url('dist/js/admin-bar.min.js'),
            ['jquery'],
            $profile->version(),
            true
        );
    }

    public function add(int $id): void
    {
        if ($id <= 0) return;

        self::$list[] = $id;
    }

    public function menu(string $url, string $title, string $unique = ''): void
    {
        if (trim($url) === '' || trim($title) === '') return;

        self::$list[] = implode('', [
            '<li><a class="ab-item" href="' . esc_url($url) . '"',
            $unique !== '' ? ' id="daytidy-bar-' . esc_attr($unique) . '"' : '',
            '><span class="daytidy-bar-title">' . esc_html($title) . '</span></a></li>',
        ]);
    }

    private function postItem(int $id): string
    {
        if (!current_user_can(Capabilities::ACCESS_ADMIN)) return '';

        $post = get_post($id);
        if (!$post instanceof WP_Post) return '';

        $url = get_edit_post_link($id, 'raw');
        if (!is_string($url) || trim($url) === '') return '';

        return implode('', [
            '<li class="daytidy-bar-' . esc_attr($post->post_type) . '" id="daytidy-bar-' . esc_attr((string) $id) . '">',
            '<a class="ab-item" href="' . esc_url($url) . '">',
            '<span class="daytidy-bar-item">',
            '<span class="daytidy-bar-title">' . esc_html($this->postTitle($post)) . '</span>',
            '<span class="daytidy-bar-type">' . esc_html($this->postTypeLabel($post)) . '</span>',
            '</span></a></li>',
        ]);
    }

    private function postTitle(WP_Post $post): string
    {
        $title = get_the_title($post);
        if (is_string($title) && trim($title) !== '') return $title;

        // translators: Placeholder values.
        return sprintf(esc_html__('#%d', 'daytidy'), $post->ID);
    }

    private function postTypeLabel(WP_Post $post): string
    {
        if ($post->post_type === View::PT) return esc_html__('View', 'daytidy');
        if ($post->post_type === Offering::PT) return esc_html__('Offering', 'daytidy');

        $object = get_post_type_object($post->post_type);

        return $object && isset($object->labels->singular_name)
            ? (string) $object->labels->singular_name
            : esc_html__('Item', 'daytidy');
    }

    private function canRenderForCurrentUser(): bool
    {
        return current_user_can(Capabilities::ACCESS_ADMIN) || Capabilities::canAccessFrontendDashboard();
    }
}
