<?php
namespace DayTidy\Menu\Menus;

use DayTidy\Capabilities;
use DayTidy\Menu\Base;
use DayTidy\Onboarding\UseCases;
use WP_Post;

class Onboarding extends Base
{
    const PAGE = 'daytidy-onboarding';
    const PAGE_PICKER_LIMIT = 100;

    public function __construct()
    {
        parent::__construct([
            'parent' => '',
            'type' => Base::SUB,
            'capability' => Capabilities::MANAGE_SETTINGS,
            'slug' => self::PAGE,
            'callback' => [$this, 'output'],
            'position' => 29,
        ]);
    }

    public function label(): string
    {
        return esc_html__('Setup Wizard', 'daytidy');
    }

    public function title(): string
    {
        return esc_html__('Setup Wizard', 'daytidy');
    }

    public function output(): void
    {
        $cards = UseCases::cards();
        $pages = get_pages([
            'post_status' => 'publish',
            'sort_column' => 'post_title',
            'number' => self::PAGE_PICKER_LIMIT,
        ]);
        $pages = array_values(array_filter($pages, function($page)
        {
            return $page instanceof WP_Post && current_user_can('edit_post', $page->ID);
        }));

        $this->print('onboarding.wizard', [
            'cards' => $cards,
            'pages' => $pages,
            'nonce' => wp_create_nonce('daytidy-onboarding-complete'),
            'dismiss_nonce' => wp_create_nonce('daytidy-onboarding-dismiss'),
        ]);
    }
}
