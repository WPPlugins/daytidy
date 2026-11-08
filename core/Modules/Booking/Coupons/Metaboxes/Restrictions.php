<?php
namespace DayTidy\Modules\Booking\Coupons\Metaboxes;

use DayTidy\Entities\Coupon as CouponEntity;
use DayTidy\Posts\Coupon;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;

class Restrictions extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_coupon_restrictions',
            'PT' => Coupon::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Restrictions', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Coupon Entity
        $coupon = new CouponEntity($post_id);

        return self::render('metaboxes.coupon.restrictions', [
            'post_id' => $post_id,
            'coupon' => $coupon,
            'metabox' => $this,
        ]);
    }
}
