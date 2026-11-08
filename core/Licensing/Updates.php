<?php
namespace DayTidy\Licensing;

use DayTidy\Connect\Authorization;
use DayTidy\Connect\Product;

class Updates
{
    public static function canUpdate(string $product_id): bool
    {
        if ($product_id === Product::ID) return (bool) Authorization::resolve()['update'];
        if (!License::isActive($product_id)) return false;

        $record = License::record($product_id);

        return (bool) ($record['update_eligible'] ?? false);
    }
}
