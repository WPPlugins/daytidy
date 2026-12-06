<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Menu\Base;
use DayTidy\Connect\Permissions;
use DayTidy\Connect\Connection;
use DayTidy\Connect\Hub;
use DayTidy\Connect\Product;

final class WebiliaConnect extends Base
{
    public function __construct()
    {
        parent::__construct(['parent' => 'daytidy', 'capability' => 'manage_options', 'slug' => 'daytidy-connect', 'callback' => [$this, 'output'], 'position' => 30]);
        $tab = $_GET['tab'] ?? '';
        $this->tab = Hub::tab(is_string($tab) ? $tab : '');
    }
    public function label(): string { return esc_html__('Webilia Connect', 'daytidy'); }
    public function title(): string { return esc_html__('Webilia Connect', 'daytidy'); }
    /** @return array<int, array<string, mixed>> */
    public function navigation(): array
    {
        $tabs = [
            ['title' => __('Connect', 'daytidy'), 'url' => Connection::url(), 'selected' => $this->tab === 'connect', 'icon' => 'wui-icon--plug'],
        ];
        if (Product::installed()) $tabs[] = ['title' => __('Licenses', 'daytidy'), 'url' => Connection::url('licenses'), 'selected' => $this->tab === 'licenses', 'icon' => 'wui-icon--key'];

        return $tabs;
    }
    public function output(): void
    {
        Permissions::enforce();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hub escapes product markup and shared renderers escape status text.
        echo Hub::render($this->tab);
    }
}
