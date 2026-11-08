<?php
namespace DayTidy\Db;

use DayTidy\Config;
use DayTidy\Data\Statuses;
use DayTidy\Interfaces\Advent as AdventInterface;
use DayTidy\Posts\Offering;
use DayTidy\Utils;
use DayTidy\Entities\Advent as AdventEntity;
use DayTidy\Entities\Offering as OfferingEntity;
use WP_Post;
use WP_Query;

class PostQuery
{
    /**
     * @var string[]
     */
    private array $postTypes;

    /**
     * @var string[]
     */
    private array $status;

    private int $limit;

    private string $orderby;

    private string $order;

    private string $metaKey;

    /**
     * @var mixed[]
     */
    private array $metaQuery;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->postTypes = [Offering::PT];
        $this->status = [Statuses::PUBLISH];
        $this->limit = -1;
        $this->orderby = 'title';
        $this->order = 'ASC';
        $this->metaKey = '';
        $this->metaQuery = [];
    }

    /**
     * Set Post Types
     *
     * @param string[] $postTypes
     * @return $this
     */
    public function postTypes(array $postTypes): PostQuery
    {
        $this->postTypes = $postTypes;
        return $this;
    }

    /**
     * Set Result Limit
     *
     * @param int $limit
     * @return $this
     */
    public function limit(int $limit): PostQuery
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Set Order Options
     *
     * @param string $orderby
     * @param string $order
     * @return $this
     */
    public function order(string $orderby, string $order): PostQuery
    {
        $this->orderby = $orderby;
        $this->order = $order;

        return $this;
    }

    /**
     * Set Meta Key
     *
     * @param string $key
     * @return $this
     */
    public function metaKey(string $key): PostQuery
    {
        $this->metaKey = $key;
        return $this;
    }

    /**
     * Set Meta Query
     *
     * @param mixed[] $meta
     * @return $this
     */
    public function metaQuery(array $meta): PostQuery
    {
        $this->metaQuery = $meta;
        return $this;
    }

    /**
     * Get WordPress Query Object
     *
     * @return WP_Query
     */
    public function get(): WP_Query
    {
        $args = [
            'post_type' => $this->postTypes,
            'posts_per_page' => $this->limit,
            'status' => $this->status,
            'order' => $this->order,
            'orderby' => $this->orderby,
            'meta_key' => $this->metaKey,
            'meta_query' => $this->metaQuery,
        ];

        return new WP_Query($args);
    }

    /**
     * Get Results of the Query
     *
     * @return WP_Post[]
     */
    public function results(): array
    {
        // Get Query
        $query = $this->get();

        // Results Array
        $results = [];

        // Populate Results Array
        if ($query->have_posts())
        {
            while ($query->have_posts())
            {
                // Prepare Post
                $query->the_post();

                // Push to Results
                $results[] = get_post();
            }

            // Restore original Post Data
            wp_reset_postdata();
        }

        return $results;
    }

    /**
     * Creates Entities by Entity Type and Returns
     *
     * @param string $type
     * @return AdventInterface[]
     */
    public function entities(string $type = AdventEntity::class): array
    {
        // Get Results
        $results = $this->results();

        // General Settings
        $generalSettings = Config::general();

        // Convert to Entities
        return Utils::map($results, function($result) use ($type, $generalSettings)
        {
            if ($type === OfferingEntity::class) return new OfferingEntity($result->ID, $generalSettings);
            else return new AdventEntity($result->ID, $generalSettings);
        });
    }
}
