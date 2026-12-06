<?php
namespace DayTidy\Modules\Booking\Core\Metaboxes;

use Webilia\UI\Notice;
use DayTidy\Booking\PaymentTransactionLedger;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Posts\Booking;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;

class Data extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_booking_data',
            'PT' => Booking::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Data', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Booking Entity
        $booking = new BookingEntity($post_id);

        // Draft Booking
        $data = $booking->getData();

        // Transaction
        $transaction = $booking->getTransaction();
        if (!$transaction->hasGateway())
        {
            return '<div class="wui daytidy-ui">' . Notice::render(['tone' => 'warning', 'message' => __('Booking transaction data is not available yet.', 'daytidy')]) . '</div>';
        }

        // Gateway
        $gateway = $transaction->getGateway();

        // Pricing
        $pricing = $transaction->getPricing();
        $ledger = new PaymentTransactionLedger();

        return self::render('metaboxes.booking.data', [
            'post_id' => $post_id,
            'metabox' => $this,
            'booking' => $booking,
            'offering' => $booking->offering(),
            'data' => $data,
            'form' => $data->getMappedForm(true),
            'sessions' => $data->getAllSessions(),
            'capacity_units' => $data->getTotalSeats(),
            'total_participants' => $data->getTotalParticipants(),
            'ref_id' => $data->getId(),
            'transaction' => $transaction,
            'gateway' => $gateway,
            'pricing' => $pricing,
            'coupon' => $transaction->getCouponCodes(),
            'gateway_ref_id' => $transaction->getGatewayRefId(),
            'payment_history' => $ledger->history($post_id),
            'derived_payment_status' => $ledger->derivedPaymentStatus($post_id),
        ]);
    }
}
