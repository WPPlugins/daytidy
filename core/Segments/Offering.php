<?php
namespace DayTidy\Segments;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Entities\Offering as OfferingEntity;
use Webilia\WP\Interfaces\Entity\Post as PostInterface;
use DayTidy\Segment;
use RuntimeException;

abstract class Offering extends Segment implements SegmentInterface
{
    /**
     * @var OfferingEntity[]
     */
    private static array $offering;


    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        self::$offering = [];
    }

    public function getEntityById(int $id): ?PostInterface
    {
        return $id ? new OfferingEntity($id, $this->settings) : null;
    }

    protected function hasOffering(): bool
    {
        return $this->entity instanceof OfferingEntity && $this->entity->id() > 0;
    }

    public function offering(): OfferingEntity
    {
        if (!$this->hasOffering())
        {
            throw new RuntimeException('Offering segment requires a valid offering context.');
        }

        // Offering ID
        $id = $this->entity->id();

        // Set Offering to Static
        if (!isset(self::$offering[$id])) self::$offering[$id] = new OfferingEntity($id, $this->settings);

        // Return Offering
        return self::$offering[$id];
    }
}
