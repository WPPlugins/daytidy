<?php
namespace DayTidy\Modules\Booking\Core\ManualBooking;

use DayTidy\Booking\Appointments;
use DayTidy\Booking\Draft;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\Gateways;
use DayTidy\Data\ResourceScopes;
use DayTidy\Entities\Offering;
use DayTidy\Forms\CustomFields;
use DayTidy\Modules\Booking\Coupons\Manager as CouponManager;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Payment\Gateway as PaymentGateway;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use DayTidy\Sessions\Session;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\Formats\DateTime as DateTimeFormat;

class Validator
{
    /**
     * @param mixed[] $data
     * @return array{errors: string[], warnings: string[]}
     */
    public function validate(?Draft $draft, array $data): array
    {
        $errors = [];
        $warnings = [];

        if (!$draft)
        {
            return [
                'errors' => [esc_html__('Please select an offering.', 'daytidy')],
                'warnings' => [],
            ];
        }

        $offering = $draft->getOffering();
        $method = $draft->getBookingMethod();

        if ($draft->usesAppointments())
        {
            $errors = array_merge($errors, (new Appointments($draft))->errors());
        }
        else if ($method === BookingMethods::DATE_TIME_OPTION)
        {
            if (!$draft->getDate()) $errors[] = esc_html__('Please select a booking date.', 'daytidy');
            if (!$draft->getTime()) $errors[] = esc_html__('Please select a booking time.', 'daytidy');
            if ($draft->getDate() && $draft->getTime() && !$this->dateTimeOptionSlotExists($draft))
            {
                $errors[] = esc_html__('Please select a valid booking date and time.', 'daytidy');
            }
        }
        else if (!count($draft->getAllSessions()))
        {
            $errors[] = esc_html__('Please select at least one session.', 'daytidy');
        }
        else if (!$this->selectedSessionsExist($draft))
        {
            $errors[] = esc_html__('Please select valid booking sessions.', 'daytidy');
        }

        if ($method === BookingMethods::OPTION_SESSION && count($draft->getAllSessions()))
        {
            $errors = array_merge($errors, $this->optionSessionErrors($draft));
        }

        $allow_conflicts = !empty($data['allow_conflicts']);
        $preserve_resource_assignments = $this->hasExplicitResources($data);
        if ($allow_conflicts || $preserve_resource_assignments)
        {
            $draft->lockResourceAssignments(false);
        }

        if ($allow_conflicts && !$draft->usesAppointments())
        {
            $errors = array_merge($errors, $this->overrideResourceErrors($draft));
        }

        $errors = array_merge($errors, $allow_conflicts && !$draft->usesAppointments() ? $this->structuralOptionErrors($draft, $data) : $draft->getOptionErrors());

        foreach ($draft->getOptions() as $option_id => $quantity)
        {
            $option = OfferingOption::getById($offering, (int) $option_id);
            if (!$option) continue;

            if ($draft->usesAppointments()) continue;
            $option->setSessions($draft->sessionsForOption((int) $option_id));
            if ($option->isUnavailable((int) $quantity))
            {
                $warnings[] = wp_strip_all_tags($option->getUnavailableMessage((int) $quantity));
            }
        }

        foreach ($draft->getResourceConflictErrors() as $warning)
        {
            $warnings[] = wp_strip_all_tags($warning);
        }

        [$fields] = $offering->getBookingFields();
        $booking_fields = isset($fields['booking']) && is_array($fields['booking']) ? $fields['booking'] : [];
        $participant_fields = isset($fields['participant']) && is_array($fields['participant']) ? $fields['participant'] : [];

        foreach (CustomFields::validateValues($booking_fields, $draft->getForm()) as $error)
        {
            $errors[] = wp_strip_all_tags((string) ($error['message'] ?? ''));
        }

        foreach ($draft->getParticipantRows() as $participant)
        {
            if (!is_array($participant)) continue;

            foreach (CustomFields::validateValues($participant_fields, $participant) as $error)
            {
                $errors[] = wp_strip_all_tags((string) ($error['message'] ?? ''));
            }
        }

        $contact = (new DraftBuilder())->contact($data);
        if ($contact['first_name'] === '') $errors[] = esc_html__('Please fill first name field.', 'daytidy');
        if ($contact['last_name'] === '') $errors[] = esc_html__('Please fill last name field.', 'daytidy');
        if (!is_email($contact['email'])) $errors[] = esc_html__('Please enter a valid customer email address.', 'daytidy');

        [$coupon_valid, $coupon_message] = (new CouponManager())->validateDraft($draft);
        if (!$coupon_valid) $errors[] = $coupon_message;

        $gateway_key = sanitize_key((string) ($data['gateway'] ?? ''));
        if (!$this->gatewayIsAvailable($gateway_key, $draft))
        {
            $errors[] = esc_html__('Please select a valid payment gateway.', 'daytidy');
        }

        if (count($warnings) && !empty($data['allow_conflicts']) && trim((string) ($data['override_reason'] ?? '')) === '')
        {
            $errors[] = esc_html__('Please enter a reason for overriding booking conflicts.', 'daytidy');
        }

        return [
            'errors' => array_values(array_filter(array_unique($errors))),
            'warnings' => array_values(array_filter(array_unique($warnings))),
        ];
    }

