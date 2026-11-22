<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Bar;
use DayTidy\Booking\Draft as DraftBooking;
use DayTidy\Booking\Form\Generator as BookingGenerator;
use DayTidy\Booking\Request;
use DayTidy\Data\BookingMethods;
use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Segments\Offering as OfferingSegment;

class Booking extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-booking';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
        $this->shortcode('daytidy-booking');
    }

    /**
     * @return mixed[]
     */
    protected function defaultShortcodeAttributes(): array
    {
        return array_merge(parent::defaultShortcodeAttributes(), [
            'layout' => 'default',
            'method' => '',
            'intro' => '1',
            'progress' => '',
        ]);
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        Bar::instance()->add($this->offering()->id());

        // A valid embed override takes precedence over offering/global settings.
        $method = $args['method'] ?? '';
        if (!in_array($method, BookingMethods::types(), true))
        {
            $method = $this->offering()->getBookingMethod();
        }

        // Booking
        $booking = (new DraftBooking())
            ->setBookingMethod($method)
            ->setOffering($this->offering())
            ->enableAppointments();
        $this->applyRequestContext($booking);

        // Enqueue Assets
        do_action('DayTidy/A__DayTidy/Segments/Offering/Booking__output/start', $booking, $args);

        // Booking Module Generator
        return (new BookingGenerator($booking, $args))
            ->display();
    }

    private function applyRequestContext(DraftBooking $booking): void
    {
        $request = Request::get();
        if (!$request || (int) ($request->offering ?? 0) !== $this->offering()->id()) return;

        if (isset($request->sessions) && is_array($request->sessions)) $booking->setSessions($request->sessions);
        if (isset($request->option_sessions) && is_array($request->option_sessions)) $booking->setOptionSessions($request->option_sessions);
        if (isset($request->date) && is_scalar($request->date)) $booking->setDate((string) $request->date);
        if (isset($request->time) && is_scalar($request->time)) $booking->setTime((string) $request->time);
    }
}
