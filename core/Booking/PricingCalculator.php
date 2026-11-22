<?php
namespace DayTidy\Booking;

use DayTidy\Data\Fees;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Options\BookingForm;
use DayTidy\Render\Price;
use DayTidy\OfferingOptions\OfferingOption;

class PricingCalculator
{
    private Draft $draft;

    public function __construct(Draft $draft)
    {
        $this->draft = $draft;
    }

    public function subtotal(): float
    {
        $total = 0;
        if ($this->draft->usesAppointments())
        {
            foreach ($this->draft->getAppointments() as $item)
            {
                $option = OfferingOption::getById($this->draft->getOffering(), $item['option_id']);
                if ($option) $total += $option->price();
            }

            return Price::normalize($total);
        }

        foreach ($this->draft->getOptions() as $id => $count)
        {
            if (!$count) continue;

            $option = OfferingOption::getById($this->draft->getOffering(), $id);
            if (!$option) continue;

            $total += $option->price() * $count * count($this->draft->sessionsForOption($id));
        }

        return Price::normalize($total);
    }

    /**
     * @return array<string, mixed>
     */
    public function calculate(bool $check_coupon_usage = true, bool $validate_coupon = true): array
    {
        $subtotal = $this->subtotal();
        $discount_total = Price::normalize((new CouponManager())->discount($this->draft->getCoupon(), $subtotal, $validate_coupon, $check_coupon_usage, $this->draft->usesAppointments() ? $this->draft->availabilityExcludedBookingId() : 0));
        $discounted_subtotal = Price::normalize($subtotal - $discount_total);

        $config = (new BookingForm())->get();
        $fees = $config['booking']['fees'] ?? [];
        $taxes = $config['booking']['taxes'] ?? [];

        $sessions_count = $this->draft->usesAppointments() ? count($this->draft->getAppointments()) : count($this->draft->getAllSessions());
        $options_count = $this->optionSessionQuantity();

        [$fees_total_before, $taxable_fees_before] = $this->feeTotals($fees, $subtotal, $options_count, $sessions_count);
        $tax_total_before = $this->taxTotal($taxes, $subtotal + $taxable_fees_before);
        $total_before_discount = Price::normalize($subtotal + $fees_total_before + $tax_total_before);

        $rows = [[
            'amount' => $subtotal,
            'title' => esc_html__('Subtotal', 'daytidy'),
            'type' => 'options',
        ]];

        if ($discount_total > 0)
        {
            $rows[] = [
                'amount' => $discount_total,
                'title' => esc_html__('Discount', 'daytidy'),
                'type' => 'discount',
            ];
        }

        [$fees_total, $taxable_fees, $fee_rows] = $this->feeRows($fees, $discounted_subtotal, $options_count, $sessions_count);
        $rows = array_merge($rows, $fee_rows);

        $total_before_tax = Price::normalize($discounted_subtotal + $fees_total);
        [$tax_total, $tax_rows] = $this->taxRows($taxes, $discounted_subtotal + $taxable_fees);
        $rows = array_merge($rows, $tax_rows);

        return [
            'subtotal' => $subtotal,
            'variations' => 0,
            'discount' => $discount_total,
            'fees' => $fees_total,
            'tax' => $tax_total,
            'total' => $total_before_discount,
            'payable' => Price::normalize($total_before_tax + $tax_total),
            'rows' => $rows,
        ];
    }

    /**
     * @param mixed[] $fees
     * @return array{0: float, 1: float}
     */
    private function feeTotals(array $fees, float $base, int $options_count, int $sessions_count): array
    {
        $total = 0;
        $taxable_total = 0;

        foreach ($fees as $fee)
        {
            if (!is_array($fee)) continue;

            $value = $this->feeValue($fee, $base, $options_count, $sessions_count);
            if ($value <= 0) continue;

            $total = Price::normalize($total + $value);
            if (isset($fee['taxable']) && $fee['taxable'])
            {
                $taxable_total = Price::normalize($taxable_total + $value);
            }
        }

        return [$total, $taxable_total];
    }

    /**
     * @param mixed[] $fees
     * @return array{0: float, 1: float, 2: mixed[]}
     */
    private function feeRows(array $fees, float $base, int $options_count, int $sessions_count): array
    {
        $total = 0;
        $taxable_total = 0;
        $rows = [];

        foreach ($fees as $fee)
        {
            if (!is_array($fee)) continue;

            $value = $this->feeValue($fee, $base, $options_count, $sessions_count);
            if ($value <= 0) continue;

            $total = Price::normalize($total + $value);
            if (isset($fee['taxable']) && $fee['taxable'])
            {
                $taxable_total = Price::normalize($taxable_total + $value);
            }

            $rows[] = [
                'amount' => $value,
                'title' => $fee['label'] ?? esc_html__('Fee', 'daytidy'),
                'type' => 'fee',
            ];
        }

        return [$total, $taxable_total, $rows];
    }

    /**
     * @param mixed[] $fee
     */
    private function feeValue(array $fee, float $base, int $options_count, int $sessions_count): float
    {
        $amount = isset($fee['amount']) ? (float) $fee['amount'] : 0.0;
        if ($amount <= 0) return 0;

        $type = $fee['type'] ?? Fees::PERCENTAGE;

        switch ($type)
        {
            case Fees::PER_OPTION:
                $value = $amount * $options_count;
                break;
            case Fees::PER_BOOKING:
                $value = $amount;
                break;
            case Fees::PER_SESSION:
                $value = $amount * $sessions_count;
                break;
            case Fees::PERCENTAGE:
            default:
                $value = ($base * $amount) / 100;
        }

        return Price::normalize($value);
    }

    private function optionSessionQuantity(): int
    {
        if ($this->draft->usesAppointments()) return count($this->draft->getAppointments());
        $total = 0;
        foreach ($this->draft->getOptions() as $option_id => $quantity)
        {
            $total += absint($quantity) * count($this->draft->sessionsForOption((int) $option_id));
        }

        return $total;
    }

    /**
     * @param mixed[] $taxes
     */
    private function taxTotal(array $taxes, float $base): float
    {
        $total = 0;

        foreach ($taxes as $tax)
        {
            if (!is_array($tax)) continue;

            $value = $this->taxValue($tax, $base);
            if ($value <= 0) continue;

            $total = Price::normalize($total + $value);
        }

        return $total;
    }

    /**
     * @param mixed[] $taxes
     * @return array{0: float, 1: mixed[]}
     */
    private function taxRows(array $taxes, float $base): array
    {
        $total = 0;
        $rows = [];

        foreach ($taxes as $tax)
        {
            if (!is_array($tax)) continue;

            $value = $this->taxValue($tax, $base);
            if ($value <= 0) continue;

            $total = Price::normalize($total + $value);
            $rows[] = [
                'amount' => $value,
                'title' => $tax['label'] ?? esc_html__('Tax', 'daytidy'),
                'type' => 'tax',
            ];
        }

        return [$total, $rows];
    }

    /**
     * @param mixed[] $tax
     */
    private function taxValue(array $tax, float $base): float
    {
        $rate = isset($tax['rate']) ? (float) $tax['rate'] : 0.0;
        if ($rate <= 0) return 0;

        return Price::normalize(($base * $rate) / 100);
    }
}
