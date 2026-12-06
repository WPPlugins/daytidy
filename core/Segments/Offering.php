<?php
namespace DayTidy\Segments;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Entities\Offering as OfferingEntity;
use Webilia\WP\Interfaces\Entity\Post as PostInterface;
use DayTidy\Segment;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Widgets\Registry;
use DayTidy\Widgets\RenderContext;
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

    public function withOffering(OfferingEntity $offering): void
    {
        $this->entity = $offering;
        self::$offering[$offering->id()] = $offering;
    }

    /** @param array<string, mixed> $args */
    public function outputWithContext(array $args, RenderContext $context): string
    {
        return $this->output($args);
    }

    /** @param array<string, mixed> $args */
    public function widgetOutput(array $args): string
    {
        if (!$this->hasOffering()) return '';
        $widget = Registry::forSegment(static::class);
        if (!$widget) return $this->output($args);

        $offering = $this->offering();
        if (!RenderContext::publicPost($offering->id()))
        {
            $post = get_post($offering->id());
            if (!is_singular(OfferingPost::PT) || (int) get_queried_object_id() !== $offering->id()
                || !$post || post_password_required($post)
                || ($post->post_status !== 'publish' && !current_user_can('read_post', $offering->id()))) return '';
        }

        return $widget->render(new RenderContext($offering, RenderContext::isPreview()), $args, $this);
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
