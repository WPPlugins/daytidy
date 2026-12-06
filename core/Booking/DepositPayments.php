<?php
namespace DayTidy\Booking;

use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\PaymentStatus;
use DayTidy\Db;
use DayTidy\Interfaces\PaymentGateway\Installments;
use DayTidy\Payment\Gateway;
use Throwable;
use mysqli;

final class DepositPayments
{
    const RECONCILE = 'daytidy-reconcile-installment';
    private const TERMS = 'daytidy_deposit_terms';
    private const ATTEMPT = 'daytidy_installment_attempt';
    private const ATTEMPT_REVIEW = 'daytidy_installment_attempt_review';
    private const REFUND = 'daytidy_installment_refund';
    private const CAPTURED = 'installment_received';
    private const REFUNDED = 'installment_refunded';

    public static function initialize(int $booking, array $terms): void
    {
        if (!add_post_meta($booking, self::TERMS, $terms, true))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public static function terms(int $booking): array
    {
        $terms = get_post_meta($booking, self::TERMS, true);
        return is_array($terms) ? $terms : [];
    }

    public static function summary(int $booking, ?array $history = null): array
    {
        $terms = self::terms($booking);
        if (!$terms) return [];

        $received = $refunded = 0;
        $attempt_review = (bool) get_post_meta($booking, self::ATTEMPT_REVIEW, true);
        $review = $attempt_review;
        $refund_review = false;
        $payments = [];
        $currency = $terms['currency'];
        foreach ($history ?? (new PaymentTransactionLedger())->history($booking) as $row)
        {
            if ($row['currency'] !== $currency && $row['event_type'] !== 'installment_review') continue;
            $context = json_decode($row['context'], true) ?: [];
            $minor = DepositPolicy::minor((float) $row['amount'], $currency);

            if ($row['event_type'] === self::CAPTURED)
            {
                $received += $minor;
                $payments[(int) $row['id']] = [
                    'gateway' => $row['gateway'], 'reference' => $row['gateway_ref_id'],
                    'capture' => $context['capture'] ?? $row['gateway_ref_id'],
                    'amount' => $minor, 'remaining' => $minor, 'currency' => $currency, 'refunds' => [],
                    'refund_requires_review' => false,
                ];
                $review = $review || !empty($context['late']);
            }
            else if ($row['event_type'] === self::REFUNDED)
            {
                $refunded += $minor;
                $id = (int) ($context['payment_id'] ?? 0);
                if (isset($payments[$id]))
                {
                    $payments[$id]['remaining'] -= $minor;
                    $payments[$id]['refunds'][] = ['provider_refund_id' => (string) ($context['provider_refund_id'] ?? ''),
                        'amount_minor' => $minor, 'status' => 'recorded'];
                }
            }
            else if ($row['event_type'] === 'installment_refund_review')
            {
                $refund_review = true;
                $id = (int) ($context['payment_id'] ?? 0);
                if (isset($payments[$id])) $payments[$id]['refund_requires_review'] = true;
            }
            else if ($row['event_type'] === 'installment_review') $review = true;
        }

        $closed = in_array((new StateService())->status($booking, StateService::DIMENSION_BOOKING),
            BookingStatus::terminal(), true);
        $balance = $closed ? 0 : max(0, $terms['total'] - ($received - $refunded));
        return [
            'currency' => $currency, 'booking_total' => (int) $terms['total'],
            'deposit_due' => (int) $terms['upfront'], 'amount_paid' => $received, 'amount_refunded' => $refunded,
            'outstanding_balance' => $balance, 'collection_closed' => $closed, 'requires_review' => $review,
            'attempt_requires_review' => $attempt_review, 'refund_requires_review' => $refund_review,
            'payments' => $payments,
        ];
    }

    public static function amounts(int $booking, ?array $history = null): array
    {
        $summary = self::summary($booking, $history);
        if (!$summary) return [];

        unset($summary['payments'], $summary['attempt_requires_review'], $summary['refund_requires_review']);
        foreach (['booking_total', 'deposit_due', 'amount_paid', 'amount_refunded', 'outstanding_balance'] as $key)
            $summary[$key] = DepositPolicy::amount($summary[$key], $summary['currency']);
        return $summary;
    }

    public static function gateway(string $key): ?Installments
    {
        $gateway = Gateway::get($key);
        return $gateway instanceof Installments ? $gateway : null;
    }

    public function start(Draft $draft, Installments $gateway, string $quoted, string $credential): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $credential)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $credential = hash('sha256', $credential);
        $workflow = new Booking(Config::general());
        $booking = $workflow->refToId($draft->getId());
        if (!$booking)
        {
            $pricing = $draft->getPricing();
            $terms = DepositPolicy::quote($draft->getOffering(), $pricing);
            if (!$terms || !empty($terms['invalid']) || !hash_equals(self::quoteKey($terms), $quoted))
                throw new ServiceError(ServiceError::QUOTE_STALE, __('The deposit quote changed. Reload checkout before paying.', 'daytidy'));

            $transaction = Transaction::forDraft($draft, $gateway);
            $booking = $workflow->add($draft, $transaction, [
                'source' => 'installment_checkout', 'deposit_terms' => $terms + ['gateway' => $gateway->key(), 'checkout_key' => $credential],
                'send_notifications' => false, 'schedule_reminders' => false, 'suppress_auto_statuses' => true,
            ]);
            if (!$booking) $booking = $workflow->refToId($draft->getId());
            if (!$booking) throw new ServiceError(ServiceError::INVALID_STATE, $workflow->lastError());
        }

