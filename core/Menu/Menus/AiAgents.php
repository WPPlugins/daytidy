<?php
namespace DayTidy\Menu\Menus;

use DayTidy\AgentAccess\Settings as AgentSettings;
use DayTidy\Application\ServiceError;
use DayTidy\Assets;
use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use Throwable;
use Webilia\WP\Interfaces\Initiable;

final class AiAgents extends Base implements Initiable
{
    public const PAGE = 'daytidy-ai';
    public const TAB = 'ai-agents';

    /** @var array<string, mixed> */
    private array $result = [];
    private string $error = '';

    public function __construct()
    {
        parent::__construct(['parent' => '', 'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE, 'callback' => [$this, 'output'], 'position' => 29]);
        $this->tab = self::section();
    }

    public static function section(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
        $section = ($_GET['page'] ?? '') === self::PAGE ? ($_GET['tab'] ?? '') : ($_GET['section'] ?? '');
        return is_string($section) && isset(self::tabs()[$section]) ? $section : 'overview';
    }

    public function label(): string { return __('Settings', 'daytidy'); }
    public function title(): string { return $this->label(); }

    public static function url(string $tab = 'overview'): string
    {
        return add_query_arg(['page' => 'daytidy-settings', 'tab' => self::TAB,
            'section' => isset(self::tabs()[$tab]) ? $tab : 'overview'], admin_url('admin.php'));
    }

    /** @return array<string, array{title:string,icon:string}> */
    public static function tabs(): array
    {
        return [
            'overview' => ['title' => __('Overview', 'daytidy'), 'icon' => 'wui-icon--general'],
            'guest-booking' => ['title' => __('Guest Booking', 'daytidy'), 'icon' => 'wui-icon--calendar-add'],
            'owner-access' => ['title' => __('Owner Access (Pro)', 'daytidy'), 'icon' => 'wui-icon--account'],
            'security-activity' => ['title' => __('Security & Activity', 'daytidy'), 'icon' => 'wui-icon--key'],
        ];
    }

    public function init(): void
    {
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings__output/content', [$this, 'settingsContent'], 10, 2);
    }

    public function settingsContent(string $content, Settings $menu): string
    {
        if ($menu->tab !== self::TAB) return $content;
        self::enforce();
        return self::render('menus.ai-agents.index', $this->viewData(false));
    }

    public function loadSettings(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only route selection.
        if (($_GET['tab'] ?? '') === self::TAB) $this->load();
    }

    public function assets(): void
    {
        wp_enqueue_script('daytidy-backend-ai-connections', Assets::url('dist/js/backend-ai-connections.min.js'),
            ['jquery', 'daytidy-backend', 'webilia-ui-v1-busy', 'webilia-ui-v1-toast'], (new Assets())->version(), true);
    }

    public function load(): void
    {
        self::enforce();
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        nocache_headers();
        header('Cache-Control: private, no-store, max-age=0');
        header('Referrer-Policy: no-referrer');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
        {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy navigation only; actions require POST.
            if (($_GET['page'] ?? '') === self::PAGE)
            {
                wp_safe_redirect(self::url($this->tab));
                exit;
            }

            return;
        }

        $async = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings::submit verifies the action-specific nonce before accessing storage.
        $input = wp_unslash($_POST);
        try
        {
            $this->result = AgentSettings::submit('POST', $input);
        }
        catch (ServiceError $error)
        {
            if ($error->reason() === ServiceError::FORBIDDEN)
            {
                $message = esc_html__('This AI Agents request is not authorized. Reload the settings page and try again.', 'daytidy');
                if ($async) wp_send_json_error(['message' => $message], 403);
                wp_die($message, '', ['response' => 403]);
            }

            $this->error = self::errorMessage($error->reason());
            if ($async) wp_send_json_error(['message' => esc_html($this->error)], 400);
        }
        catch (Throwable $error)
        {
            $this->error = self::errorMessage(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($async) wp_send_json_error(['message' => esc_html($this->error)], 500);
        }

        if ($async) $this->sendUpdate();
        if ($this->error || $this->result) return;
        wp_safe_redirect(add_query_arg('agent_updated', '1', self::url($this->tab)), 303);
        exit;
    }

    public function output(): void
    {
        self::enforce();
        $menu = new Settings();
        $menu->tab = self::TAB;
        $menu->output();
    }

    private function sendUpdate(): void
    {
        try
        {
            $data = $this->viewData(true);
            $html = self::render('menus.ai-agents.panels', $data);
        }
        catch (Throwable $failure)
        {
            $message = isset($this->result['health'])
                ? __('The discovery check ran, but its results could not be displayed. Try opening this tab again.', 'daytidy')
                : __('Your changes were saved, but the page could not update. Reopen this tab to see the latest settings.', 'daytidy');
            wp_send_json_error(['message' => esc_html($message)], 500);
        }

        [$success, $message] = $data['healthFeedback'] ?? [true, __('Your AI Agents settings were saved.', 'daytidy')];
        $response = ['html' => $html, 'message' => esc_html($message)];
        if (!$success) wp_send_json_error($response);
        wp_send_json_success($response);
    }

    /** @return array<string, mixed> */
    private function viewData(bool $async): array
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Informational redirect flag.
        $updated = !$async && ($_GET['agent_updated'] ?? '') === '1';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $data = [];
        $health = $this->result['health'] ?? [];
        $error = $this->error;
        try { $data = AgentSettings::read(); }
        catch (Throwable $failure)
        {
            if ($async) throw $failure;
            $error = __('AI Agents settings are temporarily unavailable. Reload the page and contact your hosting provider if the problem continues.', 'daytidy');
        }

        $healthFeedback = null;
        if ($health)
        {
            $passed = !in_array(false, array_column($health, 'passed'), true);
            $healthFeedback = [$passed, $passed ? __('Your discovery link passed all checks.', 'daytidy')
                : __('The discovery check found a problem. Open Advanced details to see which checks failed.', 'daytidy')];
        }

        $tab = $this->tab;
        $tabUrls = [];
        foreach (array_keys(self::tabs()) as $key) $tabUrls[$key] = self::url($key);
        $agentSections = self::tabs();
        return compact('data', 'health', 'healthFeedback', 'error', 'updated', 'async', 'tab', 'tabUrls', 'agentSections');
    }

    private static function enforce(): void
    {
        if (!current_user_can(Capabilities::MANAGE_SETTINGS))
            wp_die(esc_html__('You cannot manage AI Agents on this site.', 'daytidy'), '', ['response' => 403]);
    }

    private static function errorMessage(string $reason): string
    {
        switch ($reason)
        {
            case ServiceError::INVALID_ARGUMENT:
                return __('Check the submitted fields or reload the page before resubmitting.', 'daytidy');
            case ServiceError::FEATURE_UNAVAILABLE:
                return __('This action is unavailable. Check that your site uses HTTPS and see the troubleshooting steps on this tab.', 'daytidy');
            case 'payment_method_unsupported':
                return __('Stripe guest payments require a configured gateway, matching mode and seller profile, verified issuer, and a webhook signing secret.', 'daytidy');
            case 'stripe_merchant_unsupported':
                return __('Check the Stripe account country, charge capability, and Business Network profile.', 'daytidy');
            case 'stripe_merchant_unavailable':
                return __('Stripe could not verify your account and Business Network profile. Check your gateway keys and Stripe access.', 'daytidy');
            default:
                return __('The request could not be completed. Please try again.', 'daytidy');
        }
    }
}
