<?php
namespace DayTidy\Connect;

use DayTidy\Vendor\Webilia\Connect\WordPress\ConnectionStatus;
use Throwable;
use RuntimeException;

final class Controller
{
    public function init(): void
    {
        add_action('admin_init', [$this, 'callback'], 0);
        foreach (['start', 'refresh', 'disconnect'] as $operation)
        {
            add_action('admin_post_daytidy_connect_' . $operation, function () use ($operation): void
            {
                $this->perform($operation);
            });
        }
    }

    public static function actionUrl(string $operation): string
    {
        return wp_nonce_url(admin_url('admin-post.php?action=daytidy_connect_' . $operation), 'daytidy_connect_' . $operation);
    }

    public function callback(): void
    {
        if (($GLOBALS['pagenow'] ?? '') !== 'admin-post.php' || ($_GET['action'] ?? '') !== 'daytidy_connect_callback') return;
        if (!Permissions::manage())
        {
            // Drop sensitive callback parameters even if the initiating user's
            // permissions or login have changed since the flow began.
            wp_safe_redirect(admin_url('index.php'));
            exit;
        }

        try
        {
            $code = isset($_GET['webilia_connect_code']) && is_string($_GET['webilia_connect_code']) ? sanitize_text_field(wp_unslash($_GET['webilia_connect_code'])) : '';
            $state = isset($_GET['webilia_connect_state']) && is_string($_GET['webilia_connect_state']) ? sanitize_text_field(wp_unslash($_GET['webilia_connect_state'])) : '';
            Connection::complete($code, $state);
            self::notice('success', __('Website connected. Eligible DayTidy Pro access has been registered.', 'daytidy'));
        }
        catch (Throwable $e) { self::notice('danger', __('The connection could not be completed. Start again from Webilia Connect.', 'daytidy')); }

        wp_safe_redirect(Connection::url());
        exit;
    }

    public function perform(string $operation): void
    {
        Permissions::enforce();
        check_admin_referer('daytidy_connect_' . $operation);
        if ($operation !== 'start' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_die(esc_html__('This action requires a form submission.', 'daytidy'), '', ['response' => 405]);
        try
        {
            if ($operation === 'start')
            {
                $url = Connection::begin();
                $host = wp_parse_url($url, PHP_URL_HOST);
                if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($host, ['my.webilia.com', 'api.webilia.com'], true))
                {
                    if ($url !== Connection::url()) throw new RuntimeException('Invalid authorization destination.');
                }

                wp_redirect($url);
                exit;
            }

            if ($operation === 'disconnect')
            {
                Connection::disconnect();
                self::notice('success', __('Website disconnected. Independent license codes are unchanged.', 'daytidy'));
            }

            if ($operation === 'refresh')
            {
                ConnectionStatus::clearCache();
                $status = new ConnectionStatus(Connection::client());
                $connected = $status->isConnected();
                $result = Authorization::resolve(true);
                $connected = $connected && Connection::connected();
                delete_site_transient('update_plugins');
                $unavailable = $status->error() !== '' || in_array($result['verification'], ['unavailable', 'cached'], true);
                if (!$connected) self::notice('warning', __('The website connection could not be verified. Reconnect with Webilia. Independent license codes are unchanged.', 'daytidy'));
                else self::notice($unavailable ? 'warning' : 'success', $unavailable
                    ? __('Verification is temporarily unavailable. Unexpired previously verified access remains available.', 'daytidy')
                    : __('Connection and authorization checked.', 'daytidy'));
            }
        }
        catch (Throwable $e)
        {
            self::notice('danger', $e instanceof OperationException ? $e->getMessage() : __('The action could not be completed. Check connection and authorization requirements, then try again.', 'daytidy'));
        }

        wp_safe_redirect(Connection::url());
        exit;
    }

    public static function notice(string $tone, string $message): void
    {
        set_transient('daytidy_connect_notice_' . get_current_user_id(), ['tone' => $tone, 'message' => $message], 60);
    }
}