        $terms = self::terms($booking);
        if (($terms['gateway'] ?? '') !== $gateway->key() || !hash_equals($terms['checkout_key'] ?? '', $credential) ||
            !hash_equals(self::quoteKey($terms), $quoted))
            throw new ServiceError(ServiceError::QUOTE_STALE, __('The deposit quote changed. Reload checkout before paying.', 'daytidy'));

        CheckoutReservation::scheduleInstallmentExpiry($booking);
        return $this->open($booking, true);
    }

    public static function quoteKey(array $terms): string
    {
        return hash('sha256', wp_json_encode(array_intersect_key($terms, array_flip(['currency', 'total', 'upfront', 'policy']))));
    }

    public function open(int $booking, bool $initial = false): string
    {
        $effects = [];
        $url = (new Cancellation())->withBookingLock(new Db(), $booking, function () use ($booking, $initial, &$effects): string
        {
            $terms = self::terms($booking);
            $summary = self::summary($booking);
            $gateway = self::gateway($terms['gateway'] ?? '');
            if (!$gateway || !$gateway->enabled() || !$summary || $summary['collection_closed'] || $summary['requires_review']
                || CheckoutReservation::hasCheckoutHold($booking) !== $initial
                || ($initial && !(new CheckoutReservation())->isOpen($booking))
                || $summary['outstanding_balance'] <= 0 || get_post_meta($booking, self::REFUND, true))
                throw new ServiceError(ServiceError::INVALID_STATE);

            $attempt = (array) get_post_meta($booking, self::ATTEMPT, true);
            if (empty($attempt['id']))
            {
                $attempt = [
                    'id' => bin2hex(random_bytes(16)), 'reference' => '', 'url' => '',
                    'gateway' => $gateway->key(), 'currency' => $terms['currency'],
                    'amount' => $initial ? $terms['upfront'] : $summary['outstanding_balance'],
                    'initial' => $initial, 'expires' => time() + 30 * MINUTE_IN_SECONDS,
                ];
                $this->write($booking, self::ATTEMPT, $attempt);
            }

            $this->schedule($booking);
            if ($attempt['expires'] <= time()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            if ($attempt['url']) return $attempt['url'];

            $return = add_query_arg(['action' => \DayTidy\Modules\Booking\Core\InstallmentActions::RETURN, 'booking' => $booking,
                'attempt' => $attempt['id']], admin_url('admin-post.php'));
            $opened = $gateway->openInstallment($booking, $attempt, $return);
            if (!empty($opened['failed']))
            {
                $this->clear($booking, self::ATTEMPT);
                throw new ServiceError(ServiceError::INVALID_ARGUMENT, __('The payment gateway rejected this amount or currency.', 'daytidy'));
            }
            if (empty($opened['reference']) || empty($opened['url']))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $attempt = array_replace($attempt, $opened);
            $this->atomic($booking, function (callable $defer) use ($booking, $attempt, $initial): void
            {
                $this->write($booking, self::ATTEMPT, $attempt);
                $this->ledger($booking, 'installment_attempt', $attempt, $attempt['amount'],
                    'attempt:' . $attempt['id'], PaymentStatus::PENDING, $defer);
                if ($initial) $this->paymentStatus($booking, PaymentStatus::PENDING, $defer);
            }, $effects);
            return $opened['url'];
        });
        foreach ($effects as $effect) $effect();
        return $url;
    }

    public static function canPayAttempt(int $booking, string $id, string $reference, float $amount, string $currency): bool
    {
        $attempt = get_post_meta($booking, self::ATTEMPT, true);
        if (!is_array($attempt) || $attempt['id'] !== $id || $attempt['reference'] !== $reference
            || $attempt['expires'] <= time() || $attempt['currency'] !== strtoupper($currency)
            || $attempt['amount'] !== DepositPolicy::minor($amount, $currency)) return false;

        $summary = self::summary($booking);
        return $summary && !$summary['collection_closed'] && !$summary['requires_review'];
    }

    public static function hasPending(int $booking): bool
    {
        return (bool) (get_post_meta($booking, self::ATTEMPT, true) || get_post_meta($booking, self::REFUND, true));
    }

    public function schedule(int $booking): void
    {
        if (!wp_next_scheduled(self::RECONCILE, [$booking]))
            wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::RECONCILE, [$booking]);
    }

    public function reconcile(int $booking): void
    {
        try { $this->synchronize($booking); }
        catch (Throwable $error) { /* An uncertain payment remains scheduled for reconciliation. */ }
        finally
        {
            if (self::hasPending($booking))
                $this->schedule($booking);
        }
    }

    public function expire(int $booking): void
    {
        try { $this->reconcile($booking); }
        finally
        {
            (new Cancellation())->withBookingLock(new Db(), $booking, static function () use ($booking): void
            {
                (new CheckoutReservation())->release($booking);
            });
        }
    }

    public function synchronize(int $booking, string $return = ''): bool
    {
        $effects = [];
        $known = (new Cancellation())->withBookingLock(new Db(), $booking, function () use ($booking, $return, &$effects): bool
        {
            $attempt = (array) get_post_meta($booking, self::ATTEMPT, true);
            if ($return !== '' && (empty($attempt['id']) || !hash_equals($attempt['id'], $return)))
            {
                $ledger = new PaymentTransactionLedger();
                return (bool) ($ledger->eventForIdempotencyKey($this->key($booking, 'return:' . $return))
                    ?: $ledger->eventForIdempotencyKey($this->key($booking, 'attempt-review:' . $return)));
            }
            if (!empty($attempt['id'])) $this->syncAttempt($booking, $attempt, $effects);

            $refund = get_post_meta($booking, self::REFUND, true);
            if (is_array($refund)) $this->syncRefund($booking, $refund, $effects);
            return $return !== '';
        });
        foreach ($effects as $effect) $effect();
        return $known;
    }

    public function reviewAttempt(int $booking): void
    {
        $effects = [];
        (new Cancellation())->withBookingLock(new Db(), $booking, function () use ($booking, &$effects): void
        {
            $attempt = get_post_meta($booking, self::ATTEMPT_REVIEW, true);
            if (!is_array($attempt) || !$this->syncAttempt($booking, $attempt, $effects, true))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        });
        foreach ($effects as $effect) $effect();
    }

    private function syncAttempt(int $booking, array $attempt, array &$effects, bool $reviewing = false): bool
    {
        $gateway = self::gateway($attempt['gateway']);
        $closed = self::summary($booking)['collection_closed'];
        $close = $reviewing || $closed || $attempt['expires'] <= time();
        $meta = $reviewing ? self::ATTEMPT_REVIEW : self::ATTEMPT;
        if (!$gateway && $attempt['reference'])
        {
            if ($reviewing) return false;
            $this->atomic($booking, function (callable $defer) use ($booking, $attempt): void
            {
                unset($attempt['url']);
                $this->write($booking, self::ATTEMPT_REVIEW, $attempt);
                $this->ledger($booking, 'installment_attempt_review', $attempt, $attempt['amount'],
                    'attempt-review:' . $attempt['id'], PaymentStatus::PENDING, $defer);
                $this->clear($booking, self::ATTEMPT);
            }, $effects);
            return true;
        }
        if (!$attempt['reference'] && !$close && $gateway) return false;
        $result = !$attempt['reference'] ? ['state' => 'failed'] : $gateway->inspectInstallment($attempt, $close);
        if (($result['state'] ?? '') === 'failed')
        {
            $this->atomic($booking, function (callable $defer) use ($booking, $attempt, $meta): void
            {
                $this->ledger($booking, 'installment_attempt', $attempt, $attempt['amount'],
                    'return:' . $attempt['id'], PaymentStatus::FAILED, $defer);
                if ($attempt['initial']) $this->paymentStatus($booking, PaymentStatus::FAILED, $defer);
                $this->clear($booking, $meta);
            }, $effects);
            return true;
        }
        if (($result['state'] ?? '') !== 'paid' || empty($result['capture'])) return false;

        $valid = $result['currency'] === $attempt['currency'] && $result['amount'] === $attempt['amount'];
        $payment = array_replace($attempt, $result, ['late' => $closed]);
        $this->atomic($booking, function (callable $defer) use ($booking, $attempt, $payment, $valid, $meta): void
        {
            if ($valid) $this->capture($booking, $payment, $defer);
            else
            {
                $this->ledger($booking, 'installment_review', $payment, $payment['amount'],
                    'review:' . $attempt['id'], PaymentStatus::FAILED, $defer);
                if ($attempt['initial']) $this->paymentStatus($booking, PaymentStatus::FAILED, $defer);
            }
            $this->ledger($booking, 'installment_attempt', $attempt, $attempt['amount'],
                'return:' . $attempt['id'], $valid ? PaymentStatus::PAID : PaymentStatus::FAILED, $defer);
            $this->clear($booking, $meta);
        }, $effects);
        return true;
    }

    public function offline(int $booking, string $amount, string $request): void
    {
        $effects = [];
        (new Cancellation())->withBookingLock(new Db(), $booking, function () use ($booking, $amount, $request, &$effects): void
        {
            $summary = self::summary($booking);
            if (!$summary) throw new ServiceError(ServiceError::INVALID_STATE);
            $minor = $this->validateAmount($amount, $summary['currency']);
            $key = 'capture:offline:' . $request;
            $existing = (new PaymentTransactionLedger())->eventForIdempotencyKey($this->key($booking, $key));
            if ($existing)
            {
                if (DepositPolicy::minor((float) $existing['amount'], $summary['currency']) !== $minor)
                    throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                return;
            }
            if ($summary['collection_closed'] || $summary['requires_review'] || $minor > $summary['outstanding_balance']
                || CheckoutReservation::hasCheckoutHold($booking) || get_post_meta($booking, self::ATTEMPT, true)
                || get_post_meta($booking, self::REFUND, true))
                throw new ServiceError(ServiceError::INVALID_STATE);

            $this->atomic($booking, function (callable $defer) use ($booking, $request, $minor, $summary): void
            {
                $this->capture($booking, ['gateway' => 'offline', 'reference' => $request, 'capture' => $request,
                    'amount' => $minor, 'currency' => $summary['currency'], 'user_id' => get_current_user_id()], $defer);
            }, $effects);
        });
        foreach ($effects as $effect) $effect();
    }

    public function refund(int $booking, int $payment_id, string $amount, string $request): void
    {
        $effects = [];
        (new Cancellation())->withBookingLock(new Db(), $booking, function () use ($booking, $payment_id, $amount, $request, &$effects): void
        {
            $summary = self::summary($booking);
            $payment = $summary['payments'][$payment_id] ?? [];
            if (!$payment) throw new ServiceError(ServiceError::INVALID_STATE);
            $minor = $this->validateAmount($amount, $payment['currency']);
            $existing = (new PaymentTransactionLedger())->eventForIdempotencyKey($this->key($booking, 'refund:' . $request));
            if ((new PaymentTransactionLedger())->eventForIdempotencyKey($this->key($booking, 'refund-failed:' . $request)))
                throw new ServiceError(ServiceError::INVALID_STATE);
            if ($existing)
            {
                $context = json_decode($existing['context'], true) ?: [];
                if (($context['payment_id'] ?? null) !== $payment_id
                    || DepositPolicy::minor((float) $existing['amount'], $payment['currency']) !== $minor)
                    throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                return;
            }

            $refund = ['id' => $request, 'payment' => $payment, 'payment_id' => $payment_id, 'amount' => $minor,
                'user_id' => get_current_user_id(), 'created' => time()];
            $pending = get_post_meta($booking, self::REFUND, true);
            if ($payment['refund_requires_review'] || $minor > $payment['remaining'] || get_post_meta($booking, self::ATTEMPT, true)
                || (is_array($pending) && $pending['id'] !== $request))
                throw new ServiceError(ServiceError::INVALID_STATE);
            if (is_array($pending))
            {
                if ($pending['payment_id'] !== $payment_id || $pending['amount'] !== $minor)
                    throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                $refund = $pending;
            }
            if ($payment['gateway'] !== 'offline')
            {
                if (!(bool) apply_filters('DayTidy/F__DayTidy/Booking/Refund__charge/enabled', false, $booking, $payment)
                    || !self::gateway($payment['gateway']))
                    throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                $this->write($booking, self::REFUND, $refund);
                $this->schedule($booking);
            }
            $this->syncRefund($booking, $refund, $effects);
        });
        foreach ($effects as $effect) $effect();
    }

    private function syncRefund(int $booking, array $refund, array &$effects): void
    {
        $payment = $refund['payment'];
        $provider = $refund['id'];
        if ($payment['gateway'] !== 'offline')
        {
            $gateway = self::gateway($payment['gateway']);
            $provider = $gateway ? $gateway->refundInstallment($payment + [
                'refund_created' => $refund['created'], 'provider_refund' => $refund['provider_refund'] ?? '',
            ], $refund['amount'], $refund['id']) : 'review';
            if ($provider === '') return;
            if (strpos($provider, 'pending:') === 0)
            {
                $refund['provider_refund'] = substr($provider, 8);
                $this->write($booking, self::REFUND, $refund);
                return;
            }
            if ($provider === 'failed' || $provider === 'review')
            {
                $this->atomic($booking, function (callable $defer) use ($booking, $refund, $payment, $provider): void
                {
                    $this->ledger($booking, 'installment_refund_' . $provider, $payment + [
                        'id' => $refund['id'], 'payment_id' => $refund['payment_id'], 'user_id' => $refund['user_id'],
                    ], $refund['amount'], 'refund-' . $provider . ':' . $refund['id'], PaymentStatus::FAILED, $defer);
                    $this->clear($booking, self::REFUND);
                }, $effects);
                return;
            }
        }

        $this->atomic($booking, function (callable $defer) use ($booking, $refund, $provider, $payment): void
        {
            $context = $payment + ['payment_id' => $refund['payment_id'], 'provider_refund_id' => $provider,
                'user_id' => $refund['user_id']];
            $this->ledger($booking, self::REFUNDED, $context, $refund['amount'], 'refund:' . $refund['id'],
                PaymentStatus::PARTIALLY_REFUNDED, $defer);
            $this->transition($booking, $defer);
            if (get_post_meta($booking, self::REFUND, true)) $this->clear($booking, self::REFUND);
            $defer(static function () use ($booking, $context, $refund): void
            {
                $context['amount'] = DepositPolicy::amount($refund['amount'], $context['currency']);
                do_action('DayTidy/A__DayTidy/Booking/Refund__processed/after', $booking, $context);
            });
        }, $effects);
    }

    private function capture(int $booking, array $payment, callable $defer): void
    {
        $key = 'capture:' . $payment['gateway'] . ':' . $payment['capture'];
        $ledger = new PaymentTransactionLedger();
        if ($ledger->eventForIdempotencyKey($this->key($booking, $key))) return;
        $previous = (new StateService())->status($booking, StateService::DIMENSION_PAYMENT);
        $this->ledger($booking, self::CAPTURED, $payment, $payment['amount'], $key, PaymentStatus::PAID, $defer);
        $status = $this->transition($booking, $defer);
        if (!empty($payment['initial']) && empty($payment['late']) && CheckoutReservation::hasCheckoutHold($booking))
            $defer((new CheckoutReservation())->settleInstallment($booking));

        $defer(static function () use ($booking, $payment, $previous, $status): void
        {
            $payment['amount'] = DepositPolicy::amount($payment['amount'], $payment['currency']);
            $payment['outstanding_balance'] = self::amounts($booking)['outstanding_balance'];
            do_action('DayTidy/A__DayTidy/Booking/DepositPayments__received/after', $booking, $payment);
            if ($status === PaymentStatus::PAID && $previous !== $status && empty($payment['late']))
                do_action('DayTidy/A__DayTidy/Booking/Booking__paid/after', $booking, ['source' => 'installment']);
        });
    }

    private function transition(int $booking, callable $defer): string
    {
        $totals = self::summary($booking);
        $net = $totals['amount_paid'] - $totals['amount_refunded'];
        $status = $net >= $totals['booking_total'] ? PaymentStatus::PAID : PaymentStatus::PARTIALLY_PAID;
        if ($status !== PaymentStatus::PAID && $totals['amount_refunded'] > 0)
            $status = $net <= 0 ? PaymentStatus::REFUNDED : PaymentStatus::PARTIALLY_REFUNDED;
        $this->paymentStatus($booking, $status, $defer);
        return $status;
    }

    private function paymentStatus(int $booking, string $status, callable $defer): void
    {
        if (!(new StateService())->transition($booking, StateService::DIMENSION_PAYMENT, $status,
            ['source' => 'installment'], $defer) || (new Records())->payment($booking, $status) === false)
            throw new ServiceError(ServiceError::INVALID_STATE);
    }

    private function ledger(int $booking, string $type, array $payment, int $minor, string $key, string $status,
        ?callable $defer = null): void
    {
        $ledger = new PaymentTransactionLedger();
        $context = array_intersect_key($payment, array_flip(['id', 'capture', 'late', 'payment_id',
            'provider_refund_id', 'user_id', 'initial']));
        if (!$ledger->recordGatewayEvent($booking, $payment['gateway'], $payment['reference'],
            (string) get_post_meta($booking, 'daytidy_ref', true), $status, [
                'event_type' => $type, 'currency' => $payment['currency'],
                'amount' => DepositPolicy::amount($minor, $payment['currency']),
                'payment_idempotency_key' => $this->key($booking, $key),
            ] + $context, $defer)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    private function atomic(int $booking, callable $work, array &$effects): void
    {
        $db = new Db();
        $wpdb = $db->wpdb();
        $handle = $wpdb->__get('dbh');
        $reconnect = $wpdb->__get('reconnect_retries');
        if (!$handle instanceof mysqli || !is_int($reconnect))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        $wpdb->__set('reconnect_retries', 0);
        $deferred = [];
        try
        {
            if ($db->query('START TRANSACTION') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $work(static function (callable $effect) use (&$deferred): void { $deferred[] = $effect; });
            if ($db->query('COMMIT') === false) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            $effects = array_merge($effects, $deferred);
        }
        catch (Throwable $error)
        {
            try { $handle->rollback(); }
            finally { clean_post_cache($booking); }
            throw $error;
        }
        finally { $wpdb->__set('reconnect_retries', $reconnect); }
    }

    private function write(int $booking, string $key, array $data): void
    {
        if (get_post_meta($booking, $key, true) !== $data && !update_post_meta($booking, $key, wp_slash($data)))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    private function clear(int $booking, string $key): void
    {
        if (!delete_post_meta($booking, $key)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    private function key(int $booking, string $key): string
    {
        return hash('sha256', $booking . ':installment:' . $key);
    }

    private function validateAmount(string $value, string $currency): int
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $amount = DepositPolicy::minor((float) $value, $currency);
        if ($amount <= 0 || DepositPolicy::amount($amount, $currency) !== (float) $value)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        return $amount;
    }
}
