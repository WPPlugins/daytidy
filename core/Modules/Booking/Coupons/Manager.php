<?php
namespace DayTidy\Modules\Booking\Coupons;

use DayTidy\Booking\Draft;
use DayTidy\Db;
use DayTidy\Entities\Coupon as CouponEntity;
use DayTidy\Modules;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Posts\Coupon as CouponPost;
use DayTidy\Render\Price;
use DateTimeImmutable;
use Exception;
use WP_Post;
use WP_Query;

class Manager
{
    public function normalize(string $code): string
    {
        return sanitize_text_field(trim($code));
    }

    public function post(string $code, bool $published_only = true): ?WP_Post
    {
        $code = $this->normalize($code);
        if ($code === '') return null;

        $posts = get_posts([
            'post_type' => CouponPost::PT,
            'post_status' => $published_only ? 'publish' : 'any',
            'title' => $code,
            'numberposts' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);

        $post = $posts[0] ?? null;

        return $post instanceof WP_Post ? $post : null;
    }

    /**
     * @return array{0: bool, 1: string, 2: CouponEntity|null}
     */
    public function validate(string $code, bool $check_usage = true, int $pending_usage = 0, int $exclude_booking_id = 0): array
    {
        $code = $this->normalize($code);
        if ($code === '') return [true, '', null];

        if (!Modules::enabled('booking/coupons'))
        {
            return [false, esc_html__('Coupons module is disabled.', 'daytidy'), null];
        }

        $post = $this->post($code);
        if (!$post)
        {
            return [false, esc_html__('Invalid coupon code.', 'daytidy'), null];
        }

        $coupon = new CouponEntity($post->ID);
        if (!$this->isPeriodValid($coupon))
        {
            return [false, esc_html__('Coupon is not available.', 'daytidy'), null];
        }

        if ($check_usage && $this->hasReachedLimit($coupon, $pending_usage, $exclude_booking_id))
        {
            return [false, esc_html__('Coupon usage limit has been reached.', 'daytidy'), null];
        }

        return [true, '', $coupon];
    }

    /**
     * @return array{0: bool, 1: string, 2: CouponEntity|null}
     */
    public function validateDraft(Draft $draft, bool $check_usage = true, int $pending_usage = 0): array
    {
        return $this->validate($draft->getCoupon(), $check_usage, $pending_usage, $draft->usesAppointments() ? $draft->availabilityExcludedBookingId() : 0);
    }

    public function discount(string $code, float $subtotal, bool $validate = true, bool $check_usage = true, int $exclude_booking_id = 0): float
    {
        if ($subtotal <= 0) return 0.0;

        if ($validate)
        {
            [$valid, , $coupon] = $this->validate($code, $check_usage, 0, $exclude_booking_id);
            if (!$valid || !$coupon) return 0.0;
        }
        else
        {
            $post = $this->post($code, false);
            if (!$post) return 0.0;

            $coupon = new CouponEntity($post->ID);
        }

        $rate = (float) $coupon->getDiscount();
        $deduction = (float) $coupon->getDeduction();

        $discount = 0.0;
        if ($rate > 0) $discount += ($subtotal * $rate) / 100;
        if ($deduction > 0) $discount += $deduction;

        return Price::normalize(min($discount, $subtotal));
    }

    public function usage(CouponEntity $coupon, int $exclude_booking_id = 0): int
    {
        $post = $coupon->get();
        if (!$post instanceof WP_Post) return 0;

        $query = new WP_Query([
            'post_type' => BookingPost::PT,
            'post_status' => 'any',
            'posts_per_page' => 1,
            'post__not_in' => $exclude_booking_id > 0 ? [$exclude_booking_id] : [],
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => 'daytidy_coupon',
                    'value' => $post->post_title,
                    'compare' => '=',
                ],
            ],
        ]);
        $db = new Db();
        $held = $db->getVar($db->prepare(
            "SELECT COUNT(DISTINCT l.booking_post_id) FROM `#__daytidy_booking_lines` l
             INNER JOIN `#__postmeta` m ON m.post_id=l.booking_post_id AND m.meta_key='daytidy_coupon' AND m.meta_value=%s
             WHERE l.status=%s AND l.hold_until>UNIX_TIMESTAMP() AND l.reserves_capacity=1 AND l.booking_post_id<>%d",
            $post->post_title, BookingPost::PENDING_REGISTRATION, $exclude_booking_id
        ));

        return (int) $query->found_posts + (int) $held;
    }

    public function hasReachedLimit(CouponEntity $coupon, int $pending_usage = 0, int $exclude_booking_id = 0): bool
    {
        $limit = (int) $coupon->meta_get('daytidy_limit', 0);
        if ($limit <= 0) return false;

        return ($this->usage($coupon, $exclude_booking_id) + max(0, $pending_usage)) >= $limit;
    }

    private function isPeriodValid(CouponEntity $coupon): bool
    {
        $period = $coupon->meta_get('daytidy_period', '');
        if (!trim($period)) return true;

        [$from, $to] = array_pad(explode(' - ', $period), 2, '');
        $now = time();

        $from_timestamp = $this->periodTimestamp($from);
        if ($from_timestamp !== null && $now < $from_timestamp) return false;

        $to_timestamp = $this->periodTimestamp($to);
        if ($to_timestamp !== null && $now > $to_timestamp) return false;

        return true;
    }

    private function periodTimestamp(string $datetime): ?int
    {
        $datetime = trim($datetime);
        if ($datetime === '') return null;

        try
        {
            return (new DateTimeImmutable($datetime, wp_timezone()))->getTimestamp();
        }
        catch (Exception $e)
        {
            return null;
        }
    }
}
