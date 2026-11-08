<?php
namespace DayTidy;

use DayTidy\Plugin\Profile;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Metabox as BaseMetabox;
use Webilia\WP\Traits\View;

abstract class Metabox extends BaseMetabox implements MetaboxInterface
{
    use View;

    /**
     * Constructor
     *
     * @param mixed[] $args
     */
    public function __construct(array $args)
    {
        parent::__construct($args);

        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    /**
     * To display a taxonomy pool
     * Ability to add term to pool and sort the terms
     * Also ability to add new terms to the taxonomy
     * Used for Hosts and Locations
     *
     * @param mixed[] $data
     * @return string
     */
    public function taxonomyPool(array $data): string
    {
        return self::render('partials.taxonomies.pool', $data);
    }
}
