<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Segments\Offering as OfferingSegment;
use DayTidy\Sessions\Adapters\Adapter;
use DayTidy\Widgets\Presentation;
use DayTidy\Widgets\RenderContext;
use DateTimeZone;
use Exception;
use DayTidy\Interfaces\Segment as SegmentInterface;

class Sessions extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-sessions';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        return $this->renderSessions(null);
    }

    /** @param array<string, mixed> $args */
    public function outputWithContext(array $args, RenderContext $context): string
    {
        return $this->renderSessions($context);
    }

    private function renderSessions(?RenderContext $context): string
    {
        if (!$this->hasOffering()) return '';

        $offering = $this->offering();
        $handler = $offering->sessions();
        $preview = $context && $context->preview;
        if ($preview) $sessions = $handler instanceof Adapter ? $handler->storedUpcoming(5) : [];
        else if ($context && $context->native && $handler instanceof Adapter)
        {
            try
            {
                $selected = $context->session() ?? $handler->active(false);
                $start = $selected->getStart();
                $sessions = $handler->upcoming((clone $start)->setTimezone(new DateTimeZone('UTC')));
            }
            catch (Exception $error) { $sessions = []; }
        }
        else $sessions = $offering->getUpcomingSessions();

        if (!$sessions)
            return $preview ? Presentation::placeholder(__('Upcoming sessions will appear here when dates are available.', 'daytidy')) : '';

        return $this->render('segments.offering.sessions', compact('sessions', 'offering', 'preview'));
    }
}
