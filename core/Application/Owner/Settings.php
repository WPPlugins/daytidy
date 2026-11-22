<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Input;
use DayTidy\Application\ConfigurationAccess;
use DayTidy\Application\ConfigurationQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Db;
use DayTidy\Modules;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Options\General;

final class Settings
{
    private ConfigurationAccess $actor;
    public function __construct(ConfigurationAccess $actor) { $this->actor = $actor; }
    /** @return array<mixed> */
    public function read(): array { return (new ConfigurationQueries())->ownerSettings($this->actor); }
    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function inspect(array $values): array
    {
        if (!Modules::enabled('booking/core')) throw new ServiceError('module_required', 'booking/core');
        Input::object($values, ['cancellation_enabled', 'cancellation_cutoff_hours', 'auto_confirm'], 'values');
        if (!$values) Input::invalid('values');
        $patch = [];
        if (array_key_exists('cancellation_enabled', $values)) $patch[PortalSettings::CANCELLATION_ENABLED] = (int) Input::boolean($values['cancellation_enabled'], 'cancellation_enabled');
        if (array_key_exists('cancellation_cutoff_hours', $values)) $patch[PortalSettings::CANCELLATION_CUTOFF_HOURS] = Input::integer($values['cancellation_cutoff_hours'], 'cancellation_cutoff_hours', 1, 87600);
        if (array_key_exists('auto_confirm', $values)) $patch['auto_confirm'] = Input::choice($values['auto_confirm'], ['off', 'paid', 'free', 'all'], 'auto_confirm');
        $raw = (new General())->get();
        if (!is_array($raw) || (isset($raw['modules']) && !is_array($raw['modules']))
            || (isset($raw['modules']['booking']) && !is_array($raw['modules']['booking']))) throw new ServiceError('invalid_state');
        return ['before' => $this->read(), 'after' => $values, 'patch' => $patch,
            'revision' => hash('sha256', serialize($raw)),
            'effects' => ['cancellation_policy_applies_to_existing_bookings' => count(array_intersect(array_keys($values), ['cancellation_enabled', 'cancellation_cutoff_hours'])) > 0,
                'existing_booking_statuses_changed' => false, 'automatic_refunds' => false]];
    }
    /** Called within the shared configuration lock and business transaction. */
    public function lock(Db $db): void
    {
        $query = $db->prepare('SELECT option_id FROM #__options WHERE option_name=%s FOR UPDATE', 'daytidy_settings');
        $count = $db->query($query);
        if ($count === 0)
        {
            // The canonical default is an empty array even before the first browser save.
            // WordPress's unique option key prevents overwriting a concurrent first save.
            add_option('daytidy_settings', [], '', false);
            $count = $db->query($query);
        }

        if ($count !== 1) throw new ServiceError('invalid_state');
        wp_cache_delete('daytidy_settings', 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(array $plan): array
    {
        $this->actor->assertConfigurationRead();
        if (!$this->actor->settingsAllowed()) throw new ServiceError('permission_denied');
        $option = new General();
        $raw = $option->get();
        if (!hash_equals($plan['revision'], hash('sha256', serialize($raw)))) throw new ServiceError('stale_preview');
        $booking = array_replace($raw['modules']['booking'] ?? [], $plan['patch']);
        $option->merge(['modules' => ['booking' => $booking]]);
        $stored = $option->get();
        $expected = $raw;
        $expected['modules']['booking'] = $booking;
        if ($stored !== $expected) throw new ServiceError('configuration_conflict');
        return $this->read();
    }
}
