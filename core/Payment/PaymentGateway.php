<?php

namespace DayTidy\Payment;

use DayTidy\Booking\CapacityLocks;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Booking;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Form\Generator as BookingGenerator;
use DayTidy\Booking\PaymentTransactionLedger;
use DayTidy\Booking\StateService;
use DayTidy\Booking\Transaction;
use DayTidy\Config;
use DayTidy\Data\PaymentStatus;
use DayTidy\Data\Statuses;
use DayTidy\Db\CreateTables;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\Options\Payment;
use DayTidy\Posts\Booking as BookingPost;
use DayTidy\Plugin\Profile;
use DayTidy\Utils;
use Throwable;
use Webilia\WP\Traits\View;

abstract class PaymentGateway implements Gateway
{
    use View;

    const CART_INTEGRATED = 'cart-integrated';

    const INDEPENDENT = 'independent';

    protected string $key = '';

    protected string $type = '';

    protected ?Draft $booking = null;

    /**
     * Construct the Payment Gateway
     */
    public function __construct()
    {
        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    public function __toString(): string
    {
        return json_encode([
            'key' => $this->key()
        ]);
    }

    public function init(): void
    {
        // Register
        add_filter('DayTidy/F__DayTidy/Data/Gateways__all/gateways', function (array $gateways): array
        {
            // Push to Gateways
            $gateways[$this->key()] = $this;

            return $gateways;
        });

        // Hooks
        $this->hooks();
    }

    public function assets(): void
    {
    }

    public function hooks(): void
    {
    }

    public function key(): string
    {
        return $this->key;
    }

    public function options(): array
    {
        // All Payment Options
        $options = (new Payment())->get();

        return $options['gateways'][$this->key()] ?? [];
    }

    public function name(): string
    {
        // Options
        $options = $this->options();

        // Name
        return isset($options['name']) && trim($options['name']) ? $options['name'] : $this->title();
    }

    public function comment(): string
    {
        // Options
        $options = $this->options();

        // Comment
        $comment = isset($options['comment']) && trim($options['comment'])
            ? Utils::autoParagraph($options['comment'])
            : '';

        // Do shortcodes
        return do_shortcode($comment);
    }

    public function appreciation(): string
    {
        // Options
        $options = $this->options();

        // Appreciation
        $appreciation = isset($options['appreciation']) && trim($options['appreciation'])
            ? Utils::autoParagraph($options['appreciation'])
            : '';

        // Do shortcodes
        return do_shortcode($appreciation);
    }

    public function enabled(): bool
    {
        // Options
        $options = $this->options();

        // Enabled or not
        return isset($options['status']) && $options['status'];
    }

    public function disabled(): bool
    {
        return !$this->enabled();
    }

    public function redirect(array $args = []): string
    {
        // Options
        $options = $this->options();

        // Redirection Page ID
        $page_id = $options['redirect'] ?? 0;

        // Page
        $page = $page_id ? get_post($page_id) : null;

        // Page URL
        $url = $page && $page->post_status === 'publish' ? get_permalink($page) : '';

        // Add Parameters
        if (trim($url)) $url = add_query_arg($args, $url);

        // Filter Url
        return (string) apply_filters('DayTidy/F__DayTidy/Payment/PaymentGateway__redirect/url', $url, $args);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function config(): string
    {
        // Gateway Options
        $options = $this->options();

        return $this->render('payment.gateways.' . $this->key() . '.config', [
            'gateway' => $this,
            'options' => $options,
        ]);
    }

    public function checkout(): string
    {
        // Gateway Options
        $options = $this->options();

        return $this->render('payment.gateways.' . $this->key() . '.checkout', [
            'gateway' => $this,
            'options' => $options,
        ]);
    }

    /**
     * @param mixed[] $pricing
     * @return void
     */
    protected function savePricingSnapshot(Draft $draft, array $pricing): void
    {
        update_option($this->pricingSnapshotKey($draft), $pricing, false);
    }

    /**
     * @return mixed[]
     */
    protected function getPricingSnapshot(Draft $draft): array
    {
        $pricing = get_option($this->pricingSnapshotKey($draft), []);

        return is_array($pricing) ? $pricing : [];
    }

    protected function deletePricingSnapshot(Draft $draft): void
    {
        delete_option($this->pricingSnapshotKey($draft));
    }

    /** Reserve appointment capacity before capture; legacy checkout is unchanged. */
    public function reserveAppointmentCheckout(Draft $draft, string $reference): Result
    {
        if (!$draft->usesAppointments()) return Result::success();
        $pricing = $draft->getPricing();
        $transaction = (new Transaction())->setGateway($this)->setGatewayRefId($reference)
            ->setRefId($draft->getId())->setTotal((float) ($pricing['total'] ?? 0))
            ->setPayable((float) ($pricing['payable'] ?? 0))->setPricing($pricing)
            ->setCurrency($draft->getOffering()->getCurrency());
        $result = (new CheckoutReservation())->reserve($draft, $transaction);
        if (!$result->successful())
            return Result::failure($result->message(), ['output' => (new BookingGenerator($draft))->getSteps()->session()]);
        $draft->save();
        return $result;
    }

    protected function existingBookingId(Draft $draft): int
    {
        $booking_ids = get_posts([
            'post_type' => BookingPost::PT,
            'post_status' => 'any',
            'fields' => 'ids',
            'numberposts' => -1,
            'meta_key' => 'daytidy_ref',
            'meta_value' => $draft->getId(),
        ]);

        foreach ($booking_ids as $booking_id)
        {
            $booking_id = (int) $booking_id;
            if (get_post_status($booking_id) === Statuses::TRASH) continue;

            return $booking_id;
        }

        return 0;
    }

    protected function successResponse(Draft $draft, int $id): Result
    {
        return Result::success('', [
            'id' => $id,
            'url' => $this->redirect([
                'daytidy_ref_id' => $draft->getId(),
            ]),
            'html' => $this->appreciation(),
        ]);
    }

    protected function frontendCompletionResponse(Draft $draft, Result $result): Result
    {
        if (!$result->successful())
        {
            return Result::failure($result->message() ?: esc_html__('Payment could not be completed.', 'daytidy'));
        }

        $generator = new BookingGenerator($draft);

        return Result::success('', [
            'output' => $generator->thankyou((string) $result->value('html', '')),
            'url' => $result->value('url', ''),
            'payment' => 1,
        ]);
    }

    /**
     * @param callable(float): bool $amount_matches
     * @param callable(): bool $reverse_payment
     */
    protected function completePaidBooking(
        Draft $draft,
        string $gateway_ref_id,
        string $currency,
        callable $amount_matches,
        callable $reverse_payment
    ): Result
    {
        $locks = new CapacityLocks();
        $id = $this->existingBookingId($draft);
        $agent = $id && CheckoutReservation::agent($id);
        if (($draft->usesAppointments() || $agent) && !$locks->acquire($draft, 5, true))
            return Result::failure(__('Appointments are being updated. Please try again.', 'daytidy'));
        try
        {
            if ($agent) wp_cache_delete($id, 'post_meta');
            return $this->completePaidBookingUnlocked($draft, $gateway_ref_id, $currency, $amount_matches, $reverse_payment);
        }
        finally { $locks->release(); }
    }

    private function completePaidBookingUnlocked(Draft $draft, string $gateway_ref_id, string $currency, callable $amount_matches, callable $reverse_payment): Result
    {
        if ($gateway_ref_id === '') return Result::failure();

        $existing = $this->existingBookingId($draft);
        if (CheckoutReservation::agent($existing) || \DayTidy\Booking\DepositPayments::terms($existing))
            return Result::failure(__('This payment does not match the booking reservation.', 'daytidy'));
        if ($draft->usesAppointments() && !(new CheckoutReservation())->paymentAllowed($draft, $this->key(), $gateway_ref_id))
        {
            $message = __('The appointment reservation expired or changed. Please choose your times again.', 'daytidy');
            if ($reverse_payment()) $message .= ' ' . __('The payment has been reversed.', 'daytidy');
            return Result::failure($message);
        }

        $ledger = new PaymentTransactionLedger();
        if (!$this->ensurePaymentLedgerReady($ledger))
        {
            $settled_id = $this->existingTerminalPaymentBookingId($draft);
            if ($settled_id)
            {
                $this->deletePricingSnapshot($draft);

                return $this->successResponse($draft, $settled_id);
            }

            $message = esc_html__('Payment could not be completed. Please try again.', 'daytidy');

            if ($reverse_payment())
            {
                $message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
            }

            return Result::failure($message);
        }

        $paid_idempotency_key = $ledger->gatewayIdempotencyKey($this->key(), $gateway_ref_id, 'gateway_callback_paid');
        $processed_event = $ledger->eventForIdempotencyKey($paid_idempotency_key);
        $processed_id = $this->completedPaidCallbackBookingId($processed_event);
        $recovered_claim_id = null;
        if ($processed_id)
        {
            $this->deletePricingSnapshot($draft);

            return $this->successResponse($draft, $processed_id);
        }

        if ($processed_event)
        {
            $recovered_claim_id = $this->recoverPaidCallbackClaim($ledger, $processed_event, $paid_idempotency_key);
            if (!$recovered_claim_id)
            {
                $this->deletePricingSnapshot($draft);

                return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
            }
        }

        $existing_id = $this->existingBookingId($draft);
        if ($existing_id)
        {
            $pricing = [];
            $payable = 0.0;
            $payment_status = (new StateService())->status($existing_id, StateService::DIMENSION_PAYMENT);
            $claim_id = null;
            if (!in_array($payment_status, [
                PaymentStatus::PAID,
                PaymentStatus::REFUNDED,
                PaymentStatus::PARTIALLY_REFUNDED,
            ], true))
            {
                [$amount_matches_booking, $pricing, $payable] = $this->validatePaidAmount($draft, $amount_matches);
                if (!$amount_matches_booking)
                {
                    $claim_id = $recovered_claim_id;
                    if ($claim_id === null)
                    {
                        $claim_id = $this->claimGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, $pricing, $payable, $paid_idempotency_key);
                        if ($claim_id === 0)
                        {
                            $this->deletePricingSnapshot($draft);

                            return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
                        }

                        if ($claim_id === null) return $this->failedPaidCallbackClaimResult($draft, $reverse_payment);
                    }

                    $this->deletePricingSnapshot($draft);
                    $reversed = $reverse_payment();

                    if ($reversed)
                    {
                        $this->recordGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                            'reason' => 'amount_mismatch',
                        ], $pricing, $payable, $paid_idempotency_key, true);
                    }

                    return Result::failure(esc_html__('Payment amount does not match the booking total.', 'daytidy'));
                }

                $claim_id = $recovered_claim_id;
                if ($claim_id === null)
                {
                    $claim_id = $this->claimGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, $pricing, $payable, $paid_idempotency_key);
                    if ($claim_id === 0) return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
                    if ($claim_id === null) return $this->failedPaidCallbackClaimResult($draft, $reverse_payment);
                }

                $booking = new Booking(Config::general());
                if (!$booking->paid($existing_id, [
                    'source' => 'payment_callback',
                    'gateway' => $this->key(),
                ]))
                {
                    $this->deletePricingSnapshot($draft);
                    $message = $booking->lastError() ?: esc_html__('Booking payment state could not be completed.', 'daytidy');

                    $reversed = $reverse_payment();
                    if ($reversed)
                    {
                        $message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
                        $this->recordGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                            'reason' => 'state_transition_failed',
                            'message' => $message,
                        ], $pricing, $payable, $paid_idempotency_key, true);
                    }

