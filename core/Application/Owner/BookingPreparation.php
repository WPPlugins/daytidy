<?php

namespace DayTidy\Application\Owner;

use DateTimeZone;
use DayTidy\Application\BookingFields;
use DayTidy\Application\BookingSelection;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\OfferingQueries;
use DayTidy\Application\Selection;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Transaction;
use DayTidy\Data\Gateways;
use DayTidy\Modules;
use DayTidy\Modules\Booking\Core\ManualBooking\Creator;
use DayTidy\Modules\Booking\Core\ManualBooking\DraftBuilder;
use DayTidy\Modules\Booking\Core\ManualBooking\Validator;
use DayTidy\Render\Price;

/** Maps the typed owner selection onto the same draft and validator as the admin form. */
final class BookingPreparation
{
    private \DayTidy\Application\OwnerAccess $actor;
    public function __construct(\DayTidy\Application\OwnerAccess $actor) { $this->actor = $actor; }
    /**
     * @return array<mixed>
     */
    public function requirements(int $id): array
    {
        $queries = new OfferingQueries();
        $detail = $queries->detail($id, $this->actor);
        $offering = $queries->ownerOffering($this->actor, $id);
        $detail['contact_fields'] = ['first_name', 'last_name', 'email'];
        $detail['coupon_supported'] = Modules::enabled('booking/coupons');
        $detail['payment_workflows'] = [];
        foreach ($detail['gateways'] as $gateway)
            $detail['payment_workflows'][] = ['gateway' => $gateway,
                'owner_supported' => in_array($gateway, [Gateways::FREE, Gateways::ONSITE, Gateways::WIRE_TRANSFER], true),
                'payment_state' => $gateway === Gateways::FREE ? 'server_computed_zero_cost' : 'unpaid',
                'next_action' => in_array($gateway, [Gateways::FREE, Gateways::ONSITE, Gateways::WIRE_TRANSFER], true)
                    ? ['type' => 'none'] : $queries->browserHandoff($offering)];
        $detail['instructions'] = 'Ask only for missing inputs. Do not infer a customer, option, quantity, payment method or selectable resource. Preview the complete selection before creating one booking.';
        return $detail;
    }

