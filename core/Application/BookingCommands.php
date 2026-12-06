<?php

namespace DayTidy\Application;

use DateTimeImmutable;
use DayTidy\AgentAccess\GuestPayments;
use DayTidy\AgentAccess\Store;
use DayTidy\Booking\Booking;
use DayTidy\Booking\Draft;
use DayTidy\Booking\DepositPolicy;
use DayTidy\Booking\StateService;
use DayTidy\Booking\Transaction;
use DayTidy\Config;
use DayTidy\Customer;
use DayTidy\Data\Gateways;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Offering;
use DayTidy\Interfaces\PaymentGateway\Free;
use DayTidy\Interfaces\PaymentGateway\Online;
use DayTidy\Modules\Booking\Coupons\Manager as Coupons;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Render\Price;

final class BookingCommands
{
    private OfferingQueries $offerings;
    private BookingSelection $selections;

    public function __construct()
    {
        $this->offerings = new OfferingQueries();
        $this->selections = new BookingSelection();
    }

    public function quote(Selection $selection): Quote
    {
        return $this->priceQuote($selection, false);
    }

    public function guestQuote(Selection $selection): Quote
    {
        return $this->priceQuote($selection, true);
    }

    private function priceQuote(Selection $selection, bool $guest): Quote
    {
        $offering = $this->offerings->published($selection->offeringId());
        [$draft, $normalized] = $this->selections->prepare($offering, $selection);
        if ($draft->getOptionErrors() || $draft->getResourceConflictErrors())
            throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);

        try { $transaction = $this->price($draft, $selection->gateway()); }
        catch (ServiceError $error)
        {
            if ($guest && $selection->gateway() === Gateways::STRIPE && $error->reason() === ServiceError::FEATURE_UNAVAILABLE)
                throw new ServiceError('payment_method_unsupported');
            throw $error;
        }

        $deposit = $this->deposit($draft, $transaction);
        $fields = new BookingFields($offering);
        $browser = $fields->requiresBrowser() || ($fields->takesParticipants() && $draft->getTotalOptions() > 100);

        $snapshot = [
            'quote_id' => bin2hex(random_bytes(16)),
            'expires_at' => BookingSelection::timestamp(new DateTimeImmutable('+10 minutes')),
            'pricing' => $this->pricing($transaction, $deposit),
            'cancellation_policy' => $this->policy(),
            'reserves_capacity' => false,
            'participant_rows' => $browser ? [] : $fields->participantRows($draft)[0],
        ];
        if ($guest)
        {
            $gateway = $transaction->getGateway();
            $reason = null;
            if ($fields->requiresBrowser() || ($fields->takesParticipants() && $draft->getTotalOptions() > 100))
                $reason = 'form_unsupported';
            else if ($deposit) $reason = 'payment_method_unsupported';
            else if (!$gateway instanceof Free && $gateway->key() !== Gateways::ONSITE)
            {
                $payment = $gateway->key() === Gateways::STRIPE
                    ? GuestPayments::capability(new Store(), strtolower($snapshot['pricing']['currency']),
                        (int) round($transaction->getPayable() * 100))
                    : [];
                if ($payment) $snapshot['delegated_payment'] = $payment;
                else $reason = 'payment_method_unsupported';
            }

            $snapshot['timezone'] = $offering->getTimeZone()->getName();
            $snapshot['registration'] = self::guestRegistration();
            $snapshot['customer_fields'] = $fields->descriptors('booking');
            $snapshot['participant_fields'] = $fields->descriptors('participant');
            $snapshot['payment_mode'] = $gateway instanceof Free ? 'free'
                : ($gateway->key() === Gateways::ONSITE ? 'pay_on_site' : ($gateway instanceof Online ? 'online' : 'offline'));
            $snapshot['headless'] = $reason === null;
            $snapshot['next_action'] = ['type' => $reason ?? 'create_guest_booking'];
            if ($reason !== null) $snapshot['next_action']['url'] = $this->offerings->browserHandoff($offering)['url'];
        }
        else $snapshot['next_action'] = $this->offerings->browserHandoff($offering);

