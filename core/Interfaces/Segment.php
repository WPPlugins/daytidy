<?php
namespace DayTidy\Interfaces;

use DayTidy\Interfaces\Segment as SegmentInterface;
use \Webilia\WP\Interfaces\Entity\Post as PostInterface;
use Webilia\WP\Interfaces\Initiable;
use Webilia\WP\Interfaces\PluginProfile;

interface Segment extends Initiable
{
    /**
     * Get Plugin Profile
     *
     * @return PluginProfile
     */
    public function getProfile(): PluginProfile;

    /**
     * Segment shortcode tag
     *
     * @return string
     */
    public function tag(): string;

    /**
     * Set Entity
     * @param mixed[] $args
     * @return Segment
     */
    public function entity(array $args): SegmentInterface;

    /**
     * Generate Output of Segment
     *
     * @param mixed[] $args
     * @return string
     */
    public function output(array $args = []): string;

    /**
     * @param int $id
     * @return PostInterface|null
     */
    public function getEntityById(int $id): ?PostInterface;
}