    /**
     * @param array<mixed> $input
     * @return array<mixed>
     */
    public function prepare(array $input, string $reference = 'owner-preview'): array
    {
        $queries = new OfferingQueries();
        $offering = $queries->ownerOffering($this->actor, $input['offering_id']);
        $fields = new BookingFields($offering);
        $missing = [];
        foreach (['first_name', 'last_name', 'email'] as $field)
            if (empty($input['contact'][$field])) $missing[] = 'contact.' . $field;
        if (empty($input['items'])) $missing[] = 'items';
        if (empty($input['gateway'])) $missing[] = 'gateway';
        $result = ['valid' => false, 'code' => 'missing_fields', 'missing_fields' => $missing, 'errors' => [], 'warnings' => [],
            'requirements' => $this->requirements($offering->id()), 'customer' => $input['contact'] ?? [], 'selection' => null, 'resources' => [], 'appointments' => [],
            'pricing' => null, 'participant_rows' => [], 'notifications' => true, 'draft' => null, 'data' => null];
        if ($fields->requiresBrowser())
        {
            $result['code'] = 'browser_required';
            $result['next_action'] = $queries->browserHandoff($offering);
return $result;
        }

        if (empty($input['items']) || empty($input['gateway'])) return $result;
        $items = $input['items'];
        foreach ($items as &$item)
            $item['session_starts_at'] = Period::instant($item['session_starts_at'], $offering->getTimeZone())->format('Y-m-d\TH:i:s\Z');
        unset($item);
        $selection = new Selection($offering->id(), $input['gateway'], $items, $input['coupon'] ?? '', $input['appointment_mode'] ?? null);
        [$selected, $canonical] = (new BookingSelection())->prepare($offering, $selection, $reference);
        if ($selected->getTotalOptions() > 100) throw new ServiceError('booking_too_large');
        [$rows, $keys] = $fields->participantRows($selected);
        $result['participant_rows'] = $rows;
        $participantData = [];
        $seen = [];
        foreach ($input['participants'] ?? [] as $participant)
        {
            $key = $participant['participant_row_id'];
            if (!isset($keys[$key]) || isset($seen[$key])) throw new ServiceError('invalid_participant');
            $seen[$key] = true;
            $participantData[$keys[$key]] = $participant['fields'];
        }

        try
        {
            $fields->validateSuppliedValues('booking', $input['form'] ?? []);
            foreach ($participantData as $values) $fields->validateSuppliedValues('participant', $values);
        }
        catch (ServiceError $error) { throw new ServiceError('invalid_field'); }

        $data = ['id' => $reference, 'offering' => $offering->id(), 'contact' => $input['contact'] ?? [],
            'gateway' => $input['gateway'], 'form' => $input['form'] ?? [], 'participants' => $participantData,
            'coupon' => $input['coupon'] ?? '', 'options' => $selected->getOptions(), 'resources' => $selected->getResources(),
            'date' => $selected->getDate(), 'time' => $selected->getTime(), 'sessions' => $selected->getAllSessions(),
            'option_sessions' => $selected->getOptionSessions(), 'appointments' => $selected->getAppointments(),
            'appointment_mode' => $selected->getAppointmentMode()];
        foreach ($fields->descriptors('booking') as $field)
        {
            $system = (new DraftBuilder())->systemFieldIds(($offering->getBookingFields()[0]['booking'] ?? []));
            if ($field['required'] && !array_key_exists($field['field_id'], $data['form']) && !in_array((string) $field['field_id'], $system, true))
                $result['missing_fields'][] = 'form.' . $field['field_id'];
        }

        foreach ($rows as $row)
            foreach ($fields->descriptors('participant') as $field)
                if ($field['required'] && !array_key_exists($field['field_id'], $participantData[$keys[$row['participant_row_id']]] ?? []))
                    $result['missing_fields'][] = 'participants.' . $row['participant_row_id'] . '.' . $field['field_id'];
        if (count($result['missing_fields']) > 300)
        {
            $result['code'] = 'browser_required';
            $result['missing_fields'] = [];
            $result['errors'] = ['The required-field projection is too large. Complete this booking in the browser.'];
            $result['next_action'] = $queries->browserHandoff($offering);
            return $result;
        }

        $draft = (new DraftBuilder())->build($data);
        $validation = (new Validator())->validate($draft, $data);
        if (count($validation['errors']) > 300 || count($validation['warnings']) > 300)
        {
            $result['code'] = 'browser_required';
            $result['errors'] = ['The validation projection is too large. Complete this booking in the browser.'];
            $result['next_action'] = $queries->browserHandoff($offering);
            return $result;
        }

        $result['errors'] = $validation['errors'];
        $result['warnings'] = $validation['warnings'];
        $pricing = (new Transaction())->setPricing($draft->getPricing(false, false))->getPricing();
        $currency = $offering->getCurrency();
        $result['pricing'] = ['currency' => $currency, 'total' => Price::value((float) ($pricing['total'] ?? 0), $currency),
            'payable' => Price::value((float) ($pricing['payable'] ?? 0), $currency)];
        $result['selection'] = $canonical->toArray();
        $result['resources'] = array_map(static fn($id): int => (int) $id, $draft->getResources());
        $result['appointments'] = $draft->getAppointments();
        $result['dependencies'] = ['fields' => $fields->configurationHash(), 'pricing' => $pricing,
            'offering' => hash('sha256', serialize(get_post_meta($offering->id()))),
            'settings' => hash('sha256', serialize(\DayTidy\Config::module('booking'))),
            'allocations' => [$draft->getResources(), $draft->getAppointments()]];
        $supported = in_array($input['gateway'], [Gateways::FREE, Gateways::ONSITE, Gateways::WIRE_TRANSFER], true);
        if (!$supported) { $result['code'] = 'payment_method_unsupported';
        $result['next_action'] = $queries->browserHandoff($offering); }
        else if ($result['warnings']) $result['code'] = 'slot_unavailable';
        else if (!$result['errors'] && !$result['missing_fields']) { $result['valid'] = true;
        $result['code'] = ''; }

        $result['draft'] = $draft;
        $result['data'] = $data;
        return $result;
    }

    /**
     * @param array<mixed> $prepared
     * @return array<mixed>
     */
    public static function projection(array $prepared): array
    {
        unset($prepared['draft'], $prepared['data'], $prepared['dependencies']);
        return $prepared;
    }
}
