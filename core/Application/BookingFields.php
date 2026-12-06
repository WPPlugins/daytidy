<?php

namespace DayTidy\Application;

use DayTidy\Booking\Draft;
use DayTidy\Entities\Offering;
use DayTidy\Forms\CustomFields;
use DayTidy\Forms\Fields\Agreement;
use DayTidy\Forms\Fields\Checkboxes;

final class BookingFields
{
    private const TYPES = ['text', 'email', 'tel', 'number', 'select', 'radio', 'checkbox', 'checkboxes', 'agreement'];
    private const FIELD_LIMIT = 100;

    /** @var array<string, array<int|string, array<string, mixed>>> */
    private array $fields = [];
    /** @var array<string, array<int|string, array<string, mixed>>> */
    private array $descriptors = [];

    public function __construct(Offering $offering, ?Draft $booking = null)
    {
        $fields = $booking ? $booking->historicalBookingFields() : $offering->getBookingFields()[0];
        foreach (['booking', 'participant'] as $group)
        {
            $this->fields[$group] = CustomFields::normalize($fields[$group] ?? []);
            $this->descriptors[$group] = [];

            foreach ($this->fields[$group] as $id => $field)
            {
                if (!ctype_digit((string) $id) || (string) (int) $id !== (string) $id) continue;
                $type = in_array($field['type'], self::TYPES, true) ? $field['type'] : 'unsupported';
                $conditional = isset($field['condition']);
                $choices = [];
                $options = is_array($field['options'] ?? null) ? $field['options'] : [];
                foreach ($options as $value => $label)
                {
                    $choices[] = ['value' => (string) $value, 'label' => wp_html_excerpt((string) $label, 500)];
                }

                $supported = !$conditional && $type !== 'unsupported' && count($choices) <= 100;
                foreach ($choices as $choice)
                    if (!preg_match('/^.{0,500}$/usD', $choice['value'])) $supported = false;
                $descriptor = [
                    'field_id' => (int) $id,
                    'label' => wp_html_excerpt((string) ($field['label'] ?? ''), 300),
                    'type' => $type,
                    'required' => !empty($field['required']),
                    'agent_supported' => $supported,
                    'conditional' => $conditional,
                ];
                if ($supported && $choices) $descriptor['choices'] = $choices;
                $this->descriptors[$group][$id] = $descriptor;
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public function descriptors(string $group): array
    {
        return array_slice(array_values($this->descriptors[$group]), 0, self::FIELD_LIMIT);
    }

    public function configurationHash(): string
    {
        return hash('sha256', (string) wp_json_encode($this->fields));
    }

    public function requiresBrowser(): bool
    {
        foreach ($this->descriptors as $group => $fields)
        {
            if (count($this->fields[$group]) > self::FIELD_LIMIT) return true;
            foreach ($fields as $field)
                if ($field['required'] && !$field['agent_supported']) return true;
        }

        return false;
    }

    public function takesParticipants(): bool
    {
        return in_array(true, array_column($this->descriptors['participant'], 'agent_supported'), true);
    }

    /** @return array{list<array<string, int|string>>, array<string, int|string>} Descriptors and the corresponding Draft row keys. */
    public function participantRows(Draft $draft): array
    {
        if (!$this->takesParticipants() || $this->requiresBrowser() || $draft->getTotalOptions() > 100) return [[], []];

        $rows = [];
        $keys = [];
        $ordinals = [];
        foreach ($draft->getRawParticipants() as $key => $participant)
        {
            $option = (int) $participant['option_id'];
            $ordinal = $ordinals[$option] = ($ordinals[$option] ?? 0) + 1;
            $id = $draft->usesAppointments() ? 'appointment-' . str_replace('_', '-', (string) $key) : 'option-' . $option . '-' . $ordinal;
            $row = ['participant_row_id' => $id, 'option_id' => $option];
            if ($draft->usesAppointments())
            {
                $row['appointment_id'] = (string) $key;
                $row['selection_index'] = count($rows);
            }

            $rows[] = $row;
            $keys[$id] = $key;
        }

        return [$rows, $keys];
    }

    /**
     * @param array<int|string, mixed> $form
     * @param array<int, array{participant_row_id: string, fields: array<int|string, mixed>}> $participants
     */
    public function apply(Draft $draft, array $form, array $participants, string $email): void
    {
        if ($this->requiresBrowser() || ($this->takesParticipants() && $draft->getTotalOptions() > 100))
            throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        if (!is_email($email)) throw new ServiceError(ServiceError::FORBIDDEN);

        $has_system_email = false;
        foreach ($this->fields['booking'] as $id => $field)
        {
            if (($field['system'] ?? '') !== 'email') continue;
            $has_system_email = true;
            if (array_key_exists($id, $form) && (!is_string($form[$id]) || strcasecmp(sanitize_email($form[$id]), $email) !== 0))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $form[$id] = $email;
        }

        [, $keys] = $this->participantRows($draft);
        $expected = $keys ? $draft->getRawParticipants() : [];
        $mapped = [];
        foreach ($participants as $row)
        {
            if (!is_array($row) || array_diff(array_keys($row), ['participant_row_id', 'fields']))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $id = $row['participant_row_id'] ?? '';
            if (!is_string($id) || !isset($keys[$id]) || !is_array($row['fields'] ?? null))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $key = $keys[$id];
            if (isset($mapped[$key])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            $mapped[$key] = $expected[$key] + $this->values('participant', $row['fields']);
        }

        if (count($mapped) !== count($keys)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        $values = $this->values('booking', $form);
        if (!$has_system_email) $values['_manual_email'] = $email;
        $draft->setForm($values);
        $draft->setParticipants(array_replace($expected, $mapped));
    }

    /**
     * @param array<int|string, mixed> $values
     * @return array<int|string, mixed>
     */
    public function validateSuppliedValues(string $group, array $values): array
    {
        if (!isset($this->descriptors[$group])) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        if (count($values) > self::FIELD_LIMIT) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        foreach ($values as $id => $value)
        {
            $field = $this->descriptors[$group][$id] ?? [];
            if (empty($field['agent_supported']) || !$this->validValue($field, $value))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }

        return $values;
    }

    /**
     * @param array<int|string, mixed> $values
     * @return array<int|string, mixed>
     */
    private function values(string $group, array $values): array
    {
        $this->validateSuppliedValues($group, $values);
        foreach ($values as $id => $value)
            if (is_bool($value)) $values[$id] = $value ? '1' : '0';
        $values = CustomFields::sanitizeValues($this->fields[$group], $values);
        if (CustomFields::validateValues($this->fields[$group], $values))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

        return $values;
    }

    /**
     * @param array<string, mixed> $field
     * @param mixed $value
     */
    private function validValue(array $field, $value): bool
    {
        $type = $field['type'];
        if ($type === 'number') return is_int($value) && $value >= -9007199254740991 && $value <= 9007199254740991;
        if ($type === Agreement::TYPE) return is_bool($value) || $value === '0' || $value === '1';
        $choices = array_column($field['choices'] ?? [], 'value');
        if ($type === Checkboxes::TYPE || $type === 'checkboxes')
        {
            if (!is_array($value) || count($value) > 100 || array_values($value) !== $value) return false;
            foreach ($value as $choice)
                if (!is_string($choice) || !in_array($choice, $choices, true)) return false;

            return count(array_unique($value)) === count($value);
        }

        if (!is_string($value) || strlen($value) > 4000) return false;
        if ($type === 'email') return (bool) is_email($value);
        if ($type === 'select' || $type === 'radio') return in_array($value, $choices, true);

        return true;
    }
}
