<?php
namespace DayTidy\Entities;

use DayTidy\DateTime;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Render\Price;
use Webilia\WP\Entities\Post;

class Coupon extends Post
{
    public function __construct(int $id)
    {
        parent::__construct($id);
    }

    /**
     * @return int|float|string
     */
    public function getDiscount(string $context = '')
    {
        $discount = $this->meta_get('daytidy_discount', 0);

        if ($context === 'display')
        {
            return $discount.'%';
        }

        return $discount;
    }

    /**
     * @return int|float|string
     */
    public function getDeduction(string $context = '')
    {
        $deduction = $this->meta_get('daytidy_deduction', 0);

        if ($context === 'display')
        {
            return (new Price($deduction))->render();
        }

        return $deduction;
    }

    /**
     * @return int|string
     */
    public function getLimit(string $context = '')
    {
        $limit = $this->meta_get('daytidy_limit', '');

        if ($context === 'display' && !$limit) return __('Unlimited', 'daytidy');

        return $limit;
    }

    /**
     * @return string
     */
    public function getPeriod(string $context = '')
    {
        $period = $this->meta_get('daytidy_period', '');

        if ($context === 'display')
        {
            if (!$period) return __('Unlimited', 'daytidy');

            return DateTime::render(explode(' - ', $period), '', null, '<br>');
        }

        return $period;
    }

    public function getUsage(): int
    {
        return (new CouponManager())->usage($this);
    }
}
