<?php
namespace DayTidy\Licensing\Admin;

use DayTidy\Html;
use DayTidy\Kses;
use Webilia\UI\Notice;
use DayTidy\Capabilities;
use DayTidy\Licensing\License;
use DayTidy\Licensing\Products;
use DayTidy\Connect\Connection;
use DayTidy\Connect\Product;
use DayTidy\Connect\Permissions;

class Notices
{
    public function init(): void
    {
        add_action('DayTidy/A__views/layouts/default__after_header', [$this, 'render']);
        add_action('network_admin_notices', [$this, 'render']);
    }

    public function render(): void
    {
        if (!function_exists('current_user_can') || !Permissions::manage() || !Product::installed()) return;
        if (!$this->isDayTidyScreen()) return;

        foreach (Products::all() as $product)
        {
            $product_id = (string) ($product['id'] ?? '');
            if ($product_id === '') continue;

            $status = License::status($product_id);
            if ($status === License::STATUS_ACTIVE) continue;

            $name = (string) ($product['name'] ?? $product_id);
            $message = sprintf(
                // translators: Placeholder values.
                __('%1$s license status: %2$s', 'daytidy'),
                $name,
                License::messageForStatus($status)
            );

            echo '<div class="wui daytidy-ui ' . Html::get_daytidy_class('notice-area', 'admin') . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated alert markup.
            echo Kses::page(Notice::render(array_merge(['tone' => 'warning', 'message_html' => wp_kses_post(esc_html($message) . ' <a href="' . esc_url($this->url()) . '">' . esc_html__('Manage license', 'daytidy') . '</a>'), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')], [
                    'class' => 'daytidy-license-status-alert',
                    'dismissible' => false,
                ])));
            echo '</div>';
        }
    }

    private function isDayTidyScreen(): bool
    {
        if (!function_exists('get_current_screen')) return true;

        $screen = get_current_screen();
        if (!$screen) return true;

        $id = (string) $screen->id;
        $post_type = (string) $screen->post_type;

        return strpos($id, 'daytidy') !== false || strpos($post_type, 'daytidy') !== false;
    }

    private function url(): string
    {
        return Connection::url('licenses');
    }
}