                    return Result::failure($message);
                }
            }
            else
            {
                $claim_id = $recovered_claim_id;
                if ($claim_id === null)
                {
                    $claim_id = $this->claimGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, $pricing, $payable, $paid_idempotency_key);
                    if ($claim_id === 0) return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
                    if ($claim_id === null)
                    {
                        $this->deletePricingSnapshot($draft);

                        return $this->successResponse($draft, $existing_id);
                    }
                }
            }

            $this->deletePricingSnapshot($draft);
            $ledger_status = in_array($payment_status, [
                PaymentStatus::REFUNDED,
                PaymentStatus::PARTIALLY_REFUNDED,
            ], true) ? $payment_status : PaymentStatus::PAID;
            $ledger_context = $ledger_status === PaymentStatus::PAID ? [] : [
                'reason' => 'late_paid_callback_ignored',
                'current_payment_status' => PaymentTransactionLedger::statusKey($ledger_status),
            ];
            $this->recordGatewayLedgerEvent($ledger, $existing_id, $draft, $gateway_ref_id, $currency, $ledger_status, $ledger_context, $pricing, $payable, $paid_idempotency_key, true);

            return $this->successResponse($draft, $existing_id);
        }

        [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
        if (!$coupon_valid)
        {
            $claim_id = $recovered_claim_id;
            if ($claim_id === null)
            {
                $claim_id = $this->claimGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, [], 0.0, $paid_idempotency_key);
                if ($claim_id === 0)
                {
                    $this->deletePricingSnapshot($draft);

                    return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
                }

                if ($claim_id === null) return $this->failedPaidCallbackClaimResult($draft, $reverse_payment);
            }

            $this->deletePricingSnapshot($draft);

            $reversed = $reverse_payment();
            if ($reversed)
            {
                $coupon_message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
                $this->recordGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                    'reason' => 'coupon_invalid',
                    'message' => $coupon_message,
                ], [], 0.0, $paid_idempotency_key, true);
            }

            return Result::failure($coupon_message);
        }

        [$amount_matches_booking, $pricing, $payable] = $this->validatePaidAmount($draft, $amount_matches);
        if (!$amount_matches_booking)
        {
            $claim_id = $recovered_claim_id;
            if ($claim_id === null)
            {
                $claim_id = $this->claimGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, $pricing, $payable, $paid_idempotency_key);
                if ($claim_id === 0)
                {
                    $this->deletePricingSnapshot($draft);

                    return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
                }

                if ($claim_id === null) return $this->failedPaidCallbackClaimResult($draft, $reverse_payment);
            }

            $this->deletePricingSnapshot($draft);
            $reversed = $reverse_payment();

            if ($reversed)
            {
                $this->recordGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                    'reason' => 'amount_mismatch',
                ], $pricing, $payable, $paid_idempotency_key, true);
            }

            return Result::failure(esc_html__('Payment amount does not match the booking total.', 'daytidy'));
        }

        $claim_id = $recovered_claim_id;
        if ($claim_id === null)
        {
            $claim_id = $this->claimGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, $pricing, $payable, $paid_idempotency_key);
            if ($claim_id === 0) return $this->claimedPaidCallbackResult($ledger, $draft, $paid_idempotency_key);
            if ($claim_id === null) return $this->failedPaidCallbackClaimResult($draft, $reverse_payment);
        }

        $transaction = (new Transaction())
            ->setGateway($this)
            ->setGatewayRefId($gateway_ref_id)
            ->setRefId($draft->getId())
            ->setTotal((float) ($pricing['total'] ?? 0))
            ->setPayable($payable)
            ->setCurrency($currency ?: $draft->getOffering()->getCurrency())
            ->setPricing($pricing)
            ->setCoupon([
                'codes' => $draft->getCoupon() ? [$draft->getCoupon()] : [],
            ]);

        $booking = new Booking(Config::general());
        $id = $booking->add($draft, $transaction);
        if (!$id) $id = $this->existingBookingId($draft);

        if (!$id)
        {
            $this->deletePricingSnapshot($draft);
            $message = $booking->lastError() ?: esc_html__('Booking could not be completed.', 'daytidy');

            $reversed = $reverse_payment();
            if ($reversed)
            {
                $message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
                $this->recordGatewayLedgerEvent($ledger, 0, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                    'reason' => 'booking_create_failed',
                    'message' => $message,
                ], $pricing, $payable, $paid_idempotency_key, true);
            }

            return Result::failure($message);
        }

        if (!$booking->paid($id, [
            'source' => 'payment_callback',
            'gateway' => $this->key(),
        ]))
        {
            $this->deletePricingSnapshot($draft);
            $message = $booking->lastError() ?: esc_html__('Booking payment state could not be completed.', 'daytidy');

            $reversed = $reverse_payment();
            if ($reversed)
            {
                $message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
                $this->recordGatewayLedgerEvent($ledger, $id, $draft, $gateway_ref_id, $currency, PaymentStatus::FAILED, [
                    'reason' => 'state_transition_failed',
                    'message' => $message,
                ], $pricing, $payable, $paid_idempotency_key, true);
            }

            return Result::failure($message);
        }

        $this->deletePricingSnapshot($draft);
        $this->recordGatewayLedgerEvent($ledger, $id, $draft, $gateway_ref_id, $currency, PaymentStatus::PAID, [], $pricing, $payable, $paid_idempotency_key, true);

        return $this->successResponse($draft, $id);
    }

    /**
     * @param callable(float): bool $amount_matches
     * @return array{0: bool, 1: mixed[], 2: float}
     */
    private function validatePaidAmount(Draft $draft, callable $amount_matches): array
    {
        $pricing = $this->getPricingSnapshot($draft);
        if (!$pricing) $pricing = $draft->getPricing(false, false);

        $payable = (float) ($pricing['payable'] ?? 0);
        if ($amount_matches($payable)) return [true, $pricing, $payable];

        return [false, $pricing, $payable];
    }

    private function existingTerminalPaymentBookingId(Draft $draft): int
    {
        $existing_id = $this->existingBookingId($draft);
        if (!$existing_id) return 0;

        $payment_status = (new StateService())->status($existing_id, StateService::DIMENSION_PAYMENT);

        return in_array($payment_status, [
            PaymentStatus::PAID,
            PaymentStatus::REFUNDED,
            PaymentStatus::PARTIALLY_REFUNDED,
        ], true) ? $existing_id : 0;
    }

    /**
     * @param callable(): bool $reverse_payment
     */
    private function failedPaidCallbackClaimResult(Draft $draft, callable $reverse_payment): Result
    {
        $this->deletePricingSnapshot($draft);
        $message = esc_html__('Payment could not be completed. Please try again.', 'daytidy');

        if ($reverse_payment())
        {
            $message .= ' ' . esc_html__('The payment has been reversed.', 'daytidy');
        }

        return Result::failure($message);
    }

    /**
     * @param mixed[] $event
     */
    private function completedPaidCallbackBookingId(array $event): int
    {
        $booking_id = absint($event['booking_id'] ?? 0);
        if (!$booking_id) return 0;

        $status = PaymentTransactionLedger::statusValue((string) ($event['status'] ?? ''));

        return in_array($status, [
            PaymentStatus::PAID,
            PaymentStatus::REFUNDED,
            PaymentStatus::PARTIALLY_REFUNDED,
        ], true) ? $booking_id : 0;
    }

    private function claimedPaidCallbackResult(PaymentTransactionLedger $ledger, Draft $draft, string $idempotency_key): Result
    {
        $event = $ledger->eventForIdempotencyKey($idempotency_key);
        $processed_id = $this->completedPaidCallbackBookingId($event);
        if ($processed_id)
        {
            $this->deletePricingSnapshot($draft);

            return $this->successResponse($draft, $processed_id);
        }

        $status = PaymentTransactionLedger::statusValue((string) ($event['status'] ?? ''));
        $pending_claim_id = $this->finalizedPendingPaidCallbackBookingId($ledger, $draft, $event, $idempotency_key);
        if ($pending_claim_id)
        {
            $this->deletePricingSnapshot($draft);

            return $this->successResponse($draft, $pending_claim_id);
        }

        $message = $status === PaymentStatus::PENDING
            ? esc_html__('Payment callback is already being processed.', 'daytidy')
            : esc_html__('Payment callback has already been handled.', 'daytidy');

        return Result::failure($message);
    }

    /**
     * @param mixed[] $event
     */
    private function finalizedPendingPaidCallbackBookingId(
        PaymentTransactionLedger $ledger,
        Draft $draft,
        array $event,
        string $idempotency_key
    ): int
    {
        $status = PaymentTransactionLedger::statusValue((string) ($event['status'] ?? ''));
        if ($status !== PaymentStatus::PENDING) return 0;

        $booking_id = absint($event['booking_id'] ?? 0);
        if (!$booking_id) return 0;

        $payment_status = (new StateService())->status($booking_id, StateService::DIMENSION_PAYMENT);

        if (!in_array($payment_status, [
            PaymentStatus::PAID,
            PaymentStatus::REFUNDED,
            PaymentStatus::PARTIALLY_REFUNDED,
        ], true))
        {
            return 0;
        }

        $gateway_ref_id = (string) ($event['gateway_ref_id'] ?? '');
        if ($gateway_ref_id === '') return 0;

        $context = json_decode((string) ($event['context'] ?? '{}'), true);
        $context = is_array($context) ? $context : [];
        $context['current_payment_status'] = PaymentTransactionLedger::statusKey($payment_status);
        $gateway = (string) ($event['gateway'] ?? '');
        if ($gateway === '') $gateway = $this->key();
        $ref_id = (string) ($event['ref_id'] ?? '');
        if ($ref_id === '') $ref_id = $draft->getId();

        $updated_id = $ledger->updateGatewayEventClaim(
            $idempotency_key,
            $booking_id,
            $gateway,
            $gateway_ref_id,
            $ref_id,
            PaymentTransactionLedger::statusKey($payment_status),
            $context
        );

        return $updated_id > 0 ? $booking_id : 0;
    }

    private function ensurePaymentLedgerReady(PaymentTransactionLedger $ledger): bool
    {
        if ($ledger->ready()) return true;

        try
        {
            CreateTables::ensureSchema();
        }
        catch (Throwable $exception)
        {
            error_log(sprintf(
                'DayTidy payment ledger schema setup failed before paid callback: %s',
                $exception->getMessage()
            ));

            return false;
        }

        return $ledger->ready();
    }

    /**
     * @param mixed[] $event
     */
    private function recoverPaidCallbackClaim(PaymentTransactionLedger $ledger, array $event, string $idempotency_key): ?int
    {
        $status = PaymentTransactionLedger::statusValue((string) ($event['status'] ?? ''));
        if ($status !== PaymentStatus::PENDING) return null;

        $claim_id = $ledger->recoverStaleGatewayEventClaim(
            $idempotency_key,
            PaymentTransactionLedger::statusKey(PaymentStatus::PENDING),
            $this->pendingGatewayClaimTtl()
        );

        return $claim_id > 0 ? $claim_id : null;
    }

    private function pendingGatewayClaimTtl(): int
    {
        return max(1, (int) apply_filters(
            'DayTidy/F__DayTidy/Payment/PaymentGateway__pendingGatewayClaimTtl/seconds',
            PaymentTransactionLedger::PENDING_GATEWAY_CLAIM_TTL,
            $this
        ));
    }

    /**
     * @param mixed[] $pricing
     * @return int|null
     */
    private function claimGatewayLedgerEvent(
        PaymentTransactionLedger $ledger,
        int $booking_id,
        Draft $draft,
        string $gateway_ref_id,
        string $currency,
        array $pricing,
        float $payable,
        string $idempotency_key
    ): ?int
    {
        return $ledger->claimGatewayEvent(
            $idempotency_key,
            $booking_id,
            $this->key(),
            $gateway_ref_id,
            $draft->getId(),
            PaymentTransactionLedger::statusKey(PaymentStatus::PENDING),
            $this->gatewayLedgerContext($draft, $currency, [], $pricing, $payable, $idempotency_key)
        );
    }

    /**
     * @param mixed[] $context
     * @param mixed[] $pricing
     */
    private function recordGatewayLedgerEvent(
        PaymentTransactionLedger $ledger,
        int $booking_id,
        Draft $draft,
        string $gateway_ref_id,
        string $currency,
        string $payment_status,
        array $context = [],
        array $pricing = [],
        float $payable = 0.0,
        string $idempotency_key = '',
        bool $update_claim = false
    ): void
    {
        $idempotency_key = $idempotency_key ?: $ledger->gatewayIdempotencyKey($this->key(), $gateway_ref_id, 'gateway_callback_' . PaymentTransactionLedger::statusKey($payment_status));
        $context = $this->gatewayLedgerContext($draft, $currency, $context, $pricing, $payable, $idempotency_key);

        if ($update_claim && $ledger->updateGatewayEventClaim($idempotency_key, $booking_id, $this->key(), $gateway_ref_id, $draft->getId(), PaymentTransactionLedger::statusKey($payment_status), $context))
        {
            return;
        }

        $ledger->recordGatewayEvent($booking_id, $this->key(), $gateway_ref_id, $draft->getId(), PaymentTransactionLedger::statusKey($payment_status), $context);
    }

    /**
     * @param mixed[] $context
     * @param mixed[] $pricing
     * @return mixed[]
     */
    private function gatewayLedgerContext(
        Draft $draft,
        string $currency,
        array $context = [],
        array $pricing = [],
        float $payable = 0.0,
        string $idempotency_key = ''
    ): array
    {
        $currency = $currency ?: $draft->getOffering()->getCurrency();
        $payable = $payable > 0 ? $payable : (float) ($pricing['payable'] ?? 0);
        $base = [
            'source' => 'payment_callback',
            'event_type' => 'gateway_callback',
            'gateway_name' => $this->name(),
            'currency' => $currency,
            'coupon_codes' => $draft->getCoupon() ? [$draft->getCoupon()] : [],
            'pricing' => $pricing,
        ];

        if ($idempotency_key) $base['payment_idempotency_key'] = $idempotency_key;
        if ($payable > 0 || array_key_exists('payable', $pricing) || array_key_exists('total', $pricing))
        {
            $base['amount'] = $payable;
            $base['payable_amount'] = $payable;
        }

        return array_merge($base, $context);
    }

    private function pricingSnapshotKey(Draft $draft): string
    {
        return 'daytidy_payment_pricing_' . md5($this->key() . '|' . $draft->getId());
    }

    public function setBooking(Draft $booking): self
    {
        $this->booking = $booking;
        return $this;
    }

    public function getBooking(): ?Draft
    {
        return $this->booking;
    }

    public function checkoutButtonLabel(): string
    {
        if ($this->booking) return $this->booking->getOffering()->getTypeLabel('action');

        return esc_html__('Place Your Order', 'daytidy');
    }
}
