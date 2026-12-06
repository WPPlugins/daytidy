<?php

namespace DayTidy\Application\Owner;

use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\Schedule;
use DayTidy\Application\Configuration\CheckedOffering;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Application\Configuration\Transaction;
use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\ConfigurationAccess;
use DayTidy\Application\ConfigurationQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Application\ConfigurationTime;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Records;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\Currencies;
use DayTidy\Data\RepeatTypes;
use DayTidy\Db;
use DayTidy\Db\SessionScheduler;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Posts\Offering;
use DayTidy\TimeZone;
use DayTidy\Modules;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Options\General;

final class Settings
{
    public const WRITABLE = ['cancellation_enabled', 'cancellation_cutoff_hours', 'auto_confirm',
        'booking_timezone', 'currency', 'booking_method', 'registration', 'registration_mode'];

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
        Input::object($values, self::WRITABLE, 'values');
        if (!$values) Input::invalid('values');
        $patch = [];
        if (array_key_exists('cancellation_enabled', $values)) $patch[PortalSettings::CANCELLATION_ENABLED] = (int) Input::boolean($values['cancellation_enabled'], 'cancellation_enabled');
        if (array_key_exists('cancellation_cutoff_hours', $values)) $patch[PortalSettings::CANCELLATION_CUTOFF_HOURS] = Input::integer($values['cancellation_cutoff_hours'], 'cancellation_cutoff_hours', 1, 87600);
        if (array_key_exists('auto_confirm', $values)) $patch['auto_confirm'] = Input::choice($values['auto_confirm'], ['off', 'paid', 'free', 'all'], 'auto_confirm');
        if (array_key_exists('booking_method', $values)) $patch['method'] = Input::choice($values['booking_method'], array_keys(BookingMethods::get()), 'booking_method');
        if (array_key_exists('registration', $values)) $patch['registration'] = (int) Input::boolean($values['registration'], 'registration');
        if (array_key_exists('registration_mode', $values)) $patch['userpass'] = Input::choice($values['registration_mode'], ['auto', 'manual'], 'registration_mode');
        $general = [];
        if (array_key_exists('currency', $values)) $general['currency'] = Input::choice($values['currency'], array_keys(Currencies::get()), 'currency');
        if (array_key_exists('booking_timezone', $values))
        {
            $zone = $values['booking_timezone'];
            if ($zone !== null && ConfigurationTime::timezone($zone)['kind'] !== 'iana') Input::invalid('booking_timezone');
            $general['booking_timezone'] = $zone;
        }