    /**
     * @param mixed[] $data
     * @return string[]
     */
    private function structuralOptionErrors(Draft $draft, array $data): array
    {
        $errors = [];
        $offering = $draft->getOffering();
        $invalid_option_ids = [];

        foreach ($this->selectedOptions($data) as $option_id => $quantity)
        {
            if ($offering->getOptions()->get($option_id)) continue;

            $invalid_option_ids[] = $option_id;
        }

        if (count($invalid_option_ids))
        {
            $errors[] = esc_html__('One or more selected options are no longer available. Please refresh the page and choose again.', 'daytidy');
        }

        if ($draft->getTotalOptions() <= 0 && !count($invalid_option_ids))
        {
            $errors[] = sprintf(
                // translators: Placeholder values.
                esc_html__('Please select at least one %s for booking.', 'daytidy'),
                strtolower(wp_strip_all_tags($offering->getTypeLabel('option')))
            );
        }

        foreach ($draft->getOptions() as $option_id => $quantity)
        {
            $option = OfferingOption::getById($offering, $option_id);
            if (!$option) continue;

            if ($quantity < $option->minAllowed())
            {
                // translators: Placeholder values.
                $errors[] = sprintf(esc_html__('You should book at least %1$d %2$s options.', 'daytidy'), $option->minAllowed(), $option->title());
            }

            if ($option->hasMaxToBuy() && $quantity > $option->maxToBuy())
            {
                // translators: Placeholder values.
                $errors[] = sprintf(esc_html__('You can book only %1$d %2$s options.', 'daytidy'), $option->maxToBuy(), $option->title());
            }
        }

        return $errors;
    }

    /**
     * @return string[]
     */
    private function overrideResourceErrors(Draft $draft): array
    {
        $errors = [];
        $repository = new ResourcesRepository();

        foreach ($draft->getResourceRequirements() as $requirement)
        {
            $option = $requirement['option'] ?? null;
            if (!$option instanceof OfferingOption) continue;

            $resource_id = absint($requirement['selected'] ?? 0);
            if ($resource_id <= 0)
            {
                $errors[] = sprintf(
                    // translators: Placeholder values.
                    esc_html__('Please select a resource for %s before overriding booking conflicts.', 'daytidy'),
                    $option->title()
                );

                continue;
            }

            if ($this->resourceIsEligible($draft, $option, $resource_id, $repository)) continue;

            $errors[] = sprintf(
                // translators: Placeholder values.
                esc_html__('Please select an eligible resource for %s before overriding booking conflicts.', 'daytidy'),
                $option->title()
            );
        }

        return $errors;
    }

