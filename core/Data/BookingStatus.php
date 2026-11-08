<?php
namespace DayTidy\Data;

class BookingStatus
{
    const PENDING = 'pending';
    const CONFIRMED = 'confirmed';
    const DECLINED = 'declined';
    const CANCELLED = 'cancelled';
    const COMPLETED = 'completed';
    const EXPIRED = 'expired';
    const FAILED = 'failed';

    public static function label(string $status): string
    {
        if ($status === self::PENDING) return esc_html__('Pending', 'daytidy');
        if ($status === self::CONFIRMED) return esc_html__('Confirmed', 'daytidy');
        if ($status === self::DECLINED) return esc_html__('Declined', 'daytidy');
        if ($status === self::CANCELLED) return esc_html__('Cancelled', 'daytidy');
        if ($status === self::COMPLETED) return esc_html__('Completed', 'daytidy');
        if ($status === self::EXPIRED) return esc_html__('Expired', 'daytidy');
        if ($status === self::FAILED) return esc_html__('Failed', 'daytidy');

        return 'N/A';
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::PENDING => self::label(self::PENDING),
            self::CONFIRMED => self::label(self::CONFIRMED),
            self::DECLINED => self::label(self::DECLINED),
            self::CANCELLED => self::label(self::CANCELLED),
            self::COMPLETED => self::label(self::COMPLETED),
            self::EXPIRED => self::label(self::EXPIRED),
            self::FAILED => self::label(self::FAILED),
        ];
    }

    /**
     * @return string[]
     */
    public static function all(): array
    {
        return array_keys(self::options());
    }

    /**
     * @return string[]
     */
    public static function terminal(): array
    {
        return [
            self::DECLINED,
            self::CANCELLED,
            self::COMPLETED,
            self::EXPIRED,
            self::FAILED,
        ];
    }

    public static function valid(string $status): bool
    {
        return in_array($status, self::all(), true);
    }

    public static function reservesCapacity(string $status): bool
    {
        return in_array($status, [
            self::PENDING,
            self::CONFIRMED,
            self::COMPLETED,
        ], true);
    }

    /**
     * @return array<string, string>
     */
    public static function bulk(): array
    {
        return [
            'pending' => esc_html__('Pending', 'daytidy'),
            'confirm' => esc_html__('Confirm', 'daytidy'),
            'decline' => esc_html__('Decline', 'daytidy'),
            'cancel' => esc_html__('Cancel', 'daytidy'),
            'complete' => esc_html__('Complete', 'daytidy'),
            'expire' => esc_html__('Expire', 'daytidy'),
            'fail' => esc_html__('Fail', 'daytidy'),
            'paid' => esc_html__('Paid', 'daytidy'),
            'unpaid' => esc_html__('Unpaid', 'daytidy'),
            'payment_pending' => esc_html__('Payment Pending', 'daytidy'),
            'payment_failed' => esc_html__('Payment Failed', 'daytidy'),
            'payment_not_required' => esc_html__('Payment Not Required', 'daytidy'),
            'refund' => esc_html__('Refund', 'daytidy'),
        ];
    }
}
