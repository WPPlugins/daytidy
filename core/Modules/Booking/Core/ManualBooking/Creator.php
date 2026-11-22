<?php
namespace DayTidy\Modules\Booking\Core\ManualBooking;

use DayTidy\Application\DurableWrite;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\Booking;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Transaction;
use DayTidy\Config;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\Gateways;
use DayTidy\Data\PaymentStatus;
use DayTidy\Modules\Notifications\Dispatcher as NotificationsDispatcher;
use DayTidy\Payment\Gateway as PaymentGateway;
use DayTidy\Payment\Gateways\Free;
use DayTidy\Payment\Gateways\OnSite;
use DayTidy\Payment\Gateways\WireTransfer;
use Exception;

class Creator
{
    /**
     * @param mixed[] $data
     * @return array{success: bool, message: string, id: int, redirect: string}
     */
    public function create(array $data): array
    {
        $builder = new DraftBuilder();
        $draft = $builder->build($data);
        $validation = (new Validator())->validate($draft, $data);

        if (!$draft || count($validation['errors']))
        {
            return $this->failure(implode(' ', $validation['errors']));
        }

        $allow_conflicts = !empty($data['allow_conflicts']);
        if (count($validation['warnings']) && !$allow_conflicts)
        {
            return $this->failure(esc_html__('Please review the booking conflicts before creating this booking.', 'daytidy'));
        }

        $context = [
            'source' => 'admin',
            'send_notifications' => !empty($data['send_notifications']),
            'allow_conflicts' => $allow_conflicts,
            'override_reason' => sanitize_textarea_field((string) ($data['override_reason'] ?? '')),
            'warnings' => $validation['warnings'],
            'preserve_resource_assignments' => $this->hasExplicitResources($data),
            'suppress_auto_statuses' => true,
        ];

        $gateway_key = sanitize_key((string) ($data['gateway'] ?? Gateways::FREE));
        $contact = $builder->contact($data);
        $order_id = 0;

        try
        {
            if ($gateway_key === Gateways::WOO_CART)
            {
                $order_id = (int) apply_filters(
                    'DayTidy/F__DayTidy/Modules/Booking/Core/ManualBooking/Creator__wooOrderId/id',
                    0,
                    $draft,
                    $contact
                );

                if ($order_id <= 0)
                {
                    throw new Exception(esc_html__('Payment gateway is not available.', 'daytidy'));
                }
            }

            $transaction = $this->transaction($draft, $gateway_key, $order_id);
            $booking = new Booking(Config::general());
            $booking_id = $booking->add($draft, $transaction, $this->addContext($context));
        }
        catch (Exception $e)
        {
            $this->deleteWooOrder($order_id);
            return $this->failure($e->getMessage());
        }

        if (!$booking_id)
        {
            $this->deleteWooOrder($order_id);
            return $this->failure($booking->lastError() ?: esc_html__('Booking could not be created.', 'daytidy'));
        }

        if ($order_id)
        {
            update_post_meta($order_id, 'daytidy_booking_ids', [$booking_id]);
            update_post_meta($booking_id, 'daytidy_woo_order_id', $order_id);
        }

        $data['payment_status'] = $this->paymentStatus($draft, $data);
        $this->sendCreatedNotifications($booking_id, $context);
        $this->applyStatuses($booking, $booking_id, $data, $context);
        $this->syncWooOrderStatus($order_id, (string) $data['payment_status']);

        return [
            'success' => true,
            'message' => esc_html__('Booking created successfully.', 'daytidy'),
            'id' => $booking_id,
            'redirect' => get_edit_post_link($booking_id, 'raw') ?: '',
        ];
    }

    /**
     * The owner adapter supplies typed data and an already claimed durable operation.
     * Rebuild, reprice and validate under the booking writer's capacity locks.
     * @param array<mixed> $data
     * @param callable(Draft, Transaction):void $revalidate
     */
    public function createClaimed(array $data, DurableWrite $operation, callable $revalidate): int
    {
        unset($data['allow_conflicts'], $data['override_reason'], $data['payment_status'], $data['booking_status']);
        $draft = (new DraftBuilder())->build($data);
        if (!$draft) throw new ServiceError('missing_fields');
        return (new Booking(Config::general()))->addAdministrativeClaimed($draft,
            function () use ($draft, $data, $operation, $revalidate): Transaction
            {
                $operation->assertActive();
                wp_cache_delete((int) $data['offering'], 'post_meta');
                $draft->setOffering(new \DayTidy\Entities\Offering((int) $data['offering'], Config::general()));
                $validation = (new Validator())->validate($draft, $data);
                if ($validation['errors']) throw new ServiceError('missing_fields');
                if ($validation['warnings']) throw new ServiceError('slot_unavailable');
                $gateway = (string) ($data['gateway'] ?? '');
                if (!in_array($gateway, [Gateways::FREE, Gateways::ONSITE, Gateways::WIRE_TRANSFER], true))
                    throw new ServiceError('payment_method_unsupported');
                $transaction = $this->transaction($draft, $gateway);
                if ($gateway === Gateways::FREE && $transaction->getPayable() > 0)
                    throw new ServiceError('payment_method_unsupported');
                $revalidate($draft, $transaction);
                return $transaction;
            }, $operation);
    }

