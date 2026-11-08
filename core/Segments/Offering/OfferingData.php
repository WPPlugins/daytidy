<?php
namespace DayTidy\Segments\Offering;

use DayTidy\Config;
use DayTidy\Forms\CustomFields;
use DayTidy\Forms\Fields\Agreement;
use DayTidy\Forms\Fields\Checkboxes;
use DayTidy\Forms\Fields\Email;
use DayTidy\Forms\Fields\Radio;
use DayTidy\Forms\Fields\Select;
use DayTidy\Forms\Fields\Separator;
use DayTidy\Forms\Fields\Textarea;
use DayTidy\Forms\Fields\Url;
use DayTidy\Interfaces\Segment as SegmentInterface;
use DayTidy\Modules\Offering\Core\Module as OfferingModule;
use DayTidy\Segments\Offering as OfferingSegment;

class OfferingData extends OfferingSegment implements SegmentInterface
{
    const SHORTCODE = 'daytidy-seg-offering-data';

    public function init(): void
    {
        // Shortcode
        $this->registerShortcode();
    }

    public function output(array $args = []): string
    {
        if (!$this->hasOffering()) return '';

        $fields = $this->fields();
        if (!count($fields)) return '';

        $values = get_post_meta($this->entity->id(), OfferingModule::OFFERING_FIELDS_META, true);
        if (!is_array($values)) $values = [];

        $values = CustomFields::pruneValues($fields, $values);
        $items = $this->items($fields, $values);

        if (!$this->hasFieldItems($items)) return '';

        return $this->render('segments.offering.offering-data', [
            'items' => $items,
            'offering' => $this->offering(),
        ]);
    }

    /**
     * @return mixed[]
     */
    private function fields(): array
    {
        $config = Config::module('offering/core');
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : [];

        return CustomFields::normalize($fields);
    }

    /**
     * @param mixed[] $fields
     * @param mixed[] $values
     * @return mixed[]
     */
    private function items(array $fields, array $values): array
    {
        $items = [];

        foreach ($fields as $field_id => $field)
        {
            if (!is_numeric($field_id) || !is_array($field)) continue;

            $type = sanitize_key((string) ($field['type'] ?? 'text'));

            if ($type === Separator::TYPE)
            {
                $label = trim((string) ($field['label'] ?? ''));
                if ($label === '') continue;

                $items[] = [
                    'type' => $type,
                    'label' => $label,
                    'value' => '',
                    'value_type' => 'separator',
                    'is_separator' => true,
                ];

                continue;
            }

            $label = $this->label($field, (string) $field_id);

            if (!array_key_exists($field_id, $values)) continue;

            $value = $this->displayValue($field, $values[$field_id]);
            if ($this->isDisplayEmpty($value)) continue;

            $items[] = [
                'type' => $type,
                'label' => $label,
                'value' => $value,
                'value_type' => $this->valueType($type, $value),
                'is_separator' => false,
            ];
        }

        return $this->removeOrphanSeparators($items);
    }

    /**
     * @param mixed[] $field
     * @param mixed $value
     * @return mixed
     */
    private function displayValue(array $field, $value)
    {
        $type = sanitize_key((string) ($field['type'] ?? 'text'));

        if ($type === Agreement::TYPE)
        {
            return (string) $value === '1'
                ? esc_html__('Yes', 'daytidy')
                : esc_html__('No', 'daytidy');
        }

        if ($type === Checkboxes::TYPE && is_array($value))
        {
            return $this->filledValues(array_map(function($item) use ($field)
            {
                return $this->optionLabel($field, (string) $item);
            }, $value));
        }

        if (in_array($type, [Select::TYPE, Radio::TYPE], true))
        {
            return $this->optionLabel($field, (string) $value);
        }

        if (is_array($value))
        {
            return $this->filledValues(array_map('strval', $value));
        }

        return trim((string) $value);
    }

    /**
     * @param mixed[] $field
     */
    private function optionLabel(array $field, string $value): string
    {
        $options = isset($field['options']) && is_array($field['options']) ? $field['options'] : [];

        return isset($options[$value]) ? (string) $options[$value] : $value;
    }

    /**
     * @param mixed[] $field
     */
    private function label(array $field, string $field_id): string
    {
        if (sanitize_key((string) ($field['type'] ?? 'text')) === Agreement::TYPE)
        {
            return Agreement::resolvedLabel($field, false);
        }

        $label = trim((string) ($field['label'] ?? ''));

        // translators: Placeholder values.
        return $label !== '' ? $label : sprintf(esc_html__('Field %s', 'daytidy'), $field_id);
    }

    /**
     * @param mixed $value
     */
    private function isDisplayEmpty($value): bool
    {
        if (is_array($value)) return !count($value);

        return trim((string) $value) === '';
    }

    /**
     * @param string[] $values
     * @return string[]
     */
    private function filledValues(array $values): array
    {
        return array_values(array_filter($values, function(string $value)
        {
            return trim($value) !== '';
        }));
    }

    /**
     * @param mixed $value
     */
    private function valueType(string $type, $value): string
    {
        if (is_array($value)) return 'list';
        if ($type === Email::TYPE) return 'email';
        if ($type === Url::TYPE) return 'url';
        if ($type === Textarea::TYPE) return 'multiline';

        return 'text';
    }

    /**
     * @param mixed[] $items
     * @return mixed[]
     */
    private function removeOrphanSeparators(array $items): array
    {
        $clean = [];
        $pending_separator = null;

        foreach ($items as $item)
        {
            if (!empty($item['is_separator']))
            {
                $pending_separator = $item;
                continue;
            }

            if ($pending_separator)
            {
                $clean[] = $pending_separator;
                $pending_separator = null;
            }

            $clean[] = $item;
        }

        return $clean;
    }

    /**
     * @param mixed[] $items
     */
    private function hasFieldItems(array $items): bool
    {
        foreach ($items as $item)
        {
            if (empty($item['is_separator'])) return true;
        }

        return false;
    }
}
