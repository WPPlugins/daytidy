<?php

namespace DayTidy\Booking;

use DayTidy\AgentAccess\GuestPayments;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Data\PaymentStatus;
use DayTidy\Data\Gateways;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Interfaces\PaymentGateway\Online as OnlineGateway;
use DayTidy\Render\Price;
use Throwable;

class Refund
{
    private const LOCK_TTL = 600;
    private const STRIPE_REFUND_RETRY_WINDOW = 18000;

    /**
     * @return string[]
     */
    public static function chargeGateways(): array
    {
        return [
            Gateways::STRIPE,
            Gateways::PAYPAL_STANDARD,
        ];
    }

    public static function supportsGateway(Gateway $gateway): bool
    {
        return in_array($gateway->key(), self::chargeGateways(), true);
    }

    public static function defaultAmount(BookingEntity $booking): float
    {
        try
        {
            $transaction = $booking->getTransaction();
            $amount = $transaction->getPayable();
            if ($amount <= 0) $amount = $transaction->getTotal();
        }
        catch (Throwable $e)
        {
            $amount = (float) $booking->meta_get('daytidy_total', 0);
        }

        return Price::normalize((float) $amount);
    }

    public static function currency(BookingEntity $booking): string
    {
        try
        {
            $currency = $booking->getTransaction()->getCurrency();
            if ($currency) return $currency;
        }
        catch (Throwable $e)
        {
        }

        $offering = $booking->offering();
        if ($offering) return $offering->getCurrency();

        return Config::general()->currency();
    }

    /**
     * @param mixed[] $args
     * @return mixed[]
     */
    public function perform(int $booking_id, array $args = []): array
    {
        if (DepositPayments::terms($booking_id))
            return ['success' => false, 'message' => __('Select the original payment in the booking payment history to refund it.', 'daytidy')];

        $handled = apply_filters('DayTidy/F__DayTidy/Booking/Refund__perform/result', null, $booking_id, $args);
        if (is_array($handled)) return $handled;

        if (empty($args['charge']) || !isset(CheckoutReservation::agent($booking_id)['delegated']))
            return $this->performRefund($booking_id, $args, false);

        // A Stripe event can arrive before the admin refund response is processed.
        try
        {
            return (new CheckoutReservation())->serializeAgent($booking_id, function () use ($booking_id, $args): array
            {
                return $this->performRefund($booking_id, $args, true);
            });
        }
        catch (ServiceError $error)
        {
            return ['success' => false, 'message' => esc_html__('The payment is being reconciled. Please try again.', 'daytidy')];
        }
    }