    /**
     * @param mixed[] $context
     * @return mixed[]
     */
    private function addContext(array $context): array
    {
        $context['schedule_reminders'] = !empty($context['send_notifications']);
        $context['send_notifications'] = false;

        return $context;
    }

    /**
     * @param mixed[] $data
     */
    private function hasExplicitResources(array $data): bool
    {
        $resources = isset($data['resources']) && is_array($data['resources']) ? $data['resources'] : [];

        foreach ($resources as $resource_id)
        {
            if (absint($resource_id) > 0) return true;
        }

        return false;
    }

    public function transaction(Draft $draft, string $gateway_key, int $order_id = 0): Transaction
    {
        $pricing = $draft->getPricing(false, false);
        $gateway = PaymentGateway::get($gateway_key);

        if (!$gateway)
        {
            if ($gateway_key === Gateways::FREE) $gateway = new Free();
            else if ($gateway_key === Gateways::ONSITE) $gateway = new OnSite();
            else if ($gateway_key === Gateways::WIRE_TRANSFER) $gateway = new WireTransfer();
        }

        if (!$gateway)
        {
            throw new Exception(esc_html__('Payment gateway is not available.', 'daytidy'));
        }

        return (new Transaction())
            ->setGateway($gateway)
            ->setRefId($order_id ? (string) $order_id : $draft->getId())
            ->setGatewayRefId($order_id ? (string) $order_id : '')
            ->setTotal((float) ($pricing['total'] ?? 0))
            ->setPayable((float) ($pricing['payable'] ?? 0))
            ->setCurrency($draft->getOffering()->getCurrency())
            ->setPricing($pricing)
            ->setCoupon([
                'codes' => $draft->getCoupon() ? [$draft->getCoupon()] : [],
            ]);
    }

    /**
     * @param mixed[] $data
     */
    private function paymentStatus(Draft $draft, array $data): string
    {
        $pricing = $draft->getPricing(false, false);
        if (empty($pricing) || (float) ($pricing['payable'] ?? 0) <= 0) return PaymentStatus::PAID;

        return isset($data['payment_status'])
            ? PaymentStatus::normalize((string) $data['payment_status'])
            : PaymentStatus::UNPAID;
    }

    private function deleteWooOrder(int $order_id): void
    {
        if (!$order_id) return;

        $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        if ($order)
        {
            $order->delete(true);
            return;
        }

        wp_delete_post($order_id, true);
    }

    /**
     * @param mixed[] $data
     * @param mixed[] $context
     */
    private function applyStatuses(Booking $booking, int $booking_id, array $data, array $context): void
    {
        $booking_status = isset($data['booking_status'])
            ? sanitize_key((string) $data['booking_status'])
            : BookingStatus::CONFIRMED;
        $payment = isset($data['payment_status'])
            ? PaymentStatus::normalize((string) $data['payment_status'])
            : PaymentStatus::UNPAID;

        if ($booking_status === BookingStatus::COMPLETED && PaymentStatus::canCompleteBooking($payment))
        {
            $booking->confirm($booking_id, 'manual', $context);
        }

        if ($payment === PaymentStatus::PAID) $booking->paid($booking_id, $context);
        else if ($payment === PaymentStatus::PENDING) $booking->paymentPending($booking_id, $context);
        else if ($payment === PaymentStatus::FAILED) $booking->paymentFailed($booking_id, $context);
        else if ($payment === PaymentStatus::NOT_REQUIRED) $booking->paymentNotRequired($booking_id, $context);
        else $booking->unpaid($booking_id, $context);

        if ($booking_status === BookingStatus::CONFIRMED) $booking->confirm($booking_id, 'manual', $context);
        else if ($booking_status === BookingStatus::DECLINED) $booking->decline($booking_id, $context);
        else if ($booking_status === BookingStatus::CANCELLED) $booking->cancel($booking_id, $context);
        else if ($booking_status === BookingStatus::COMPLETED) $booking->complete($booking_id, $context);
        else if ($booking_status === BookingStatus::FAILED) $booking->fail($booking_id, $context);
        else if ($booking_status === BookingStatus::EXPIRED) $booking->expire($booking_id, $context);
        else $booking->pending($booking_id, $context);
    }

    private function syncWooOrderStatus(int $order_id, string $payment): void
    {
        if (!$order_id || !function_exists('wc_get_order')) return;

        $order = wc_get_order($order_id);
        if (!$order) return;

        if ($payment === PaymentStatus::PAID)
        {
            $order->update_status('completed', esc_html__('Manual DayTidy booking marked paid.', 'daytidy'));
        }
        else
        {
            $order->update_status('pending', esc_html__('Manual DayTidy booking awaiting payment.', 'daytidy'));
        }
    }

    /**
     * @param mixed[] $context
     */
    private function sendCreatedNotifications(int $booking_id, array $context): void
    {
        if (empty($context['send_notifications'])) return;

        (new NotificationsDispatcher())->created($booking_id, $context);
    }

    /**
     * @return array{success: bool, message: string, id: int, redirect: string}
     */
    private function failure(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'id' => 0,
            'redirect' => '',
        ];
    }
}
