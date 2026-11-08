<?php
namespace DayTidy\Licensing;

class Products
{
    /**
     * @var array<string, mixed[]>
     */
    private static array $products = [];

    /**
     * @param mixed[] $product
     */
    public static function register(array $product): void
    {
        $id = sanitize_key((string) ($product['id'] ?? ''));

        if ($id === '') return;

        self::$products[$id] = array_merge([
            'id' => $id,
            'name' => $id,
            'type' => 'product',
        ], $product, ['id' => $id]);

        self::$products = (array) apply_filters(
            'DayTidy/F__DayTidy/Licensing/Products__register/products',
            self::$products,
            $id
        );
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function all(): array
    {
        return (array) apply_filters('DayTidy/F__DayTidy/Licensing/Products__all/products', self::$products);
    }

    /**
     * @return mixed[]
     */
    public static function get(string $product_id): array
    {
        $products = self::all();

        return isset($products[$product_id]) && is_array($products[$product_id])
            ? $products[$product_id]
            : [
                'id' => sanitize_key($product_id),
                'name' => $product_id,
                'type' => 'product',
            ];
    }

    public static function active(string $product_id): bool
    {
        return License::isActive($product_id);
    }

    public static function reset(): void
    {
        self::$products = [];
    }
}
