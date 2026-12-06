<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Widgets\RenderContext;
use DayTidy\Sessions\Adapters\Adapter;
use DayTidy\Widgets\Presentation;
use Exception;

class Schedule extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-schedule';

    public function init(): void
    {
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        return $this->renderSchedule(null);
    }

    /** @param array<string, mixed> $args */
    public function outputWithContext(array $args, RenderContext $context): string
    {
        return $this->renderSchedule($context);
    }

    private function renderSchedule(?RenderContext $context): string
    {
        if (!$this->hasOffering()) return '';

        $offering = $this->offering();

        try
        {
            $handler = $offering->sessions();
            if ($context && $context->preview)
            {
                $session = $handler instanceof Adapter ? ($handler->storedUpcoming(1)[0] ?? null) : null;
                if (!$session) return Presentation::placeholder(__('Schedule will appear here when dates are available.', 'daytidy'));
            }
            else if ($context && $context->native && $handler instanceof Adapter)
                $session = $context->session() ?? $handler->active(false);
            else $session = $handler->active();

            return $this->render('segments.offering.schedule', compact('session', 'offering'));
        }
        catch (Exception $e)
        {
            return '';
        }
    }
}
