<?php
namespace DayTidy\Modules\Booking\Coupons\Metaboxes;

use DayTidy\Assets;
use DayTidy\Posts\Coupon;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;

class Details extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_coupon_details',
            'PT' => Coupon::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Coupon', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Editor Assets
        (new Assets())->editor();

        // Tabs
        $tabs = $this->tabs();

        // Metabox
        $metabox = $this;

        return self::render('metaboxes.coupon.details', compact('post_id', 'tabs', 'metabox'));
    }

    /**
     * @return mixed[]
     */
    public function tabs(): array
    {
        // Discount Metabox
        $discount = new Discount($this->post_type);

        // Restrictions Metabox
        $restrictions = new Restrictions($this->post_type);

        $tabs = [
            'tabs' => [
                [
                    'key' => 'discount',
                    'label' => esc_html__('Discount', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--hot-price',
                    'callback' => [$discount, 'output'],
                ],
                [
                    'key' => 'restrictions',
                    'label' => esc_html__('Restrictions', 'daytidy'),
                    'icon' => 'wui-icon daytidy-admin-icon wui-icon--search-area',
                    'callback' => [$restrictions, 'output'],
                ],
            ],
            'url' => '#',
            'selected' => 'discount',
        ];

        return apply_filters('DayTidy/F__DayTidy/Modules/Booking/Coupon/Metaboxes/Details__tabs/tabs', $tabs, $this);
    }
}