        return new Quote((int) get_current_blog_id(), $normalized, $snapshot, $draft->getBookingMethod());
    }

    public static function guestRegistration(): string
    {
        return empty(Config::module('booking')['registration']) ? 'none' : 'automatic';
    }

    public function guestHasSpareCapacity(Selection $selection): bool
    {
        $items = $selection->items();
        if ($selection->gateway() !== Gateways::FREE || $selection->mode() !== null || count($items) !== 1
            || $items[0]['quantity'] !== 1 || ($items[0]['seats'] ?? 0) !== 1) return false;

        $offering = $this->offerings->published($selection->offeringId());
        $option = $offering->getOptions()->get($items[0]['option_id']);
        if (!$option || $option->requiresResource()) return false;
        $items[0]['quantity'] = $items[0]['seats'] = 3;
        try
        {
            [$draft] = $this->selections->prepare($offering, new Selection($offering->id(), Gateways::FREE, $items));
            return !$draft->getOptionErrors() && !$draft->getResourceConflictErrors();
        }
        catch (ServiceError $error)
        {
            if (in_array($error->reason(), [ServiceError::INVALID_ARGUMENT, ServiceError::INVENTORY_UNAVAILABLE], true)) return false;
            throw $error;
        }
    }

    /**
     * Validate the guest quote and submitted form without reserving capacity.
     * @param array<int, mixed> $form
     * @param list<array{participant_row_id:string,fields:array<int|string,mixed>}> $participants
     */
    public function validateGuestQuote(Quote $quote, array $form, array $participants, string $email): string
    {
        if ($quote->blogId() !== (int) get_current_blog_id()) throw new ServiceError(ServiceError::FORBIDDEN);
        $snapshot = $quote->toArray();
        $this->assertFresh($snapshot);
        $selection = $quote->selection();
        $offering = $this->offerings->published($selection->offeringId());
        [$draft, $normalized] = $this->prepareCommit($offering, $selection, $snapshot['quote_id']);
        if ($draft->getOptionErrors() || $draft->getResourceConflictErrors())
            throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);
        $fields = new BookingFields($offering);
        if ($fields->requiresBrowser() || ($fields->takesParticipants() && $draft->getTotalOptions() > 100))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        $transaction = $this->price($draft, $selection->gateway(), true);
        if (!$this->supportsGuestGateway($transaction)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        if ($normalized->toArray() !== $selection->toArray()
            || $quote->method() !== $draft->getBookingMethod()
            || $fields->participantRows($draft)[0] !== $snapshot['participant_rows']
            || $this->pricing($transaction, $this->deposit($draft, $transaction)) !== $snapshot['pricing']
            || $this->policy()['version_hash'] !== $snapshot['cancellation_policy']['version_hash'])
            throw new ServiceError(ServiceError::QUOTE_STALE);
        $fields->apply($draft, $form, $participants, $email);
        return $fields->configurationHash();
    }

    /** @return array{booking_id: int, reference: string, booking_status: string, payment_status: string} */
    public function create(ClaimedBooking $operation): array
    {
        $operation->assertActive();
        $quote = $operation->quote();
        $snapshot = $quote->toArray();
        if ($quote->blogId() !== (int) get_current_blog_id()) throw new ServiceError(ServiceError::FORBIDDEN);
        $this->assertFresh($snapshot);
        $selection = $quote->selection();
        $offering = $this->offerings->published($selection->offeringId());
        $reference = $operation->draftReference();
        if (!preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $reference)) throw new ServiceError(ServiceError::INVALID_STATE);
        [$draft] = $this->prepareCommit($offering, $selection, $reference);
        $actor = $operation->attribution();
        $guest = $operation instanceof GuestBooking;
        $context = [
            'source' => 'agent', 'operation_id' => $actor['operation_id'], 'client_id' => $actor['client_id'],
            'principal_id' => $actor['principal_id'], 'user_id' => $actor['user_id'],
            'request_id' => $actor['request_id'] ?? '',
            'delegated' => $guest ? $operation->delegatedPayment() : [],
        ];
        $workflow = new Booking(Config::general());
        $id = $workflow->addClaimed(
            $draft,
            function () use ($operation, $quote, $snapshot, $selection, $draft, $guest): Transaction
            {
                $operation->assertActive();
                $this->assertFresh($snapshot);
                $offering = $this->offerings->published($selection->offeringId());
                [$current, $normalized] = $this->prepareCommit($offering, $selection, $draft->getId());
                $fields = new BookingFields($offering);
                if ($fields->requiresBrowser() || ($fields->takesParticipants() && $current->getTotalOptions() > 100))
                    throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                if ($operation instanceof DurableBookingEffects
                    && !hash_equals($operation->fieldsHash(), $fields->configurationHash()))
                    throw new ServiceError(ServiceError::QUOTE_STALE);
                $transaction = $this->price($current, $selection->gateway(), true);
                if ($this->deposit($current, $transaction) || !$this->supportsGuestGateway($transaction))
                    throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                if ($normalized->toArray() !== $selection->toArray()
                    || $quote->method() !== $current->getBookingMethod()
                    || $draft->getBookingMethod() !== $current->getBookingMethod()
                    || $fields->participantRows($current)[0] !== $snapshot['participant_rows']
                    || $this->pricing($transaction, $this->deposit($current, $transaction)) !== $snapshot['pricing']
                    || $this->policy()['version_hash'] !== $snapshot['cancellation_policy']['version_hash'])
                    throw new ServiceError(ServiceError::QUOTE_STALE);
                $draft->setOffering($offering);
                if ($guest)
                {
                    if (!$operation->contactVerified() && ($operation->registersCustomer() || !$this->guestHasSpareCapacity($selection)))
                        throw new ServiceError('verification_required');
                }
                else $this->assertCustomer($operation);
                $email = $guest ? $operation->contactEmail() : $operation->verifiedEmail();
                $fields->apply($draft, $operation->form(), $operation->participants(), $email);

                return $transaction;
            },
            $operation,
            ['verified_customer_id' => $operation->customerId()] + $context
        );

        $state = (new StateService())->state($id);

        return [
            'booking_id' => $id,
            'reference' => $reference,
            'booking_status' => $state[StateService::DIMENSION_BOOKING],
            'payment_status' => $state[StateService::DIMENSION_PAYMENT],
        ];
    }

    public function validateDelegatedTerms(Quote $quote, int $booking, string $fieldsHash): void
    {
        $snapshot = $quote->toArray();
        $this->assertFresh($snapshot);
        $selection = $quote->selection();
        $offering = $this->offerings->published($selection->offeringId());
        $reserved = new BookingEntity($booking);
        [$draft, $normalized] = $this->prepareCommit($offering, $selection, $reserved->refId(), $booking);
        $held = $reserved->getData()->setAvailabilityExcludedBookingId($booking);
        if ($draft->getOptionErrors() || $held->getResourceConflictErrors())
            throw new ServiceError(ServiceError::INVENTORY_UNAVAILABLE);

        $fields = new BookingFields($offering);
        $transaction = $this->price($draft, $selection->gateway(), true);
        if ($this->deposit($draft, $transaction) || $normalized->toArray() !== $selection->toArray() || $draft->getBookingMethod() !== $quote->method()
            || $this->pricing($transaction) !== $snapshot['pricing']
            || $this->policy()['version_hash'] !== $snapshot['cancellation_policy']['version_hash']
            || !hash_equals($fieldsHash, $fields->configurationHash()))
            throw new ServiceError(ServiceError::QUOTE_STALE);
    }

    /** @return array{0: Draft, 1: Selection} */
    private function prepareCommit(Offering $offering, Selection $selection, string $reference, int $excludedBooking = 0): array
    {
        try
        {
            return $this->selections->prepare($offering, $selection, $reference, $excludedBooking);
        }
        catch (ServiceError $error)
        {
            if ($error->reason() === ServiceError::INVALID_ARGUMENT)
                throw new ServiceError(ServiceError::QUOTE_STALE);

            throw $error;
        }
    }

    /** @param array<string, mixed> $snapshot */
    private function assertFresh(array $snapshot): void
    {
        if (TimeRange::instant($snapshot['expires_at'])->getTimestamp() <= time())
            throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        if ($snapshot['next_action']['type'] === 'browser_required')
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        if (isset($snapshot['headless']) && !$snapshot['headless'])
            throw new ServiceError($snapshot['next_action']['type']);
        if (isset($snapshot['headless']) && ($snapshot['registration'] ?? 'none') !== self::guestRegistration())
            throw new ServiceError(ServiceError::QUOTE_STALE);
    }

    private function assertCustomer(ClaimedBooking $operation): void
    {
        $email = $operation->verifiedEmail();
        $id = $operation->customerId();
        if (!is_email($email) || $id < 0) throw new ServiceError(ServiceError::FORBIDDEN);
        $wp_user = email_exists($email);
        if ($id > 0)
        {
            $customer = Customer::get($id);
            if (!$customer || (is_multisite() && $wp_user && !is_user_member_of_blog($id))
                || strcasecmp((string) ($customer->user_email ?? ''), $email) !== 0
                || ($wp_user && (int) $wp_user !== $id))
                throw new ServiceError(ServiceError::FORBIDDEN);
        }
        else if ($wp_user || !empty(Config::module('booking')['registration']))
        {
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        }
    }

    private function supportsGuestGateway(Transaction $transaction): bool
    {
        $gateway = $transaction->getGateway();
        return $gateway instanceof Free || in_array($gateway->key(), [Gateways::ONSITE, Gateways::STRIPE], true);
    }

    private function price(Draft $draft, string $key, bool $revalidate = false): Transaction
    {
        [$valid] = (new Coupons())->validateDraft($draft);
        if (!$valid) throw new ServiceError($revalidate ? ServiceError::QUOTE_STALE : ServiceError::INVALID_ARGUMENT);
        $gateway = $this->offerings->bookingGateways()[$key] ?? null;
        if (!$gateway) throw new ServiceError($revalidate ? ServiceError::QUOTE_STALE : ServiceError::FEATURE_UNAVAILABLE);

        $transaction = Transaction::forDraft($draft, $gateway);
        if (($transaction->getPayable() <= 0) !== ($key === Gateways::FREE && $gateway instanceof Free))
            throw new ServiceError($revalidate ? ServiceError::QUOTE_STALE : ServiceError::INVALID_ARGUMENT);

        return $transaction;
    }

    /** @return array<string, string> */
    private function pricing(Transaction $transaction, array $deposit = []): array
    {
        $currency = $transaction->getCurrency();
        $source = $transaction->getPricing();
        $pricing = ['currency' => $currency];
        foreach (['subtotal', 'discount', 'tax', 'fees'] as $key)
            $pricing[$key] = Price::value((float) $source[$key], $currency);
        $pricing['total'] = Price::value($transaction->getPayable(), $currency);

        if ($deposit)
        {
            $pricing['amount_due_now'] = Price::value(DepositPolicy::amount($deposit['upfront'], $currency), $currency);
            $pricing['balance_after_payment'] = Price::value(DepositPolicy::amount($deposit['total'] - $deposit['upfront'], $currency), $currency);
        }
        return $pricing;
    }

    private function deposit(Draft $draft, Transaction $transaction): array
    {
        if (!($transaction->getGateway() instanceof Online)) return [];
        $terms = DepositPolicy::quote($draft->getOffering(), $transaction->getPricing());
        if (!empty($terms['invalid'])) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        return $terms;
    }

    /** @return array{version_hash: string, summary: string, customer_cancellation_enabled: bool, cutoff_hours: int} */
    private function policy(): array
    {
        $enabled = PortalSettings::cancellationEnabled();
        $hours = PortalSettings::cancellationCutoffHours();
        return [
            'version_hash' => hash('sha256', wp_json_encode([$enabled, $hours])),
            'summary' => $enabled ? __('Customer cancellation follows the configured portal cutoff.', 'daytidy')
                : __('Online customer cancellation is disabled.', 'daytidy'),
            'customer_cancellation_enabled' => $enabled,
            'cutoff_hours' => $hours,
        ];
    }
}
