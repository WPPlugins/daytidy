<?php
namespace DayTidy\Modules\Offering\SinglePage;

use DayTidy\Kses;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Menu\Menus\Settings;
use DayTidy\Modules\Base;
use DayTidy\Posts\Offering;
use DayTidy\SingleOffering\Config;
use DayTidy\SingleOffering\PageResolver;
use DayTidy\SingleOffering\Registry;
use DayTidy\SingleOffering\Renderer;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    const TAB = 'single-offering';

    public string $parent = 'offering/core';
    public string $key = Config::MODULE;

    public function name(): string
    {
        return esc_html__('Offering Page', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Manage the offering page layout and style.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    public function on(): void
    {
        (new PageResolver())->init();
        (new Renderer())->init();

        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__tabs/tabs', [$this, 'settingsTab']);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__output/content', [$this, 'settingsOutput'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerSettings__perform/data', [$this, 'normalizeSettings']);

        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', '__return_true');
        add_action('DayTidy/A__views/metaboxes/offering/settings__default', [$this, 'metabox'], 5, 2);
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 30, 2);
        add_action(
            'DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data',
            [$this, 'storeDashboard'],
            30,
            2
        );
    }

    /**
     * @param mixed[] $tabs
     * @return mixed[]
     */
    public function settingsTab(array $tabs): array
    {
        $tabs['tabs'][] = [
            'key' => self::TAB,
            'label' => esc_html__('Offering Page', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--file',
        ];

        return $tabs;
    }

    public function settingsOutput(string $content, Settings $settings): string
    {
        if ($settings->tab !== self::TAB) return $content;

        return $this->view()->render('menus.settings.tabs.single-offering', [
            'config' => Config::global(),
            'styles' => Registry::styles(),
            'elements' => Registry::elements(),
            'mode_options' => Config::modeOptions(),
            'target_options' => Config::targetOptions(),
            'view_link_options' => Config::viewLinkOptions(),
            'presets' => Registry::presets(),
        ]);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    public function normalizeSettings(array $data): array
    {
        if (!isset($data['modules']) || !is_array($data['modules'])) return $data;
        if (!isset($data['modules'][$this->key]) || !is_array($data['modules'][$this->key])) return $data;

        $current = Config::global();
        $submitted = $data['modules'][$this->key] + $current;
        if (Config::normalizeMode((string) $submitted['mode'], false) === Config::MODE_THEME)
            $submitted['target'] = $current['target'];

        $data['modules'][$this->key] = Config::normalize($submitted);

        return $data;
    }

    /**
     * @param mixed[] $data
     */
    public function metabox(array $data, int $post_id): void
    {
        $mode = Config::configuredMode($post_id);
        $style = sanitize_key((string) get_post_meta($post_id, Config::STYLE_META, true));
        $sticky_meta = get_post_meta($post_id, Config::STICKY_META, true);
        $sticky_sidebar = is_scalar($sticky_meta) ? (string) $sticky_meta : '';
        if (!in_array($sticky_sidebar, ['0', '1'], true)) $sticky_sidebar = '';
        $global_style = Config::global()['style'];
        $target = Config::normalizeTarget([
            'type' => get_post_meta($post_id, Config::TARGET_TYPE_META, true),
            'page_id' => get_post_meta($post_id, Config::TARGET_PAGE_META, true),
            'url' => get_post_meta($post_id, Config::TARGET_URL_META, true),
        ], true);

        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the complete generated metabox markup.
        echo Kses::form($this->view()->render('metaboxes.offering.single-page', [
            'post_id' => $post_id,
            'mode' => $mode,
            'style' => $style,
            'sticky_sidebar' => $sticky_sidebar,
            'global_style' => $global_style,
            'target' => $target,
            'mode_options' => Config::modeOptions(true),
            'style_options' => Registry::styleOptions(true),
            'target_options' => Config::targetOptions(true),
        ]));
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * @param mixed[] $data
     */
    public function store(Post $entity, array $data): void
    {
        $this->saveSinglePage($entity->id(), $data);
    }

    /**
     * @param mixed[] $data
     */
    public function storeDashboard(int $offering_id, array $data): void
    {
        $this->saveSinglePage($offering_id, $data);
    }

    /**
     * @param mixed[] $data
     */
    private function saveSinglePage(int $offering_id, array $data): void
    {
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return;

        $this->saveMode($offering_id, $data);
        if (isset($data['single_page_mode']) && Config::normalizeMode((string) $data['single_page_mode']) === Config::MODE_THEME) return;
        $this->saveTarget($offering_id, $data);
        $this->saveStyle($offering_id, $data);
        $this->saveStickySidebar($offering_id, $data);
    }

    /**
     * @param mixed[] $data
     */
    private function saveMode(int $offering_id, array $data): void
    {
        if (!array_key_exists('single_page_mode', $data)) return;

        $mode = Config::normalizeMode((string) $data['single_page_mode'], true);

        Config::storeMode($offering_id, $mode);
    }

    /**
     * @param mixed[] $data
     */
    private function saveStyle(int $offering_id, array $data): void
    {
        if (!array_key_exists('single_page_style', $data)) return;

        $style = sanitize_key((string) $data['single_page_style']);

        if ($style === '')
        {
            delete_post_meta($offering_id, Config::STYLE_META);
            return;
        }

        if (!Registry::hasStyle($style)) return;

        update_post_meta($offering_id, Config::STYLE_META, $style);
    }

    /**
     * @param mixed[] $data
     */
    private function saveStickySidebar(int $offering_id, array $data): void
    {
        if (!array_key_exists('single_page_sticky_sidebar', $data)) return;

        $sticky_sidebar = $data['single_page_sticky_sidebar'];
        if (!is_scalar($sticky_sidebar)) return;

        $sticky_sidebar = (string) $sticky_sidebar;
        if ($sticky_sidebar === '')
        {
            delete_post_meta($offering_id, Config::STICKY_META);
            return;
        }

        if (!in_array($sticky_sidebar, ['0', '1'], true)) return;
        update_post_meta($offering_id, Config::STICKY_META, $sticky_sidebar);
    }

    /**
     * @param mixed[] $data
     */
    private function saveTarget(int $offering_id, array $data): void
    {
        if (!isset($data['single_page_target']) || !is_array($data['single_page_target'])) return;

        $target = Config::normalizeTarget($data['single_page_target'], true);

        if ($target['type'] === Config::TARGET_INHERIT)
        {
            delete_post_meta($offering_id, Config::TARGET_TYPE_META);
            delete_post_meta($offering_id, Config::TARGET_PAGE_META);
            delete_post_meta($offering_id, Config::TARGET_URL_META);
            return;
        }

        update_post_meta($offering_id, Config::TARGET_TYPE_META, $target['type']);

        if ($target['type'] === Config::TARGET_PAGE)
        {
            update_post_meta($offering_id, Config::TARGET_PAGE_META, absint($target['page_id']));
            delete_post_meta($offering_id, Config::TARGET_URL_META);
            return;
        }

        if ($target['type'] === Config::TARGET_URL)
        {
            update_post_meta($offering_id, Config::TARGET_URL_META, esc_url_raw((string) $target['url']));
            delete_post_meta($offering_id, Config::TARGET_PAGE_META);
            return;
        }

        delete_post_meta($offering_id, Config::TARGET_PAGE_META);
        delete_post_meta($offering_id, Config::TARGET_URL_META);
    }
}
