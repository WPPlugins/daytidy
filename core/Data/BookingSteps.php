<?php
namespace DayTidy\Data;

use DayTidy\Entities\Offering;

class BookingSteps
{
    /**
     * @param string $step
     * @param Offering|null $offering
     * @return string
     */
    public static function label(string $step, ?Offering $offering = null): string
    {
        // Steps
        if ($step === 'session')
        {
            if ($offering && in_array($offering->getType(), [OfferingTypes::APPOINTMENT, OfferingTypes::SERVICE], true))
            {
                return esc_html__('Date & time', 'daytidy');
            }

            return $offering ? $offering->getTypeLabel('time') : esc_html__('Session', 'daytidy');
        }

        if ($step === 'date') return esc_html__('Date', 'daytidy');
        if ($step === 'time') return esc_html__('Time', 'daytidy');
        if ($step === 'option') return $offering ? $offering->getTypeLabel('option') : esc_html__('Option', 'daytidy');
        if ($step === 'form') return esc_html__('Information', 'daytidy');
        if ($step === 'payment') return esc_html__('Checkout', 'daytidy');

        // Thank You
        return esc_html__('Confirmation', 'daytidy');
    }
}