    private function resourceIsEligible(
        Draft $draft,
        OfferingOption $option,
        int $resource_id,
        ResourcesRepository $repository
    ): bool
    {
        $resource = $repository->resource($resource_id);
        if (!$resource instanceof Resource || !$resource->active()) return false;

        $eligible_ids = $option->eligibleResourceIds();
        if (count($eligible_ids) && !in_array($resource_id, $eligible_ids, true)) return false;

        if ($resource->scope() === ResourceScopes::GLOBAL) return true;
        if ($resource->scope() === ResourceScopes::OFFERING && $resource->offeringId() === $draft->getOffering()->id()) return true;

        return false;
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

    /**
     * @param mixed[] $data
     * @return array<int, int>
     */
    private function selectedOptions(array $data): array
    {
        $options = isset($data['options']) && is_array($data['options']) ? $data['options'] : [];
        $selected = [];

        foreach ($options as $option_id => $quantity)
        {
            $option_id = absint($option_id);
            $quantity = absint($quantity);
            if ($option_id <= 0 || $quantity <= 0) continue;

            $selected[$option_id] = $quantity;
        }

        return $selected;
    }

    public function gatewayIsAvailable(string $gateway_key, Draft $draft): bool
    {
        $pricing = $draft->hasOptions() && $draft->hasSessions() ? $draft->getPricing(false, false) : [];
        $is_free_booking = empty($pricing) || (float) ($pricing['payable'] ?? 0) <= 0;

        if ($is_free_booking) return $gateway_key === Gateways::FREE;
        if (!in_array($gateway_key, [Gateways::ONSITE, Gateways::WIRE_TRANSFER, Gateways::WOO_CART], true)) return false;

        $gateway = PaymentGateway::get($gateway_key);
        if (!$gateway) return false;

        return $gateway->enabled();
    }

    private function dateTimeOptionSlotExists(Draft $draft): bool
    {
        $offering = $draft->getOffering();
        $timezone = $offering->getTimeZone();
        $utc = new DateTimeZone('UTC');

        try
        {
            $selected = new DateTime($draft->getDate() . ' ' . $draft->getTime(), $timezone);
            if ($selected->format('Y-m-d') !== $draft->getDate()) return false;

            $date = new DateTime($draft->getDate(), $timezone);
        }
        catch (Exception $e)
        {
            return false;
        }

        $selected_utc = $selected->setTimezone($utc)->format(DateTimeFormat::tech());
        $now = new DateTime('now', $utc);

        foreach ($offering->getDateSessions($date, false) as $session)
        {
            if (!($session instanceof Session)) continue;
            if ($this->sessionHasEnded($session, $now, $utc)) continue;
            if ($session->startDateTime(DateTimeFormat::tech(), $utc) === $selected_utc) return true;
        }

        return false;
    }

    private function selectedSessionsExist(Draft $draft): bool
    {
        $valid_sessions = array_flip($this->validSessionTimestamps($draft->getOffering()));
        if (!count($valid_sessions)) return false;

        foreach ($draft->getAllSessions() as $session)
        {
            if (!is_scalar($session) || !isset($valid_sessions[(string) $session])) return false;
        }

        return true;
    }

    /**
     * @return string[]
     */
    private function optionSessionErrors(Draft $draft): array
    {
        $errors = [];
        $time_label = strtolower(wp_strip_all_tags($draft->getOffering()->getTypeLabel('time')));

        foreach ($draft->getOptions() as $option_id => $quantity)
        {
            if (absint($quantity) <= 0 || count($draft->sessionsForOption((int) $option_id))) continue;

            $option = $draft->getOffering()->getOptions()->get((int) $option_id);
            $option_title = $option ? $option->title() : $draft->getOffering()->getTypeLabel('option');
            $errors[] = sprintf(
                // translators: Placeholder values.
                esc_html__('Please select at least one %1$s for %2$s.', 'daytidy'),
                esc_html($time_label),
                wp_strip_all_tags($option_title)
            );
        }

        return $errors;
    }

    /**
     * @return string[]
     */
    private function validSessionTimestamps(Offering $offering): array
    {
        $utc = new DateTimeZone('UTC');

        try
        {
            $sessions = $offering->sessions()->ongoingOrUpcoming(new DateTime('now', $utc), 10000);
        }
        catch (Exception $e)
        {
            return [];
        }

        $timestamps = [];

        foreach ($sessions as $session)
        {
            $timestamps[] = $session->startDateTime(DateTimeFormat::tech(), $utc);
        }

        return array_values(array_unique($timestamps));
    }

    private function sessionHasEnded(Session $session, DateTime $now, DateTimeZone $utc): bool
    {
        try
        {
            $end = new DateTime($session->endDateTime(DateTimeFormat::tech(), $utc), $utc);
        }
        catch (Exception $e)
        {
            return true;
        }

        return $end <= $now;
    }
}
