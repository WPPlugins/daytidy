<?php
namespace DayTidy\Options;

use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CapacityLocks;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Option;
use Webilia\WP\Interfaces\Option as OptionInterface;

class BookingForm extends Option implements OptionInterface
{
    private const REVISION = 'daytidy_fields_revision';

    public function merge($value): bool
    {
        return (new WriteLock())->run(function () use ($value): bool
        {
            $locks = new CapacityLocks();
            if (!$locks->acquireGlobalBookingForm()) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
            try
            {
                $current = $this->get();
                if (is_array($value['booking']['fields'] ?? null))
                    $value['booking']['fields'] = self::preserveRetiredFields(
                        $current['booking']['fields'] ?? [], $value['booking']['fields']
                    );
                unset($value[self::REVISION]);
                return $this->set($this->withRevision(array_merge(is_array($current) ? $current : [], $value)));
            }
            finally { $locks->release(); }
        });
    }

    /** @param mixed $offeringOptions */
    public static function usesGlobalFields($offeringOptions): bool
    {
        return Arr::notset_or_true($offeringOptions, 'inherit_fields_from_global_options')
            || !Arr::filled($offeringOptions, 'fields');
    }

    public function revision(bool $refresh = false): string
    {
        if ($refresh)
        {
            wp_cache_delete($this->key, 'options');
            if (isset(wp_load_alloptions()[$this->key])) wp_cache_delete('alloptions', 'options');
            if (isset(wp_cache_get('notoptions', 'options')[$this->key])) wp_cache_delete('notoptions', 'options');
        }

        $raw = parent::get();
        return hash('sha256', serialize([$raw[self::REVISION] ?? '', $raw['booking']['fields'] ?? []]));
    }

    /**
     * @param array<mixed> $value
     * @return array<mixed>
     */
    public function withRevision(array $value): array
    {
        $current = $this->get();
        if (($value['booking']['fields'] ?? []) !== ($current['booking']['fields'] ?? []))
            $value[self::REVISION] = bin2hex(random_bytes(32));
        return $value;
    }

    public function key(): string
    {
        return 'daytidy_bf';
    }

    /**
     * @return mixed
     */
    public function get()
    {
        $fields = parent::get();
        if (is_array($fields['booking']['fields']['booking'] ?? null))
            $fields['booking']['fields']['booking'] = self::withContactFields($fields['booking']['fields']['booking']);
        return $fields;
    }

    /** Use the retired definitions for historical display and reserve their IDs. */
    /**
     * @param array<mixed> $fields
     * @return array<mixed>
     */
    public static function activeFields(array $fields): array
    {
        return array_filter($fields, static fn($field): bool => is_array($field) && empty($field['retired']));
    }

    /**
     * @param array<mixed> $current
     * @param array<mixed> $incoming
     * @return array<mixed>
     */
    public static function preserveRetiredFields(array $current, array $incoming): array
    {
        foreach (['booking', 'participant'] as $group)
        {
            foreach ($current[$group] ?? [] as $id => $field)
                if (!empty($field['retired'])) $incoming[$group][$id] = $field;
        }

        return $incoming;
    }

    /** Fill the core fields without changing IDs on legacy forms. */
    /**
     * @param array<mixed> $fields
     * @return array<mixed>
     */
    public static function withContactFields(array $fields): array
    {
        $system = array_column(array_filter($fields, 'is_array'), 'system');
        $next = $fields ? max(array_map('intval', array_keys($fields))) + 1 : 0;
        $defaults = [];
        foreach (['first_name' => esc_html__('First Name', 'daytidy'), 'last_name' => esc_html__('Last Name', 'daytidy'),
            'email' => esc_html__('Email', 'daytidy')] as $key => $label)
        {
            if (in_array($key, $system, true)) continue;
            $defaults[$next++] = ['type' => $key === 'email' ? 'email' : 'text',
                'label' => $label, 'required' => 1, 'system' => $key];
        }

        return $defaults + $fields;
    }

    /**
     * @return array<string, mixed>
     */
    public function default(): array
    {
        return [
            'booking' => [
                'fields' => [
                    'booking' => [],
                    'participant' => [],
                ],
            ],
            'modules' => [
                'booking' => []
            ]
        ];
    }
}