    /**
     * @param mixed[] $args
     * @return mixed[]
     */
    private function performRefund(int $booking_id, array $args, bool $delegated): array
    {
        $booking = new BookingEntity($booking_id);
        $transaction = $this->transaction($booking);
        $gateway = $this->gateway($transaction);
        $amount = $this->amount($booking, $args);
        $currency = self::currency($booking);
        $charge = !empty($args['charge']);

        $context = [
            'source' => isset($args['source']) ? sanitize_key((string) $args['source']) : 'manual',
            'charge' => $charge,
            'charged' => false,
            'noop' => false,
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $gateway ? $gateway->key() : '',
            'gateway_ref_id' => $transaction ? $transaction->getGatewayRefId() : '',
            'response' => [],
        ];
        $context = $this->limitAmountToRemaining($booking_id, $context);

        if ($charge)
        {
            $charge_enabled = (bool) apply_filters(
                'DayTidy/F__DayTidy/Booking/Refund__charge/enabled',
                false,
                $booking_id,
                $context
            );

            if (!$charge_enabled)
            {
                return [
                    'success' => false,
                    'message' => esc_html__('Online gateway refunds require DayTidy Pro.', 'daytidy'),
                    'data' => $context,
                ];
            }

            if (!$this->lock($booking_id, $context))
            {
                $context['noop'] = true;

                return [
                    'success' => true,
                    'message' => esc_html__('Gateway refund is already being processed.', 'daytidy'),
                    'data' => $context,
                ];
            }

            try
            {
                $reconcile = null;
                $refund_attempt = [];
                if ($delegated)
                {
                    $reconcile = [GuestPayments::adapter(), 'reconcileAdminRefund'];
                    if (!is_callable($reconcile)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

                    $refund_attempt = CheckoutReservation::agent($booking_id)['delegated']['refund_attempt'] ?? [];
                    if ($refund_attempt)
                    {
                        $previous = $this->reconcileStripeRefund($booking_id, $context, $reconcile, true);
                        $refund_attempt = CheckoutReservation::agent($booking_id)['delegated']['refund_attempt'] ?? [];
                        if (!$this->canReplayStripeRefund($refund_attempt)) return $previous;
                        $context['amount'] = $refund_attempt['amount'];
                        $context['currency'] = $refund_attempt['currency'];
                    }

                    if ((float) $context['amount'] <= 0)
                        return $this->reconcileStripeRefund($booking_id, $context, $reconcile, false);
                }

                if ((float) $context['amount'] <= 0)
                {
                    $context['noop'] = true;
                }
                else
                {
                    if (!$refund_attempt)
                    {
                        $preflight = $this->preflight($booking_id, $context);
                        if (empty($preflight['success'])) return $preflight;
                    }

                    $result = $this->refundCharge($booking, $transaction, $gateway, $context, $delegated, $refund_attempt);
                    if (empty($result['success'])) return $result;

                    $context['noop'] = !empty($result['data']['noop']);
                    $context['charged'] = !$context['noop'];
                    $context['response'] = $result['data']['response'] ?? [];
                    if ($reconcile !== null)
                    {
                        if ($context['noop'])
                            return $this->reconcileStripeRefund($booking_id, $context, $reconcile, false);

                        $status = $context['response']['data']['status'] ?? '';
                        if ($status !== 'succeeded')
                        {
                            $context['pending'] = in_array($status, ['pending', 'requires_action'], true);
                            return [
                                'success' => $context['pending'],
                                'message' => esc_html__('Stripe has not confirmed the refund. Check its status before retrying.', 'daytidy'),
                                'data' => $context,
                            ];
                        }
                    }

                    if (!empty($result['data']['currency'])) $context['currency'] = $result['data']['currency'];
                    if (!$context['noop'] && !empty($result['data']['amount'])) $context['amount'] = (float) $result['data']['amount'];
                }

                $marked = $this->mark($booking_id, $context);
                if (empty($marked['success'])) return $marked;
                if ($delegated) (new CheckoutReservation())->updateDelegated($booking_id, ['refund_attempt' => []]);
            }
            finally
            {
                $this->unlock($booking_id);
            }
        }
        else
        {
            $marked = $this->mark($booking_id, $context);
            if (empty($marked['success'])) return $marked;
        }

        return [
            'success' => true,
            'message' => esc_html__('Booking marked as refunded.', 'daytidy'),
            'data' => $context,
        ];
    }

    /** @param array<string, mixed> $attempt */
    private function canReplayStripeRefund(array $attempt): bool
    {
        if (empty($attempt['started_at']) || !empty($attempt['id'])) return false;
        $submitted = $attempt['submitted_at'] ?? null;
        return $submitted === null || ($submitted <= time() && $submitted > time() - self::STRIPE_REFUND_RETRY_WINDOW);
    }

    /**
     * @param mixed[] $context
     * @param callable(int): void $reconcile
     * @return mixed[]
     */
    private function reconcileStripeRefund(int $booking_id, array $context, callable $reconcile, bool $previous): array
    {
        $reconcile($booking_id);
        $attempt = CheckoutReservation::agent($booking_id)['delegated'];
        $context['noop'] = true;
        $context['response'] = [];

        if ($previous)
        {
            return [
                'success' => empty($attempt['refund_attempt']),
                'message' => empty($attempt['refund_attempt'])
                    ? esc_html__('The previous Stripe refund is resolved. Check the payment history before requesting another refund.', 'daytidy')
                    : esc_html__('The previous Stripe refund is unresolved. Check its status in Stripe.', 'daytidy'),
                'data' => $context,
            ];
        }

        $refunded = ($attempt['amount_minor'] ?? 0) > 0 && ($attempt['refunded_minor'] ?? 0) >= $attempt['amount_minor'];
        return [
            'success' => $refunded,
            'message' => $refunded
                ? esc_html__('The full Stripe refund has been reconciled.', 'daytidy')
                : esc_html__('Stripe has not confirmed a full refund. Check the payment history in Stripe.', 'daytidy'),
            'data' => $context,
        ];
    }

    /**
     * @param mixed[] $context
     * @return mixed[]
     */
    private function preflight(int $booking_id, array $context): array
    {
        $payment_status = $this->refundStatus($booking_id, $context);
        $dry_run_context = array_merge($context, ['dry_run' => true]);
        $states = new StateService();
        $transitioned = $payment_status === PaymentStatus::PARTIALLY_REFUNDED
            ? $states->markPartiallyRefunded($booking_id, $dry_run_context)
            : $states->markRefunded($booking_id, $dry_run_context);

        if (!$transitioned)
        {
            return [
                'success' => false,
                'message' => $states->lastError(),
                'data' => array_merge($context, ['payment_status' => $payment_status]),
            ];
        }

        return [
            'success' => true,
            'message' => '',
            'data' => array_merge($context, ['payment_status' => $payment_status]),
        ];
    }

    /**
     * @param mixed[] $context
     * @param array<string, mixed> $attempt
     * @return mixed[]
     */
    private function refundCharge(
        BookingEntity $booking,
        ?Transaction $transaction,
        ?Gateway $gateway,
        array $context,
        bool $delegated,
        array $attempt
    ): array
    {
        if (!$transaction || !$gateway || !$gateway instanceof OnlineGateway || !self::supportsGateway($gateway))
        {
            return [
                'success' => false,
                'message' => esc_html__('This payment gateway does not support charge refunds.', 'daytidy'),
            ];
        }

        if ($delegated && $gateway->key() !== Gateways::STRIPE)
            throw new ServiceError(ServiceError::INVALID_STATE);

        if (!$transaction->getGatewayRefId())
        {
            return [
                'success' => false,
                'message' => esc_html__('The gateway reference ID is missing for this booking.', 'daytidy'),
            ];
        }

        $amount = (float) $context['amount'];
        $maximum = self::defaultAmount($booking);
        if ($amount <= 0 || (!$attempt && $amount > $maximum))
        {
            return [
                'success' => false,
                'message' => esc_html__('Refund amount is not valid.', 'daytidy'),
            ];
        }

        $params = [
            'booking' => $booking,
            'transaction' => $transaction,
            'amount' => $amount,
            'currency' => $context['currency'],
        ];
        if ($delegated)
        {
            $reservation = new CheckoutReservation();
            $id = $booking->id();
            if (!$attempt)
            {
                $attempt = ['key' => 'daytidy-refund-' . wp_generate_uuid4(), 'amount' => $amount,
                    'currency' => $context['currency'], 'started_at' => time()];
                $reservation->updateDelegated($id, ['refund_attempt' => $attempt]);
            }

            if (!empty($attempt['request']) && $attempt['request']['payment_intent'] !== $transaction->getGatewayRefId())
                throw new ServiceError(ServiceError::INVALID_STATE);

            $params['refund_attempt'] = $attempt['key'];
            $params['refund_request'] = $attempt['request'] ?? [];
            // Save the actual Stripe parameters, including any limit imposed by the remaining charge balance.
            $params['prepare_refund'] = static function (array $request) use ($reservation, $id, &$attempt): void
            {
                $attempt['request'] = $request;
                $attempt['submitted_at'] = time();
                $reservation->updateDelegated($id, ['refund_attempt' => $attempt]);
            };
        }

        $result = $gateway->refund($params);
        $data = $result->data();
        if ($delegated)
        {
            if (!empty($data['refund_not_submitted']) || !empty($data['noop'])) $attempt = [];
            else if (preg_match('/^re_[a-zA-Z0-9]+$/D', (string) ($data['id'] ?? '')))
                $attempt = ['id' => $data['id'], 'amount' => (float) $data['amount'], 'currency' => $data['currency']] + $attempt;
            (new CheckoutReservation())->updateDelegated($booking->id(), ['refund_attempt' => $attempt]);
        }

        if (!$result->successful())
        {
            return [
                'success' => false,
                'message' => $result->message() ?: esc_html__('Gateway refund failed.', 'daytidy'),
                'data' => $result->response(),
            ];
        }

        return [
            'success' => true,
            'message' => esc_html__('Gateway charge refunded.', 'daytidy'),
            'data' => [
                'amount' => $data['amount'] ?? $context['amount'],
                'currency' => $data['currency'] ?? $context['currency'],
                'noop' => !empty($data['noop']),
                'response' => $result->response(),
            ],
        ];
    }

    /**
     * @param mixed[] $context
     * @return mixed[]
     */
    private function mark(int $booking_id, array $context): array
    {
        do_action('DayTidy/A__DayTidy/Booking/Booking__refund/before', $booking_id, $context);

        $context['payment_status'] = $this->refundStatus($booking_id, $context);
        $states = new StateService();
        $transitioned = $context['payment_status'] === PaymentStatus::PARTIALLY_REFUNDED
            ? $states->markPartiallyRefunded($booking_id, $context)
            : $states->markRefunded($booking_id, $context);

        if (!$transitioned)
        {
            return [
                'success' => false,
                'message' => $states->lastError(),
                'data' => $context,
            ];
        }

        update_post_meta($booking_id, 'daytidy_refunded_at', current_time('Y-m-d H:i:s', true));
        update_post_meta($booking_id, 'daytidy_refund_amount', $context['amount']);
        update_post_meta($booking_id, 'daytidy_refund_currency', $context['currency']);
        update_post_meta($booking_id, 'daytidy_refund_charge', $context['charge'] ? 1 : 0);
        update_post_meta($booking_id, 'daytidy_refund_gateway', $context['gateway']);
        update_post_meta($booking_id, 'daytidy_refund_gateway_ref_id', $context['gateway_ref_id']);

        $this->history($booking_id, $context);

        do_action('DayTidy/A__DayTidy/Booking/Booking__refund/after', $booking_id, $context);
        do_action('DayTidy/A__DayTidy/Booking/Refund__processed/after', $booking_id, $context);

        return [
            'success' => true,
            'message' => esc_html__('Booking marked as refunded.', 'daytidy'),
            'data' => $context,
        ];
    }

    /**
     * @param mixed[] $context
     * @return void
     */
    private function history(int $booking_id, array $context): void
    {
        $history = get_post_meta($booking_id, 'daytidy_refunds', true);
        if (!is_array($history)) $history = [];

        $history[] = [
            'created_at' => current_time('Y-m-d H:i:s', true),
            'source' => $context['source'],
            'amount' => $context['amount'],
            'currency' => $context['currency'],
            'charge' => $context['charge'] ? 1 : 0,
            'charged' => $context['charged'] ? 1 : 0,
            'noop' => $context['noop'] ? 1 : 0,
            'gateway' => $context['gateway'],
            'gateway_ref_id' => $context['gateway_ref_id'],
            'response' => $context['response'],
        ];

        update_post_meta($booking_id, 'daytidy_refunds', $history);
        $ledger = new PaymentTransactionLedger();
        if ($context['charge'] && $context['gateway'] === Gateways::STRIPE
            && isset(CheckoutReservation::agent($booking_id)['delegated']))
        {
            if ($context['charged'] && !$ledger->recordStripeRefund($booking_id, $context['gateway_ref_id'],
                (string) ($context['response']['data']['id'] ?? ''), $context))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            return;
        }

        $ledger->recordRefund($booking_id, $context);
    }

    /**
     * @param mixed[] $context
     */
    private function lock(int $booking_id, array $context): bool
    {
        $key = $this->lockKey($booking_id);
        $lock = get_option($key, []);
        if (is_array($lock) && time() - (int) ($lock['created_at'] ?? 0) > self::LOCK_TTL)
        {
            delete_option($key);
        }

        return add_option($key, [
            'created_at' => time(),
            'source' => $context['source'],
            'amount' => $context['amount'],
            'currency' => $context['currency'],
            'gateway' => $context['gateway'],
            'gateway_ref_id' => $context['gateway_ref_id'],
        ], '', false);
    }

    private function unlock(int $booking_id): void
    {
        delete_option($this->lockKey($booking_id));
    }

    private function lockKey(int $booking_id): string
    {
        return 'daytidy_refund_lock_' . $booking_id;
    }

    /**
     * @param mixed[] $args
     */
    private function amount(BookingEntity $booking, array $args): float
    {
        $amount = $args['amount'] ?? null;
        if (is_numeric($amount) && (float) $amount > 0) return Price::normalize((float) $amount);

        return self::defaultAmount($booking);
    }

    /**
     * @param mixed[] $context
     * @return mixed[]
     */
    private function limitAmountToRemaining(int $booking_id, array $context): array
    {
        if (!empty($context['noop'])) return $context;

        $booking = new BookingEntity($booking_id);
        $maximum = self::defaultAmount($booking);
        $amount = Price::normalize((float) ($context['amount'] ?? 0));
        if ($maximum <= 0 || $amount <= 0) return $context;

        $currency = (string) ($context['currency'] ?? '');
        $remaining = Price::normalize(max(0, $maximum - $this->refundedAmount($booking_id, $currency)));

        if ($remaining <= 0) $context['amount'] = 0.0;
        else if ($amount > $remaining) $context['amount'] = $remaining;

        return $context;
    }

    /**
     * @param mixed[] $context
     */
    private function refundStatus(int $booking_id, array $context): string
    {
        if (!empty($context['noop'])) return PaymentStatus::REFUNDED;

        $booking = new BookingEntity($booking_id);
        $maximum = self::defaultAmount($booking);
        $amount = Price::normalize((float) ($context['amount'] ?? 0));
        $currency = (string) ($context['currency'] ?? '');
        $refunded = Price::normalize($this->refundedAmount($booking_id, $currency) + $amount);

        if ($maximum > 0 && $refunded > 0 && $refunded < $maximum) return PaymentStatus::PARTIALLY_REFUNDED;

        return PaymentStatus::REFUNDED;
    }

    private function refundedAmount(int $booking_id, string $currency): float
    {
        $history = get_post_meta($booking_id, 'daytidy_refunds', true);
        if (!is_array($history)) $history = [];

        $currency = strtoupper($currency);
        $total = 0.0;
        foreach ($history as $refund)
        {
            if (!is_array($refund) || !empty($refund['noop'])) continue;
            if ($currency && strtoupper((string) ($refund['currency'] ?? '')) !== $currency) continue;

            $total = Price::normalize($total + (float) ($refund['amount'] ?? 0));
        }

        $delegated = CheckoutReservation::agent($booking_id)['delegated'] ?? [];
        if ($currency === strtoupper($delegated['currency'] ?? '') && !empty($delegated))
        {
            $recorded = 0.0;
            foreach ((new PaymentTransactionLedger())->history($booking_id) as $entry)
            {
                if ($entry['event_type'] === 'refund' && $entry['currency'] === $currency)
                    $recorded += (float) $entry['amount'];
            }

            $total = Price::normalize(max($total, ($delegated['refunded_minor'] ?? 0) / 100, $recorded));
        }

        return $total;
    }

    private function transaction(BookingEntity $booking): ?Transaction
    {
        try
        {
            return $booking->getTransaction();
        }
        catch (Throwable $e)
        {
            return null;
        }
    }

    private function gateway(?Transaction $transaction): ?Gateway
    {
        if (!$transaction) return null;

        try
        {
            return $transaction->getGateway();
        }
        catch (Throwable $e)
        {
            return null;
        }
    }
}
