<?php
namespace DayTidy\Onboarding;

use DayTidy\Html;
use DayTidy\Kses;
use DayTidy\Admin\Screens;
use DayTidy\Capabilities;
use DayTidy\Menu\Menus\Onboarding as OnboardingMenu;
use DayTidy\Onboarding\Ajax\Complete;
use DayTidy\Onboarding\Ajax\Dismiss;
use DayTidy\Plugin\Profile;
use DayTidy\Posts\Offering;
use Webilia\UI\Modal;
use Webilia\WP\Interfaces\Initiable;
use Webilia\WP\Traits\View;
use WP_Post;

class Module implements Initiable
{
    use View;

    const DISMISS_ACTION = 'daytidy-onboarding-dismiss';
    const MODAL_ID = 'daytidy-offering-wizard';
    const PAGE_PICKER_LIMIT = 100;

    private State $state;

    public function __construct(?State $state = null)
    {
        self::$profile = Profile::getInstance();
        $this->state = $state ?: new State();
    }

    public function init(): void
    {
        add_filter('DayTidy/F__DayTidy/Menus__all/menus', [$this, 'menus']);
        add_action('load-admin_page_' . OnboardingMenu::PAGE, [$this, 'legacyRedirect']);
        add_action('admin_footer', [$this, 'modal']);
        add_action('admin_notices', [$this, 'adminNotice']);
        add_action('DayTidy/A__views/layouts/default__after_header', [$this, 'notice']);
        add_action('admin_post_' . self::DISMISS_ACTION, [$this, 'dismissRedirect']);
        add_action('DayTidy/A__views/menus/dashboard__content', [$this, 'dashboardCard']);

        new Complete();
        new Dismiss();
    }

    /**
     * @param mixed[] $menus
     * @return mixed[]
     */
    public function menus(array $menus): array
    {
        $menus[] = new OnboardingMenu();

        return $menus;
    }

    public static function canUse(): bool
    {
        return current_user_can(Capabilities::MANAGE_SETTINGS) && current_user_can(Capabilities::MANAGE_OFFERINGS);
    }

    public static function url(): string
    {
        return admin_url('edit.php?post_type=' . Offering::PT) . '#' . self::MODAL_ID;
    }

    public function legacyRedirect(): void
    {
        if (!self::canUse()) wp_die(esc_html__('You cannot access this section.', 'daytidy'), '', ['response' => 403]);

        wp_safe_redirect(self::url());
        exit;
    }

    public function modal(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'edit' || $screen->post_type !== Offering::PT || !self::canUse()) return;

        $pages = get_pages([
            'post_status' => 'publish',
            'sort_column' => 'post_title',
            'number' => self::PAGE_PICKER_LIMIT,
        ]);
        $pages = array_values(array_filter($pages, static function($page): bool
        {
            return $page instanceof WP_Post && current_user_can('edit_post', $page->ID);
        }));

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shared modal wraps trusted generated markup sanitized by the product allowlist.
        echo Kses::page(Modal::render([
            'id' => self::MODAL_ID,
            'class' => 'daytidy-ui daytidy-offering-wizard-modal',
            'title' => __('Offering Wizard', 'daytidy'),
            'size' => 'xl',
            'mount_to_body' => true,
            'body_class' => 'daytidy-scrollable-content daytidy-scrollable-content-vertical',
            'close_label' => __('Close Offering Wizard', 'daytidy'),
            'body_html' => $this->render('onboarding.wizard', [
                'cards' => UseCases::cards(),
                'pages' => $pages,
                'nonce' => wp_create_nonce('daytidy-onboarding-complete'),
            ]),
        ]));
    }

    public function notice(bool $wrapped = true): void
    {
        if (!$this->state->shouldPrompt()) return;

        $notice = $this->render('onboarding.notice', [
            'native_controls' => !Screens::owns(get_current_screen()),
            'url' => self::url(),
            'dismiss_url' => add_query_arg(
                '_wpnonce',
                wp_create_nonce(self::DISMISS_ACTION),
                admin_url('admin-post.php?action=' . self::DISMISS_ACTION)
            ),
        ]);

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated onboarding notice markup.
        if ($wrapped) echo Kses::page('<div class="' . Html::get_daytidy_class('notice-area', 'admin') . '">' . $notice . '</div>');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated onboarding notice markup.
        else echo Kses::page($notice);
    }

    public function adminNotice(): void
    {
        if ($this->isDayTidyDefaultLayoutScreen()) return;

        $this->notice(false);
    }

    private function isDayTidyDefaultLayoutScreen(): bool
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) return false;

        return in_array((string) $screen->base, [
            'toplevel_page_daytidy',
            'daytidy_page_daytidy-help-support',
            'daytidy_page_daytidy-notification-center',
            'daytidy_page_daytidy-reports',
            'daytidy_page_daytidy-settings',
        ], true);
    }

    public function dismissRedirect(): void
    {
        if (!current_user_can(Capabilities::MANAGE_SETTINGS))
        {
            wp_die(esc_html__('You cannot access this section.', 'daytidy'));
        }

        check_admin_referer(self::DISMISS_ACTION);
        $this->state->dismiss();

        $redirect = wp_get_referer();
        if (!$redirect) $redirect = admin_url();

        wp_safe_redirect($redirect);
        exit;
    }

    public function dashboardCard(): void
    {
        if (!$this->state->shouldPrompt()) return;

        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the complete generated dashboard card markup.
        echo Kses::page($this->render('onboarding.dashboard-card', [
            'url' => self::url(),
            'show_dismiss' => true,
            'nonce' => wp_create_nonce('daytidy-onboarding-dismiss'),
        ]));
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
