<?php
namespace DayTidy\Entities;

/**
 * DayTidy Term Entity
 *
 * @package DayTidy\Entities
 */
abstract class Term extends \Webilia\WP\Entities\Term
{
    private bool $primary;

    /**
     * Constructor
     * @param int $id
     * @param bool $primary
     */
    public function __construct(int $id, bool $primary = false)
    {
        parent::__construct($id);

        $this->primary = $primary;
    }

    /**
     * Get Term Name
     *
     * @return string
     */
    public function name(): string
    {
        return $this->get()->name;
    }

    /**
     * Get Term Description
     *
     * @return string
     */
    public function description(): string
    {
        return $this->get()->description;
    }

    /**
     * Get Parent Id
     *
     * @return int
     */
    public function parentId(): int
    {
        return $this->get()->parent;
    }

    /**
     * Has Parent
     *
     * @return bool
     */
    public function hasParent(): bool
    {
        return (bool) $this->parentId();
    }

    public function isPrimary(): bool
    {
        return $this->primary;
    }

    /**
     * Featured Image ID
     *
     * @return int
     */
    public function imageId(): int
    {
        return (int) $this->meta_get('daytidy_featured_image', 0);
    }

    /**
     * Get Image Tag
     *
     * @param int $image_id
     * @param string|int[] $size
     * @param mixed[] $attr
     * @param bool $icon
     * @return string
     */
    public function image(int $image_id, $size, array $attr = [], bool $icon = false): string
    {
        return wp_get_attachment_image($image_id, $size, $icon, $attr);
    }
}
