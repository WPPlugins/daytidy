<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Entities\Offering;
use DayTidy\Forms\CustomFields;
use DayTidy\Modules\Booking\Offering\Handlers\Options;
use DayTidy\Options\BookingForm;

final class SetupForms
{
    public const TYPES = ['text', 'email', 'tel', 'number', 'select', 'radio', 'checkbox', 'agreement'];
    private const GROUPS = ['booking', 'participant'];

    /**
     * @return array<mixed>
     */
    public function read(?int $id): array
    {
        [$groups, $booking] = $this->configuration($id);
        $fields = [];
        foreach (self::GROUPS as $group)
        {
            $fields[$group] = $this->describe(CustomFields::normalize($groups[$group] ?? []));
        }

        $settings = Config::module('booking');
        return ['offering_id' => $id, 'inherited' => $id !== null && !empty($booking['inherit_fields_from_global_options'] ?? 1),
            'fields' => $fields, 'supported_types' => self::TYPES,
            'registration' => !empty($settings['registration']), 'registration_mode' => $settings['userpass'] ?? 'auto', 'registration_fields_editable' => false];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function inspect(?int $id, array $values): array
    {
        Input::object($values, ['inherit', 'booking', 'participant'], 'values');
        if (!$values || ($id === null && array_key_exists('inherit', $values))) Input::invalid('values');
        [$groups, $booking] = $this->configuration($id);
        $before = $this->read($id);
        $inherit = array_key_exists('inherit', $values) ? Input::boolean($values['inherit'], 'inherit') : $before['inherited'];
        $writesFields = (bool) array_intersect(self::GROUPS, array_keys($values));
        if ($inherit && $writesFields) Input::invalid('inherit');
        foreach (self::GROUPS as $group)
            if (array_key_exists($group, $values))
                $groups[$group] = $this->patchGroup($groups[$group] ?? [], $values[$group], $group);

        $after = $before;
        $after['inherited'] = $inherit;
        if ($inherit) $after['fields'] = $this->read(null)['fields'];
        else
        {
            foreach (self::GROUPS as $group)
                if ($before['inherited'] || isset($values[$group]))
                    $after['fields'][$group] = $this->describe(CustomFields::normalize($groups[$group] ?? []));
        }

        $revision = hash('sha256', serialize([$groups, $booking, $before, $this->configuration($id)]));
        return compact('id', 'before', 'after', 'groups', 'booking', 'inherit', 'revision');
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(array $plan): array
    {
        $id = $plan['id'];
        if ($id !== null)
        {
            $booking = $plan['booking'];
            $booking['inherit_fields_from_global_options'] = (int) $plan['inherit'];
            if (!$plan['inherit']) $booking['fields'] = $plan['groups'];
            $entity = new Offering($id, Config::general());
            $handler = new Options();
            $expected = $handler->forSave($entity, ['booking' => $booking]);
            $handler->save($entity, ['booking' => $booking]);
            if ($entity->meta_get('daytidy_booking', []) !== $expected)
                throw new ServiceError('configuration_conflict');
            EditorRevision::advanceOffering($id);
        }
        else
        {
            $option = new BookingForm();
            $raw = $option->get();
            $raw['booking']['fields'] = $plan['groups'];
            $raw = $option->withRevision($raw);
            $option->set($raw);
            if ($option->get() !== $raw) throw new ServiceError('configuration_conflict');
        }

        return $this->read($id);
    }

    /**
     * @return array<mixed>
     */
    private function configuration(?int $id): array
    {
        if ($id !== null)
        {
            [$groups, $booking] = (new Offering($id, Config::general()))->getBookingFields(true);
        }
        else
        {
            $raw = (new BookingForm())->get();
            $groups = $raw['booking']['fields'] ?? [];
            $booking = [];
        }

        if (!is_array($groups) || !is_array($booking)) throw new ServiceError('invalid_state');
        foreach (self::GROUPS as $group)
            if (isset($groups[$group]) && !is_array($groups[$group])) throw new ServiceError('invalid_state');
        $groups['booking'] = BookingForm::withContactFields($groups['booking'] ?? []);
        return [$groups, $booking];
    }

    /**
     * @param array<mixed> $current
     * @param mixed $input
     * @return array<mixed>
     */
    private function patchGroup(array $current, $input, string $group): array
    {
        $input = Input::object($input, ['fields', 'order', 'retire'], $group);
        if (!$input) Input::invalid($group);
        $fields = CustomFields::normalize($current);
        $seen = [];
        foreach (Input::list($input['fields'] ?? [], "$group.fields", 50) as $entry)
        {
            $entry = Input::object($entry, ['id', 'type', 'label', 'required', 'choices', 'condition'], "$group.fields");
            $id = $entry['id'] ?? null;
            if ($id !== null)
            {
                $id = Input::integer($id, "$group.field_id");
                if (isset($seen[$id]) || !isset($fields[$id]) || !$this->editable($fields[$id])) Input::invalid("$group.field_id");
                $field = $fields[$id];
            }
            else
            {
                $id = $fields ? max(array_map('intval', array_keys($fields))) + 1 : 0;
                $field = ['type' => Input::choice($entry['type'] ?? null, self::TYPES, "$group.type"),
                    'label' => Input::name($entry['label'] ?? null, "$group.label"), 'required' => 0];
            }

            $seen[$id] = true;
            if (isset($entry['type']) && $entry['type'] !== $field['type']) Input::invalid("$group.type");
            if (array_key_exists('label', $entry)) $field['label'] = Input::name($entry['label'], "$group.label");
            if (array_key_exists('required', $entry))
            {
                $required = Input::boolean($entry['required'], "$group.required");
                if (!$required && !empty($field['system'])) Input::invalid("$group.required");
                $field['required'] = (int) $required;
            }

            if (array_key_exists('choices', $entry))
            {
                if (!in_array($field['type'], CustomFields::optionTypes(), true)) Input::invalid("$group.choices");
                $choices = [];
                foreach (Input::list($entry['choices'], "$group.choices", 50) as $choice)
                {
                    $choice = Input::object($choice, ['value', 'label'], "$group.choice");
                    $value = Input::name($choice['value'] ?? null, "$group.choice.value");
                    if (array_key_exists($value, $choices)) Input::invalid("$group.choices");
                    $choices[$value] = Input::name($choice['label'] ?? null, "$group.choice.label");
                }

                if (!$choices || array_diff_key($field['options'] ?? [], $choices)) Input::invalid("$group.choices");
                $field['options'] = $choices;
            }

            if (array_key_exists('condition', $entry))
            {
                if (!empty($field['system'])) Input::invalid("$group.condition");
                if ($entry['condition'] === null) unset($field['condition']);
                else
                {
                    $condition = Input::object($entry['condition'], ['field', 'value'], "$group.condition");
                    $field['condition'] = ['field' => (string) Input::integer($condition['field'] ?? null, "$group.condition.field"),
                        'value' => Input::name($condition['value'] ?? null, "$group.condition.value")];
                }
            }

            if (in_array($field['type'], CustomFields::optionTypes(), true) && empty($field['options'])) Input::invalid("$group.choices");
            $fields[$id] = $field;
        }

        foreach (Input::list($input['retire'] ?? [], "$group.retire", 50) as $id)
        {
            $id = Input::integer($id, "$group.retire");
            if (isset($seen[$id]) || !isset($fields[$id]) || !empty($fields[$id]['system']) || !$this->editable($fields[$id]) || !empty($fields[$id]['condition']))
                Input::invalid("$group.retire");
            $fields[$id]['retired'] = true;
        }

        $active = BookingForm::activeFields($fields);
        if (array_key_exists('order', $input))
        {
            $ordered = [];
            foreach (Input::list($input['order'], "$group.order", 100) as $id)
            {
                $id = Input::integer($id, "$group.order");
                if (isset($ordered[$id]) || !isset($active[$id])) Input::invalid("$group.order");
                $ordered[$id] = $active[$id];
            }

            if (count($ordered) !== count($active)) Input::invalid("$group.order");
            $fields = $ordered + array_diff_key($fields, $active);
        }

        if (CustomFields::configurationErrors($active)) Input::invalid("$group.fields");
        return CustomFields::normalize($fields);
    }

    /**
     * @param array<mixed> $field
     */
    private function editable(array $field): bool
    {
        return in_array($field['type'], self::TYPES, true) && empty($field['retired']);
    }

    /**
     * @param array<mixed> $fields
     * @return list<array<string, mixed>>
     */
    private function describe(array $fields): array
    {
        $items = [];
        foreach ($fields as $id => $field)
        {
            $choices = [];
            foreach ($field['options'] ?? [] as $value => $label) $choices[] = ['value' => (string) $value, 'label' => (string) $label];
            $items[] = ['id' => (int) $id, 'type' => $field['type'], 'label' => (string) ($field['label'] ?? ''),
                'required' => !empty($field['required']), 'system' => $field['system'] ?? null,
                'editable' => $this->editable($field), 'retired' => !empty($field['retired']), 'choices' => $choices,
                'condition' => empty($field['condition']) ? null : ['field' => (int) $field['condition']['field'],
                    'value' => (string) $field['condition']['value']]];
        }

        return $items;
    }
}
