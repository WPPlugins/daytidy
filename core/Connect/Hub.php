<?php
namespace DayTidy\Connect;

use DayTidy\Admin\CampaignBanners;
use DayTidy\Html;
use DayTidy\Licensing\License;
use DayTidy\Vendor\Webilia\Connect\WordPress\ConnectionStatus;
use Webilia\UI\Badge;
use Webilia\UI\Notice;
use Webilia\UI\Modal;
use Throwable;

final class Hub
{
    public static function render(string $tab): string
    {
        Permissions::enforce();
        $connection = null;
        $connected = false;
        try
        {
            if (Connection::available())
            {
                $connection = new ConnectionStatus(Connection::client());
                $connected = $connection->isConnected();
            }
        }
        catch (Throwable $e) { $connected = false; }

        $authorization = Authorization::resolve();
        $html = '<hr class="wp-header-end"><div class="wrap wui daytidy-ui daytidy-connect"><div class="wui-stack">';
        $key = 'daytidy_connect_notice_' . get_current_user_id();
        $notice = get_transient($key);
        if (is_array($notice))
        {
            $html .= Notice::render($notice);
            delete_transient($key);
        }

        if (!Connection::available()) $html .= Notice::render(['tone' => 'warning', 'message' => Connection::requirementMessage()]);
        if ($connected && (($connection && $connection->error() !== '') || in_array($authorization['verification'], ['unavailable', 'cached'], true))) $html .= Notice::render(['tone' => 'warning', 'message' => __('Verification is temporarily unavailable. Only unexpired previously verified access is retained.', 'daytidy')]);
        $html .= CampaignBanners::render($tab === 'licenses' ? 'licenses-top' : 'connect-top');
        if ($tab === 'connect')
        {
            $html .= '<section class="wui-card"><div class="wui-stack"><div class="daytidy-connect-card-heading"><div class="wui-inline"><h2 class="' . Html::get_daytidy_class('title--lg', 'admin') . ' daytidy-leading-normal">' . esc_html__('Website connection', 'daytidy') . '</h2>';
            $html .= Badge::render(['label' => $connected ? __('Connected', 'daytidy') : __('Disconnected', 'daytidy'), 'tone' => $connected ? 'success' : 'neutral']) . '</div>';
            if ($connected) $html .= self::operation('refresh', __('Refresh status', 'daytidy'), false, true);
            $html .= '</div>';
            if (Connection::account() !== '') $html .= '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html(Connection::account()) . '</p>';
            $html .= '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html__('Connecting registers eligible DayTidy Pro access to this website and may use a license seat. Download Pro from your Webilia account, then install and activate it from the WordPress Plugins screen.', 'daytidy') . '</p><div class="wui-inline">';
            if (!$connected && Connection::available()) $html .= '<a class="wui-button daytidy-button wui-button--primary" href="' . esc_url(Controller::actionUrl('start')) . '">' . esc_html__('Connect with Webilia', 'daytidy') . '</a>';
            else if ($connected)
            {
                $html .= '<a class="wui-button daytidy-button wui-button--primary" href="https://my.webilia.com/" target="_blank" rel="noopener noreferrer">' . esc_html__('Manage account', 'daytidy') . '</a>';
                $html .= '<button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" data-wui-modal-open="#daytidy-connect-disconnect">' . esc_html__('Disconnect website from Webilia', 'daytidy') . '</button>';
            }

            $html .= '</div></div></section>';
        }

        $installed = Product::installed();
        $active = Product::active();
        $html .= '<section class="wui-card"><div class="wui-stack"><h2 class="' . Html::get_daytidy_class('title--lg', 'admin') . ' daytidy-leading-normal">DayTidy Pro</h2><div class="wui-inline">';
        $html .= Badge::render(['label' => $active ? __('Plugin active', 'daytidy') : ($installed ? __('Installed / Inactive', 'daytidy') : __('Not installed', 'daytidy')), 'tone' => $active ? 'success' : 'neutral']);
        $source = $authorization['source'] === 'connect' ? __('Authorized through Webilia Connect', 'daytidy') : ($authorization['source'] === 'manual' ? __('Authorized through license code', 'daytidy') : __('Pro access is not authorized', 'daytidy'));
        $html .= Badge::render(['label' => $source, 'tone' => $authorization['use'] ? 'success' : 'warning']) . Badge::render(['label' => $authorization['update'] ? __('Updates authorized', 'daytidy') : __('Updates not authorized', 'daytidy'), 'tone' => $authorization['update'] ? 'success' : 'neutral']) . '</div>';
        if (!$active)
        {
            $html .= '<a class="wui-button daytidy-button wui-button--primary" href="https://my.webilia.com/" target="_blank" rel="noopener noreferrer">' . esc_html__('Download DayTidy Pro', 'daytidy') . '</a>';
        }

        if (!$authorization['use']) $html .= '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html__('A website connection alone does not grant Pro access. Use an eligible account or a valid license code.', 'daytidy') . '</p><a class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" href="https://api.webilia.com/go/daytidy-pro">' . esc_html__('View DayTidy Pro', 'daytidy') . '</a>';
        if ($tab !== 'licenses') $html .= '<a class="wui-button daytidy-button wui-button--link daytidy-button--link" href="' . esc_url(Connection::url('licenses')) . '">' . esc_html__('Use a license code instead', 'daytidy') . '</a>';
        $html .= '</div></section>';
        if ($tab === 'licenses')
        {
            $record = License::record(Product::ID);
            $html .= '<section class="wui-card"><div class="wui-stack"><div class="daytidy-connect-card-heading"><h2 class="' . Html::get_daytidy_class('title--lg', 'admin') . ' daytidy-leading-normal">' . esc_html__('License code', 'daytidy') . '</h2>';
            if (!empty($record['license_key'])) $html .= self::manual('daytidy-refresh-license', __('Refresh license code', 'daytidy'), false, true);
            $html .= '</div><p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html(License::messageForStatus(License::manualStatus(Product::ID))) . '</p>';
            if (!empty($record['license_key'])) $html .= '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html__('A license code is saved. It remains independent of Webilia Connect.', 'daytidy') . '</p>';
            $html .= self::manual('daytidy-activate-license', __('Activate license code', 'daytidy'), true);
            if (!empty($record['license_key']))
            {
                $html .= '<div class="wui-actions"><button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" data-wui-modal-open="#daytidy-license-deactivate">' . esc_html__('Deactivate license code', 'daytidy') . '</button></div>';
                if ($authorization['source'] === 'connect') $html .= Notice::render(['message' => __('Deactivating the license code will not disable Pro access granted by Webilia Connect.', 'daytidy')]);
            }

            $html .= '</div></section>';
            $html .= CampaignBanners::render('licenses-bottom');
        }

        $html .= Modal::render(['id' => 'daytidy-connect-disconnect', 'class' => 'daytidy-ui', 'title' => __('Disconnect website from Webilia', 'daytidy'), 'body_html' => '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html__('This disconnect affects other Webilia products using this website connection. Independent license codes are retained.', 'daytidy') . '</p>', 'footer_html' => self::operation('disconnect', __('Disconnect website from Webilia', 'daytidy')), 'close_label' => __('Close', 'daytidy')]);
        $html .= Modal::render(['id' => 'daytidy-license-deactivate', 'class' => 'daytidy-ui', 'title' => __('Deactivate license code', 'daytidy'), 'body_html' => '<p class="' . Html::get_daytidy_class('description--sm', 'admin') . ' daytidy-leading-21 daytidy-text-content-muted">' . esc_html__('Deactivate the saved code for this website? Webilia Connect remains connected and may still authorize Pro.', 'daytidy') . '</p>', 'footer_html' => self::manual('daytidy-deactivate-license', __('Deactivate license code', 'daytidy')), 'close_label' => __('Close', 'daytidy')]);
        return $html . '</div></div>';
    }

    private static function operation(string $operation, string $label, bool $primary = false, bool $refresh = false): string
    {
        return '<form method="post" action="' . esc_url(Controller::actionUrl($operation)) . '" data-daytidy-connect-operation' . ($refresh ? ' class="daytidy-connect-refresh"' : '') . '>'
            . ($refresh ? self::refreshButton($label) : '<button type="submit" class="wui-button daytidy-button' . ($primary ? ' wui-button--primary' : ' wui-button--secondary daytidy-button--secondary') . '">' . esc_html($label) . '</button>') . '</form>';
    }

    private static function manual(string $action, string $label, bool $key = false, bool $refresh = false): string
    {
        return '<form method="post" action="' . esc_url(admin_url('admin-ajax.php')) . '" data-daytidy-connect-license class="wui-stack' . ($refresh ? ' daytidy-connect-refresh' : '') . '" data-failure="' . esc_attr__('The request failed. Please try again.', 'daytidy') . '" data-action="' . esc_attr($action) . '"><input type="hidden" name="action" value="' . esc_attr($action) . '"><input type="hidden" name="daytidy_license[product_id]" value="daytidy-pro">'
            . wp_nonce_field($action, '_wpnonce', true, false)
            . ($key ? '<div class="wui-inline daytidy-connect-license-row"><label class="' . Html::get_daytidy_class(['fields-label', 'fields-gap'], 'admin') . '"><span class="daytidy-connect-license-label">' . esc_html__('License code', 'daytidy') . '</span><input class="wui-input daytidy-input ' . Html::get_daytidy_class('fields', 'admin') . '" type="password" name="daytidy_license[license_key]" autocomplete="new-password" required></label>' : '')
            . ($refresh ? self::refreshButton($label) : '<button type="submit" class="wui-button daytidy-button' . ($key ? ' wui-button--primary' : ' wui-button--secondary daytidy-button--secondary') . '">' . esc_html($label) . '</button>')
            . ($key ? '</div>' : '') . '<div data-daytidy-connect-message></div></form>';
    }

    private static function refreshButton(string $label): string
    {
        return '<button type="submit" class="wui-button wui-button--tertiary wui-button--icon daytidy-button daytidy-button--tertiary daytidy-button--icon" aria-label="' . esc_attr($label) . '" title="' . esc_attr($label) . '"><span class="wui-icon daytidy-admin-icon wui-icon--reset" aria-hidden="true"></span></button>';
    }
}