        $raw = (new General())->get();
        if (!is_array($raw) || (isset($raw['modules']) && !is_array($raw['modules']))
            || (isset($raw['modules']['booking']) && !is_array($raw['modules']['booking']))) throw new ServiceError('invalid_state');
        $before = $this->read();
        $offerings = $this->affectedOfferings($values, $before);
        $timezoneChanges = array_key_exists('booking_timezone', $values)
            && ($values['booking_timezone'] ?? TimeZone::inherited()->getName()) !== $before['booking_timezone']['effective'];
        return ['before' => $before, 'after' => $values, 'patch' => $patch, 'general' => $general,
            'offerings' => $offerings, 'reschedule' => $timezoneChanges,
            'revision' => hash('sha256', serialize($raw)),
            'effects' => ['cancellation_policy_applies_to_existing_bookings' => count(array_intersect(array_keys($values), ['cancellation_enabled', 'cancellation_cutoff_hours'])) > 0,
                'existing_booking_statuses_changed' => false, 'automatic_refunds' => false,
                'affected_published_offering_count' => count($offerings),
                'requires_confirmation' => self::requiresConfirmation($values)]];
    }

    /** @param array<mixed> $values */
    public static function requiresConfirmation(array $values): bool
    {
        // Preserve the original three-key contract. The exact preview authorizes those legacy fields.
        return (bool) array_intersect(array_keys($values), ['booking_timezone', 'currency', 'booking_method', 'registration', 'registration_mode']);
    }

    /**
     * @param array<mixed> $values
     * @param array<mixed> $before
     * @return list<int>
     */
    private function affectedOfferings(array $values, array $before): array
    {
        $timezone = array_key_exists('booking_timezone', $values)
            && ($values['booking_timezone'] ?? TimeZone::inherited()->getName()) !== $before['booking_timezone']['effective'];
        $currency = isset($values['currency']) && $values['currency'] !== $before['currency']['effective'];
        $method = isset($values['booking_method']) && $values['booking_method'] !== $before['booking_method']['effective'];
        if (!$timezone && !$currency && !$method) return [];

        $db = new Db();
        $transaction = new Transaction($db);
        $config = Config::general();
        $offeringCurrencies = $currency && Modules::enabled('offering/currency');
        $affected = [];
        $after = 0;
        do
        {
            $ids = array_map('intval', $db->getCol($db->prepare(
                "SELECT p.ID FROM #__posts p WHERE p.post_type=%s
                 AND (p.post_status IN ('publish','private') OR (%d=1 AND p.post_status IN ('draft','pending','future')
                     AND EXISTS (SELECT 1 FROM #__postmeta pm WHERE pm.post_id=p.ID AND pm.meta_key=%s)))
                 AND p.ID>%d ORDER BY p.ID LIMIT 100", Offering::PT, (int) $timezone, IntradaySchedule::META, $after
            )));
            $transaction->check();
            wp_cache_delete_multiple($ids, 'post_meta');
            update_meta_cache('post', $ids);
            foreach ($ids as $id)
            {
                $after = $id;
                $offering = new OfferingEntity($id, $config);
                $booking = $offering->meta_get('daytidy_booking', []);
                $usesMethod = $method && ($booking['method'] ?? 'global') === 'global';
                $usesTimezone = $timezone && $this->inheritsTimezone($id);
                $intraday = $usesTimezone ? IntradaySchedule::inherited($offering) : null;
                if (!$intraday && !in_array(get_post_status($id), ['publish', 'private'], true)) continue;
                $hasCurrencyOverride = $offeringCurrencies && !$offering->meta_get('daytidy_currency_inherit', 1)
                    && trim((string) $offering->meta_get('daytidy_currency', '')) !== '';
                if (!$usesMethod && !$usesTimezone && (!$currency || $hasCurrencyOverride)) continue;

                $affected[$id] = $usesMethod || $usesTimezone ? Records::ACTIVE_CAPACITY : Records::REGISTRATION_CAPACITY;
                if (count($affected) > 100) throw new ServiceError('browser_required');
                if ($intraday)
                {
                    $nextZone = $values['booking_timezone'] ?? TimeZone::inherited()->getName();
                    if (ConfigurationTime::timezone($nextZone)['kind'] !== 'iana') Input::invalid('booking_timezone');
                    Input::local($intraday['schedule_start'], $nextZone, 'booking_timezone');
                    if ($intraday['finish_method'] === 'until') Input::local($intraday['schedule_until'], $nextZone, 'booking_timezone');
                    Schedule::utcRanges($intraday, $nextZone);
                }
            }
        }
        while (count($ids) === 100);

        foreach ($affected as $id => $capacity)
        {
            $booking = $db->getVar($db->prepare(
                "SELECT booking_post_id FROM #__daytidy_booking_lines WHERE offering_id=%d
                 AND session_ends_at > UTC_TIMESTAMP() AND {$capacity} LIMIT 1", $id
            ));
            $transaction->check();
            if ($booking || CheckoutReservation::hasActiveHoldForOffering($db, $id, false)) throw new ServiceError('booking_conflict');
        }

        return array_keys($affected);
    }

    private function inheritsTimezone(int $id): bool
    {
        $zone = get_post_meta($id, 'daytidy_timezone', true);
        return is_string($zone) && (trim($zone) === '' || $zone === 'global');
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
    public function write(array $plan, callable $trackPost): array
    {
        $this->actor->assertConfigurationRead();
        if (!$this->actor->settingsAllowed()) throw new ServiceError('permission_denied');
        $option = new General();
        $raw = $option->get();
        if (!hash_equals($plan['revision'], hash('sha256', serialize($raw)))) throw new ServiceError('stale_preview');
        $patch = $plan['general'];
        $expected = array_replace($raw, $patch);
        if ($plan['patch'])
        {
            $booking = array_replace($raw['modules']['booking'] ?? [], $plan['patch']);
            $patch['modules'] = ['booking' => $booking];
            $expected['modules']['booking'] = $booking;
        }

        $option->merge($patch);
        if ($option->get() !== $expected) throw new ServiceError('configuration_conflict');
        $scheduler = new SessionScheduler();
        foreach ($plan['offerings'] as $id)
        {
            $trackPost($id);
            if ($plan['reschedule'] && $this->inheritsTimezone($id))
            {
                $offering = new OfferingEntity($id, Config::general());
                $frequency = $offering->meta_get('daytidy_freq', RepeatTypes::CUSTOM);
                $intraday = IntradaySchedule::inherited($offering);
                if ($intraday)
                {
                    $checked = new CheckedOffering($id, Config::general());
                    Schedule::save($checked, $intraday);
                    Schedule::verify($checked, $intraday);
                }
                else $scheduler->rescheduleChecked($offering, SessionScheduler::getMaximum($frequency),
                    in_array($frequency, [RepeatTypes::DAILY, RepeatTypes::MONTHLY, RepeatTypes::YEARLY], true));
            }

            EditorRevision::advanceOffering($id);
        }

        return $this->read();
    }
}
