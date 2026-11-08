<?php
namespace DayTidy\Woo;

use DayTidy\Entities\Offering;
use WC_Data_Exception;
use WC_Product;

class OfferingOptions
{
    /**
     * @param Offering $offering
     * @param int $option_id
     * @return int
     * @throws WC_Data_Exception
     */
    public static function create(Offering $offering, int $option_id): int
    {
        // Option
        $option = $offering->getOptions()->get($option_id);

        // Post
        $post = $offering->get();

        $product = new WC_Product();
        $product->set_name($post->post_title.': '.$option->title());
        $product->set_description($option->publicDescription());
        $product->set_short_description($post->post_title);
        $product->set_regular_price((string) $option->price());
        $product->set_price((string) $option->price());
        $product->set_catalog_visibility('hidden');
        $product->set_virtual(true);

        $product_id = $product->save();

        // Set the relation
        update_post_meta($product_id, 'daytidy_option', $offering->id().':'.$option_id);

        // Trigger Action
        do_action('DayTidy/A__DayTidy/Woo/Options__create/created', $product_id, $offering->id(), $option_id);

        return $product_id;
    }

    /**
     * @param int $product_id
     * @param Offering $offering
     * @param int $option_id
     * @return int
     * @throws WC_Data_Exception
     */
    public static function update(int $product_id, Offering $offering, int $option_id): int
    {
        // Option
        $option = $offering->getOptions()->get($option_id);

        // Post
        $post = $offering->get();

        $product = new WC_Product($product_id);
        $product->set_name($post->post_title.': '.$option->title());
        $product->set_description($option->publicDescription());
        $product->set_short_description($post->post_title);
        $product->set_regular_price((string) $option->price());
        $product->set_price((string) $option->price());
        $product->set_catalog_visibility('hidden');
        $product->save();

        // Trigger Action
        do_action('DayTidy/A__DayTidy/Woo/Options__update/updated', $product_id, $offering->id(), $option_id);

        return $product_id;
    }
}
