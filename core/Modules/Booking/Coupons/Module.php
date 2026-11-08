<?php
namespace DayTidy\Modules\Booking\Coupons;

use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Posts\Coupon;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'booking/core';
    public string $key = 'booking/coupons';
    public bool $default = false;

    public function name(): string
    {
        return esc_html__('Coupons', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Offer discounts.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'booking',
            'name' => esc_html__('Booking', 'daytidy'),
        ];
    }

    public function on(): void
    {
        (new Coupon())->init();
    }
}
