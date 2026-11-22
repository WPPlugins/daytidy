<?php
namespace DayTidy\Modules\Booking\Core\ManualBooking;

use DayTidy\Booking\Appointments;
use DayTidy\Booking\Draft;
use DayTidy\Booking\Id;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Entities\Offering;
use DayTidy\Forms\CustomFields;
use DateTimeZone;
use Webilia\WP\Formats\DateTime as DateTimeFormat;

class DraftBuilder
{
    /**
     * @param mixed[] $data
     */
    public function build(array $data): ?Draft
    {
        $offering_id = absint($data['offering'] ?? 0);
        if (!$offering_id) return null;

        $offering = new Offering($offering_id, Config::general());
        $method = $offering->getBookingMethod();

        $draft = (new Draft([
            'id' => $this->draftId($data),
        ]))
            ->setOffering($offering)
            ->setBookingMethod($method);

        if ($method === BookingMethods::DATE_TIME_OPTION)
        {
            $draft
                ->setDate(sanitize_text_field((string) ($data['date'] ?? '')))
                ->setTime(sanitize_text_field((string) ($data['time'] ?? '')));
        }
        else
        {
            $draft->setSessions($this->sessions($data));
            if ($method === BookingMethods::OPTION_SESSION && isset($data['option_sessions']) && is_array($data['option_sessions']))
            {
                $draft->setOptionSessions($data['option_sessions']);
            }
        }

        [$fields] = $offering->getBookingFields();
        $booking_fields = isset($fields['booking']) && is_array($fields['booking']) ? $fields['booking'] : [];
        $participant_fields = isset($fields['participant']) && is_array($fields['participant']) ? $fields['participant'] : [];

        $form = isset($data['form']) && is_array($data['form']) ? $data['form'] : [];
        $form = CustomFields::sanitizeValues($booking_fields, $form);

        $contact = $this->contact($data);
        $form['_manual_first_name'] = $contact['first_name'];
        $form['_manual_last_name'] = $contact['last_name'];
        $form['_manual_email'] = $contact['email'];

        foreach ($this->systemFieldIds($booking_fields) as $system => $field_id)
        {
            if (isset($contact[$system]) && $contact[$system] !== '')
            {
                $form[$field_id] = $contact[$system];
            }
        }

        $draft
            ->setOptions($this->options($data))
            ->setResources($this->resources($data))
            ->setForm($form)
            ->setCoupon(sanitize_text_field((string) ($data['coupon'] ?? '')));

        $draft->enableAppointments();
        if ($draft->usesAppointments())
        {
            $draft->setAppointments(is_array($data['appointments'] ?? null) ? $data['appointments'] : [])
                ->setAppointmentMode((string) ($data['appointment_mode'] ?? 'separate'));
            (new Appointments($draft))->calculate();
        }

        $draft->setParticipants($this->participants($draft, $data, $participant_fields));

        return $draft;
    }

    /**
     * @param mixed[] $data
     * @return array{first_name: string, last_name: string, email: string}
     */
    public function contact(array $data): array
    {
        $contact = isset($data['contact']) && is_array($data['contact']) ? $data['contact'] : [];

        return [
            'first_name' => sanitize_text_field((string) ($contact['first_name'] ?? '')),
            'last_name' => sanitize_text_field((string) ($contact['last_name'] ?? '')),
            'email' => sanitize_email((string) ($contact['email'] ?? '')),
        ];
    }

    /**
     * @param mixed[] $data
     */
    private function draftId(array $data): string
    {
        $id = sanitize_key((string) ($data['id'] ?? ''));

        return $id !== '' ? $id : Id::generate();
    }

    /**
     * @param mixed[] $data
     * @return string[]
     */
    private function sessions(array $data): array
    {
        $sessions = isset($data['sessions']) && is_array($data['sessions']) ? $data['sessions'] : [];
        $clean = [];

        foreach ($sessions as $session)
        {
            $session = sanitize_text_field((string) $session);
            if (!$session || !strtotime($session)) continue;

            $clean[] = $session;
        }

        return array_values(array_unique($clean));
    }

    /**
     * @param mixed[] $data
     * @return array<int, int>
     */
    private function options(array $data): array
    {
        $options = isset($data['options']) && is_array($data['options']) ? $data['options'] : [];
        $clean = [];

        foreach ($options as $option_id => $quantity)
        {
            $option_id = absint($option_id);
            $quantity = absint($quantity);
            if ($option_id <= 0 || $quantity <= 0) continue;

            $clean[$option_id] = $quantity;
        }

        return $clean;
    }

    /**
     * @param mixed[] $data
     * @return array<int, int>
     */
    private function resources(array $data): array
    {
        $resources = isset($data['resources']) && is_array($data['resources']) ? $data['resources'] : [];
        $clean = [];

        foreach ($resources as $option_id => $resource_id)
        {
            $option_id = absint($option_id);
            $resource_id = absint($resource_id);
            if ($option_id <= 0 || $resource_id <= 0) continue;

            $clean[$option_id] = $resource_id;
        }

        return $clean;
    }

    /**
     * @param Draft $draft
     * @param mixed[] $data
     * @param mixed[] $participant_fields
     * @return mixed[]
     */
    private function participants(Draft $draft, array $data, array $participant_fields): array
    {
        $participants = isset($data['participants']) && is_array($data['participants']) ? $data['participants'] : [];
        $clean = [];

        foreach ($draft->getRawParticipants() as $participant_id => $expected)
        {
            $participant = isset($participants[$participant_id]) && is_array($participants[$participant_id])
                ? $participants[$participant_id]
                : [];

            $participant = CustomFields::sanitizeValues($participant_fields, $participant) + [
                'option_id' => absint($expected['option_id'] ?? 0),
            ];

            $clean[$participant_id] = $participant;
        }

        return $clean;
    }

    /**
     * @param mixed[] $fields
     * @return array<string, string>
     */
    public function systemFieldIds(array $fields): array
    {
        $ids = [];

        foreach ($fields as $field_id => $field)
        {
            if (!is_array($field)) continue;

            $system = sanitize_key((string) ($field['system'] ?? ''));
            if (!in_array($system, ['first_name', 'last_name', 'email'], true)) continue;

            $ids[$system] = (string) $field_id;
        }

        return $ids;
    }

    public function sessionFromDateTime(string $date, string $time, Offering $offering): string
    {
        if (!$date || !$time) return '';

        $from = $offering->getTimeZone();
        $to = new DateTimeZone('UTC');

        return (new \DayTidy\DateTime($date . ' ' . $time, $from))
            ->toTimezone(DateTimeFormat::tech(), $to);
    }
}
