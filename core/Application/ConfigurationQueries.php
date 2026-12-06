<?php

namespace DayTidy\Application;

use DayTidy\Application\Configuration\OfferingTaxonomies;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\GeneralSettings;
use DayTidy\Data\OfferingTypes;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\RepeatTypes;
use DayTidy\Data\ResourceExceptionTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\Modules;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Render\Price;
use DayTidy\Resources\Repository;
use DayTidy\Resources\Resource;
use DayTidy\TimeZone;
use DayTidy\Application\Owner\Settings as OwnerSettings;
use DateInterval;
use Exception;
use RuntimeException;

/** Stored configuration only: no session expansion, availability search or writers. */
final class ConfigurationQueries
{
    private const BOOKING_METHODS = [BookingMethods::DATE_TIME_OPTION, BookingMethods::OPTION_SESSION, BookingMethods::SESSION_OPTION];
    private const FREQUENCIES = ['custom', 'minutely', 'hourly', 'daily', 'weekly', 'monthly', 'yearly'];
    private const SCAN_LIMIT = 100;
    private const RELATION_LIMIT = 1000;
    private const ITEM_LIMIT = 100;
    private const PAGE_BYTES = 262144;
    private Db $db;
    private Repository $resources;

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
        $this->resources = new Repository($this->db);
    }

    public function snapshot(ConfigurationAccess $access): ConfigurationProjection
    {
        $this->authorize($access);
        $site = $this->site();
        $rows = $this->resourceRows();
        $offerings = [];
        $ids = $this->db->getCol("SELECT ID FROM #__posts WHERE post_type='daytidy-offering'
            AND post_status IN ('publish','pending','draft','future','private') ORDER BY ID");
        $this->checkQuery();
        $ids = array_map('intval', $ids);
        $permissions = ConfigurationPermissions::capture($access, $ids, $rows);
        $visible = $this->visibleResources($permissions, $rows);
        $taxonomyStates = OfferingTaxonomies::states(array_values(array_filter($ids, [$permissions, 'offeringAllowed'])));
        foreach ($ids as $id)
            if ($permissions->offeringAllowed($id))
                $offerings[] = $this->offeringProjection($permissions, $id, $rows, $visible, $site, false, $taxonomyStates[$id] ?? [])->projection();
        $resources = [];
        foreach ($visible as $row) $resources[] = $this->resourceProjection($permissions, $row)->projection();
        $snapshot = $this->snapshotProjection($permissions, $site, $offerings, $resources);
        $this->assertPermissions($access, $permissions, $ids);
        return $snapshot;
    }

    /** @return array{0:ConfigurationProjection,1:?string} The position is private until sealed by the caller. */
    public function snapshotPage(ConfigurationAccess $access, string $kind, int $after, int $limit): array
    {
        $this->authorize($access);
        $site = $this->site();
        $offerings = [];
        $resources = [];
        $bytes = 0;
        $next = null;
        if ($kind === 'offering')
        {
            $ids = $this->db->getCol($this->db->prepare("SELECT ID FROM #__posts WHERE post_type=%s
                AND post_status IN ('publish','pending','draft','future','private')
                AND ID>%d ORDER BY ID LIMIT %d", OfferingPost::PT, $after, self::SCAN_LIMIT + 1));
            $this->checkQuery();
            $ids = array_map('intval', $ids);
            $more = count($ids) > self::SCAN_LIMIT;
            if ($more) array_pop($ids);
            $permissions = ConfigurationPermissions::capture($access, $ids, []);
            $hasOfferings = (bool) array_filter($ids, [$permissions, 'offeringAllowed']);
            $rows = $hasOfferings ? $this->offeringResources(true) : [];
            if ($rows) $permissions = ConfigurationPermissions::capture($access, $ids, $rows);
            $visible = $this->visibleResources($permissions, $rows);
            $taxonomyStates = OfferingTaxonomies::states(array_values(array_filter($ids, [$permissions, 'offeringAllowed'])));
            $last = $after;
            foreach ($ids as $id)
            {
                if ($permissions->offeringAllowed($id))
                {
                    if (count($offerings) === $limit)
                    {
                        $next = "offering:$last";
                        break;
                    }

                    $projection = $this->offeringProjection($permissions, $id, $rows, $visible, $site, true, $taxonomyStates[$id] ?? [])->projection();
                    if (!self::fits($projection, $bytes))
                    {
                        $next = "offering:$last";
                        break;
                    }

                    $offerings[] = $projection;
                }

                $last = $id;
            }

            $snapshot = $this->snapshotProjection($permissions, $site, $offerings, []);
            $this->authorize($access);
            $current = $hasOfferings ? $this->offeringResources(true) : [];
            if (!$permissions->unchanged(ConfigurationPermissions::capture($access, $ids, $current)))
                throw new ServiceError(ServiceError::FORBIDDEN);
            if ($next !== null || $more)
                return [$snapshot, $next ?? "offering:$last"];
            if ($offerings) return [$snapshot, 'resource:0'];
            $after = 0;
        }

        $rows = $this->resourceRows(null, self::SCAN_LIMIT + 1, $after);
        $more = count($rows) > self::SCAN_LIMIT;
        if ($more) array_pop($rows);
        $permissions = ConfigurationPermissions::capture($access, [], $rows);
        $visible = $this->visibleResources($permissions, $rows);
        $last = $after;
        foreach ($rows as $row)
        {
            $id = (int) $row['id'];
            if (isset($visible[$id]))
            {
                if (count($resources) === $limit)
                {
                    $next = "resource:$last";
                    break;
                }

                $projection = $this->resourceProjection($permissions, $row, true)->projection();
                if (!self::fits($projection, $bytes))
                {
                    $next = "resource:$last";
                    break;
                }

                $resources[] = $projection;
            }

            $last = $id;
        }

        $snapshot = $this->snapshotProjection($permissions, $site, [], $resources);
        $this->authorize($access);
        $currentRows = $this->resourceRows(null, self::SCAN_LIMIT, $after);
        if (!$permissions->unchanged(ConfigurationPermissions::capture($access, [], $currentRows)))
            throw new ServiceError(ServiceError::FORBIDDEN);
        return [$snapshot, $next ?? ($more ? "resource:$last" : null)];
    }

    /**
     * @param array<string, mixed> $site
     * @param list<array<string, mixed>> $offerings
     * @param list<array<string, mixed>> $resources
     */
    private function snapshotProjection(ConfigurationPermissions $access, array $site, array $offerings, array $resources): ConfigurationProjection
    {
        return new ConfigurationProjection([
            'schema_version' => '1.0', 'blog_id' => (int) get_current_blog_id(),
            'timezone' => $site['timezone'], 'booking_timezone' => $site['booking_timezone'],
            'settings' => $access->settingsAllowed() ? $this->settings() : null,
            'offerings' => $offerings, 'resources' => $resources,
            'partial' => !$access->settingsAllowed() || !$access->allOfferings() || !$access->allResources(),
        ]);
    }

    /** @param array<string, mixed> $projection */
    private static function fits(array $projection, int &$bytes): bool
    {
        $size = strlen(json_encode($projection, JSON_THROW_ON_ERROR));
        if ($size > self::PAGE_BYTES - 4096) throw new ServiceError('configuration_too_large');
        if ($bytes + $size > self::PAGE_BYTES - 4096) return false;
        $bytes += $size;
        return true;
    }

    public function offering(ConfigurationAccess $access, int $id, bool $bounded = false): ConfigurationProjection
    {
        $this->authorize($access);
        $post = $id > 0 ? get_post($id) : null;
        if (!$post || $post->post_type !== OfferingPost::PT
            || !in_array($post->post_status, ['publish', 'pending', 'draft', 'future', 'private'], true)
            || !$access->offeringAllowed($id)) throw new ServiceError(ServiceError::NOT_FOUND);
        $rows = $this->offeringResources($bounded);
        $permissions = ConfigurationPermissions::capture($access, [$id], $rows);
        if (!$permissions->offeringAllowed($id)) throw new ServiceError(ServiceError::NOT_FOUND);
        $result = $this->offeringProjection($permissions, $id, $rows, $this->visibleResources($permissions, $rows), $this->site(), $bounded);
        $this->assertPermissions($access, $permissions, [$id], null, $bounded);
        if ($bounded) self::assertFits($result);
        return $result;
    }

    public function resource(ConfigurationAccess $access, int $id, bool $bounded = false): ConfigurationProjection
    {
        $this->authorize($access);
        $target = $bounded ? $id : null;
        $rows = $this->resourceRows($target);
        $permissions = ConfigurationPermissions::capture($access, [], $rows);
        foreach ($this->visibleResources($permissions, $rows) as $row)
        {
            if ((int) $row['id'] !== $id) continue;
            $result = $this->resourceProjection($permissions, $row, $bounded);
            $this->assertPermissions($access, $permissions, [], $target);
            if ($bounded) self::assertFits($result);
            return $result;
        }

        throw new ServiceError(ServiceError::NOT_FOUND);
    }

    private static function assertFits(ConfigurationProjection $projection): void
    {
        $bytes = 0;
        self::fits($projection->projection(), $bytes);
    }

    private function authorize(ConfigurationAccess $access): void
    {
        if ($access->blogId() !== (int) get_current_blog_id()) throw new ServiceError(ServiceError::FORBIDDEN);
        $access->assertConfigurationRead();
    }

    /** @param list<int> $ids */
    private function assertPermissions(ConfigurationAccess $access, ConfigurationPermissions $permissions, array $ids,
        ?int $resource = null, bool $boundedOffering = false): void
    {
        $this->authorize($access);
        $rows = $boundedOffering ? $this->offeringResources(true) : $this->resourceRows($resource);
        $current = ConfigurationPermissions::capture($access, $ids, $rows);
        if (!$permissions->unchanged($current)) throw new ServiceError(ServiceError::FORBIDDEN);
    }

    /** @return array<string, mixed> */
    private function site(): array
    {
        $raw = get_option('daytidy_settings', []);
        $valid = is_array($raw);
        $raw = $valid ? $raw : [];
        $currency = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        if ($valid)
        {
            if (array_key_exists('currency', $raw)) $currency = ConfigurationValues::field($raw['currency'], 'string');
            else
            {
                // Inspect the untyped canonical default before calling any typed currency resolver.
                $fallback = Config::general()->get('currency', 'USD');
                if (is_string($fallback)) $currency = ConfigurationValues::field(null, 'string', $fallback);
            }
        }

        if (!preg_match('/^[A-Z]{3}$/D', (string) $currency['effective']))
            $currency = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        $timezone = ConfigurationTime::timezone(wp_timezone_string());
        try { $bookingTimezone = ConfigurationTime::timezone($raw['booking_timezone'] ?? null, TimeZone::inherited()->getName()); }
        catch (Exception $error) { $bookingTimezone = ['configured' => null, 'effective' => null, 'source' => 'invalid', 'kind' => 'invalid']; }

        return ['timezone' => $timezone, 'booking_timezone' => $bookingTimezone, 'currency' => $currency];
    }

    /** @return array<string, mixed> */
    /**
     * Capability-filtered settings without scanning offerings or resources.
     * @return array<mixed>
     */
    public function ownerSettings(ConfigurationAccess $access): array
    {
        $this->authorize($access);
        if (!$access->settingsAllowed()) throw new ServiceError(ServiceError::FORBIDDEN);
        $settings = $this->settings();
        $modules = [];
        foreach (Modules::get() as $module) $modules[] = ['key' => $module->key, 'enabled' => Modules::enabled($module->key)];
        $settings['enabled_modules'] = $modules;
        $settings['core_features'] = OfferingTaxonomies::coreFeatures();
        $settings['writable'] = Modules::enabled('booking/core') ? OwnerSettings::WRITABLE : [];
        $settings['revision'] = hash('sha256', serialize((new \DayTidy\Options\General())->get()));
        $this->authorize($access);
        if (!$access->settingsAllowed()) throw new ServiceError(ServiceError::FORBIDDEN);
        return $settings;
    }

    /**
     * @return array<mixed>
     */
    private function settings(): array
    {
        $site = $this->site();
        $warnings = [];
        $booking = $this->bookingSettings($warnings);
        $malformed = (bool) $warnings;
        $cutoff = ConfigurationValues::field($booking[PortalSettings::CANCELLATION_CUTOFF_HOURS] ?? null, 'integer', PortalSettings::DEFAULT_CUTOFF_HOURS);
        if (!$malformed && $cutoff['source'] !== 'invalid') $cutoff['effective'] = PortalSettings::cancellationCutoffHours();
        $data = $site + [
            'booking_method' => ConfigurationValues::choice($booking['method'] ?? null, self::BOOKING_METHODS, BookingMethods::DATE_TIME_OPTION),
            'registration' => ConfigurationValues::field($booking['registration'] ?? null, 'boolean',
                !$malformed && !empty(Config::module('booking')['registration'])),
            'registration_mode' => ConfigurationValues::choice($booking['userpass'] ?? null, ['auto', 'manual'], 'auto'),
            'auto_confirm' => ConfigurationValues::choice($booking['auto_confirm'] ?? null, ['off', 'paid', 'free', 'all'], 'off'),
            'cancellation_enabled' => ConfigurationValues::field($booking[PortalSettings::CANCELLATION_ENABLED] ?? null, 'boolean', false),
            'cancellation_cutoff_hours' => $cutoff,
            'modules' => ['booking' => Modules::enabled('booking/core'), 'resources' => Modules::enabled('resources/core'),
                'resource_groups' => ResourceScopes::enabled(ResourceScopes::OFFERING)],
        ];
        if ($malformed)
            foreach (['booking_method', 'registration', 'registration_mode', 'auto_confirm', 'cancellation_enabled', 'cancellation_cutoff_hours'] as $key)
                $data[$key] = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        if ($site['timezone']['effective'] !== $site['booking_timezone']['effective'])
            $warnings[] = $this->warning('timezone_mismatch', 'booking_timezone');
        return $this->finish($data, $warnings)->projection();
    }

    /**
     * @param list<array<string, string>> $warnings
     * @return array<string, mixed>
     */
    private function bookingSettings(array &$warnings): array
    {
        $stored = $this->container(get_option('daytidy_settings', []), true, 'settings', $warnings);
        $modules = $this->container($stored['modules'] ?? null, array_key_exists('modules', $stored), 'modules', $warnings);
        return $this->container($modules['booking'] ?? null, array_key_exists('booking', $modules), 'modules.booking', $warnings);
    }

    /** @return list<array<string, mixed>> */
    private function resourceRows(?int $id = null, ?int $limit = null, int $after = 0): array
    {
        try { return $this->resources->configurationRows('resources', $id, $limit, $after); }
        catch (RuntimeException $error) { throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE); }
    }

    /** @return list<array<string, mixed>> */
    private function offeringResources(bool $bounded): array
    {
        $rows = $this->resourceRows(null, $bounded ? self::RELATION_LIMIT + 1 : null);
        if ($bounded && count($rows) > self::RELATION_LIMIT) throw new ServiceError('configuration_too_large');
        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function resourceItems(string $collection, int $id, bool $bounded): array
    {
        $rows = $this->resources->configurationRows($collection, $id, $bounded ? self::ITEM_LIMIT + 1 : null);
        if ($bounded && count($rows) > self::ITEM_LIMIT) throw new ServiceError('configuration_too_large');
        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function visibleResources(ConfigurationAccess $access, array $rows): array
    {
        $visible = [];
        foreach ($rows as $row)
        {
            // Invalid scope must not be normalized into a broader grant dimension.
            if (!in_array($row['scope'], [ResourceScopes::GLOBAL, ResourceScopes::OFFERING], true) && !$access->allResources()) continue;
            if ($access->resourceAllowed(new Resource($row))) $visible[(int) $row['id']] = $row;
        }

        return $visible;
    }

    /** @param array<string, mixed> $row */
    private function resourceProjection(ConfigurationAccess $access, array $row, bool $bounded = false): ConfigurationProjection
    {
        $id = (int) $row['id'];
        $offering = (int) $row['offering_id'];
        $offeringOwned = $row['scope'] === ResourceScopes::OFFERING;
        $offeringVisible = $offeringOwned && $offering > 0 && $access->offeringAllowed($offering);
        $timezone = ConfigurationTime::timezone($row['timezone']);
        $warnings = [];
        $data = [
            'id' => $id, 'name' => ConfigurationValues::field($row['name'], 'string'),
            'description' => (string) $row['description'],
            'image_id' => empty($row['image_id']) ? null : (int) $row['image_id'],
            'type' => ConfigurationValues::choice($row['type'], [ResourceTypes::GENERIC, ResourceTypes::STAFF, ResourceTypes::ROOM, ResourceTypes::EQUIPMENT]),
            'scope' => ConfigurationValues::choice($row['scope'], [ResourceScopes::GLOBAL, ResourceScopes::OFFERING]),
            'offering_id' => $offeringVisible ? $offering : null,
            'capacity' => $this->capacityField($row['capacity']),
            'active' => ConfigurationValues::field($row['active'], 'boolean'), 'timezone' => $timezone,
            'timezone_inheritance' => $row['timezone'] === null || $row['timezone'] === '' ? 'offering' : 'none',
            'availability' => [], 'exceptions' => [],
            'partial' => $offeringOwned && $offering > 0 && !$offeringVisible,
        ];
        if ($access->allResources() && \DayTidy\Application\Configuration\ResourceChanges::canLinkUser())
            $data['wp_user_id'] = empty($row['wp_user_id']) ? null : (int) $row['wp_user_id'];
        if ($row['scope'] === ResourceScopes::GLOBAL && $row['offering_id'] !== null)
            $warnings[] = $this->warning('invalid_value', 'offering_id');
        if ($data['capacity']['source'] === 'invalid') $warnings[] = $this->warning('invalid_capacity', 'capacity');
        if ($row['scope'] === ResourceScopes::OFFERING)
        {
            if (!ResourceScopes::enabled(ResourceScopes::OFFERING)) $warnings[] = $this->warning('feature_unavailable', 'scope');
            if (($access->allOfferings() || $offeringVisible)
                && (!$offering || !get_post($offering) || get_post_type($offering) !== OfferingPost::PT))
                $warnings[] = $this->warning('missing_reference', 'offering_id');
        }

        try
        {
            foreach ($this->resourceItems('availability', $id, $bounded) as $window)
            {
                $item = ['id' => (int) $window['id'],
                    'weekday' => ConfigurationValues::choice($window['weekday'], array_keys(Weekdays::get())),
                    'starts_at' => $this->clock($window['starts_at']), 'ends_at' => $this->clock($window['ends_at']),
                    'capacity' => $this->capacityField($window['capacity']),
                    'active' => ConfigurationValues::field($window['active'], 'boolean')];
                $this->required($item, ['weekday', 'starts_at', 'ends_at', 'active'], $warnings);
                $data['availability'][] = $item;
            }

            foreach ($data['availability'] as $position => $window)
                foreach (array_slice($data['availability'], $position + 1) as $other)
                    if ($this->weeklyOverlap($window, $other))
                        $warnings[] = $this->warning('overlapping_windows', 'availability');
            foreach ($this->resourceItems('exceptions', $id, $bounded) as $exception)
            {
                $item = ['id' => (int) $exception['id'],
                    'starts_at' => ConfigurationTime::local($exception['starts_at'], $timezone['effective']),
                    'ends_at' => ConfigurationTime::local($exception['ends_at'], $timezone['effective']),
                    'type' => ConfigurationValues::choice($exception['type'], [ResourceExceptionTypes::AVAILABLE, ResourceExceptionTypes::UNAVAILABLE]),
                    'capacity' => $this->capacityField($exception['capacity']),
                    'active' => ConfigurationValues::field($exception['active'], 'boolean')];
                if ($item['starts_at']['local'] !== null && $item['ends_at']['local'] !== null
                    && $item['ends_at']['local'] <= $item['starts_at']['local'])
                    $warnings[] = $this->warning('invalid_interval', 'exceptions');
                $data['exceptions'][] = $item;
            }
        }
        catch (ServiceError $error) { throw $error; }
        catch (RuntimeException $error) { throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE); }

        if (!$data['availability']) $warnings[] = $this->warning('missing_availability', 'availability');
        $this->required($data, ['name', 'type', 'scope', 'capacity', 'active'], $warnings);
        return $this->finish($data, $warnings);
    }

    /**
     * @param mixed $raw
     * @return array<string, mixed>
     */
    private function capacityField($raw): array
    {
        $field = ConfigurationValues::field($raw, 'integer');
        return $field['effective'] === 0 ? ['configured' => null, 'effective' => null, 'source' => 'invalid'] : $field;
    }

    /**
     * @param array<string, mixed> $window
     * @return array{int,int}|null
     */
    private function weeklyInterval(array $window): ?array
    {
        if (!$window['active']['effective'] || $window['starts_at']['effective'] === null || $window['ends_at']['effective'] === null)
            return null;
        $weekday = array_search($window['weekday']['effective'], ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'], true);
        if ($weekday === false) return null;
        $times = [];
        foreach (['starts_at', 'ends_at'] as $key)
        {
            $parts = array_map('intval', explode(':', $window[$key]['effective']));
            $times[] = $weekday * DAY_IN_SECONDS + $parts[0] * HOUR_IN_SECONDS + $parts[1] * MINUTE_IN_SECONDS + ($parts[2] ?? 0);
        }

        if ($times[1] <= $times[0]) $times[1] += DAY_IN_SECONDS;
        return [$times[0], $times[1]];
    }

    /**
     * @param array<string, mixed> $window
     * @param array<string, mixed> $other
     */
    private function weeklyOverlap(array $window, array $other): bool
    {
        $first = $this->weeklyInterval($window);
        $second = $this->weeklyInterval($other);
        if ($first === null || $second === null) return false;
        foreach ([-WEEK_IN_SECONDS, 0, WEEK_IN_SECONDS] as $offset)
            if ($first[0] < $second[1] + $offset && $second[0] + $offset < $first[1]) return true;
        return false;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<int, array<string, mixed>> $visible
     * @param array<string, mixed> $site
     * @param array<mixed>|null $taxonomyState
     */
    private function offeringProjection(ConfigurationAccess $access, int $id, array $rows, array $visible, array $site, bool $bounded = false, ?array $taxonomyState = null): ConfigurationProjection
    {
        $post = get_post($id);
        $entity = new Offering($id, is_array(get_option('daytidy_settings', [])) ? Config::general() : new GeneralSettings([]));
        $warnings = [];
        $this->bookingSettings($warnings);
        $globalMalformed = (bool) $warnings;
        $before = count($warnings);
        $booking = $this->container(get_post_meta($id, 'daytidy_booking', true), metadata_exists('post', $id, 'daytidy_booking'), 'booking', $warnings);
        $localMalformed = count($warnings) !== $before;
        $rawMethod = $booking['method'] ?? null;
        $methodInherited = $rawMethod === null || $rawMethod === 'global' || $rawMethod === '';
        if ($localMalformed || ($globalMalformed && $methodInherited))
            $method = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        else
            $method = ConfigurationValues::choice($rawMethod === 'global' ? null : $rawMethod, self::BOOKING_METHODS,
                $methodInherited ? $entity->getBookingMethod() : null, 'inherited');
        $timezone = ConfigurationTime::timezone($this->meta($id, 'timezone'), $site['booking_timezone']['effective']);
        $currency = ConfigurationValues::field(null, 'string', $site['currency']['source'] === 'invalid' ? null : $entity->getCurrency(), 'inherited');
        if (!preg_match('/^[A-Z]{3}$/D', (string) $currency['effective']))
            $currency = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        $type = ConfigurationValues::choice($this->meta($id, 'offering_type'), OfferingTypes::types(), OfferingTypes::DEFAULT);
        $independent = ConfigurationValues::field($booking['independent_appointments'] ?? null, 'boolean', false);
        $autoConfirmInherited = !isset($booking['auto_confirm']) || $booking['auto_confirm'] === 'global' || $booking['auto_confirm'] === '';
        if ($localMalformed || ($globalMalformed && $autoConfirmInherited))
            $autoConfirm = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        else
            $autoConfirm = ConfigurationValues::choice($autoConfirmInherited ? null : $booking['auto_confirm'],
                ['off', 'paid', 'free', 'all'], $autoConfirmInherited ? $entity->getBookingAutoConfirm() : null, 'inherited');
        if ($localMalformed) $independent = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        if ($timezone['source'] === 'inherited' && $site['timezone']['effective'] !== $site['booking_timezone']['effective'])
            $warnings[] = $this->warning('timezone_mismatch', 'timezone');
        if ($independent['effective'] && ($method['effective'] !== BookingMethods::OPTION_SESSION || $type['effective'] !== OfferingTypes::APPOINTMENT))
            $warnings[] = $this->warning('unsupported_mode', 'independent_appointments');
        $pool = [];
        $resourceTimezones = [];
        foreach ($visible as $resourceId => $row)
        {
            if ($row['scope'] !== ResourceScopes::GLOBAL
                && !($row['scope'] === ResourceScopes::OFFERING && (int) $row['offering_id'] === $id
                    && ResourceScopes::enabled(ResourceScopes::OFFERING))) continue;
            if ((int) $row['active'] !== 1) continue;
            $pool[] = $resourceId;
            $resourceTimezones[] = ['resource_id' => $resourceId,
                'timezone' => ConfigurationTime::timezone($row['timezone'], $timezone['effective'])];
        }

        $data = [
            'id' => $id, 'title' => ConfigurationValues::field($post->post_title, 'string'),
            'publication_state' => $post->post_status, 'type' => $type, 'timezone' => $timezone,
            'currency' => $currency, 'booking_method' => $method, 'independent_appointments' => $independent,
            'auto_confirm' => $autoConfirm,
            'pool' => ['resource_ids' => $pool, 'partial' => !$access->allResources()],
            'resource_timezones' => $resourceTimezones,
            'schedule' => $this->schedule($id, $timezone['effective'], $warnings, $bounded), 'options' => [],
            'partial' => !$access->allResources(),
        ];
        $options = $this->meta($id, 'offering_options');
        if (!is_array($options))
        {
            $warnings[] = $this->warning($options === null ? 'missing_options' : 'invalid_value', 'options');
            $options = [];
        }

        if ($bounded && count($options) > self::ITEM_LIMIT) throw new ServiceError('configuration_too_large');
        if (!$options) $warnings[] = $this->warning('missing_options', 'options');
        $seen = [];
        foreach ($options as $raw)
        {
            if (!is_array($raw)) { $warnings[] = $this->warning('invalid_value', 'options');
continue; }

            $option = $this->option($entity, $raw, $rows, $visible, $pool, $access->allResources(), $currency['effective'], $bounded);
            $optionId = $option->projection()['id'];
            if ($optionId === null || isset($seen[$optionId])) $warnings[] = $this->warning('invalid_identifier', 'options');
            if ($optionId !== null) $seen[$optionId] = true;
            $data['options'][] = $option->projection();
        }

        usort($data['options'], static fn(array $a, array $b): int => ($a['id'] ?? 0) <=> ($b['id'] ?? 0));
        $this->required($data, ['title'], $warnings);
        if ($taxonomyState === null) $taxonomyState = OfferingTaxonomies::states([$id])[$id] ?? [];
        ksort($taxonomyState);
        return $this->finish($data, $warnings, [
            hash('sha256', $post->post_content), (int) get_post_meta($id, '_thumbnail_id', true),
            hash('sha256', serialize($taxonomyState)),
        ]);
    }

    /**
     * @param array<string, mixed> $raw
     * @param list<array<string, mixed>> $rows
     * @param array<int, array<string, mixed>> $visible
     * @param list<int> $pool
     */
    private function option(Offering $offering, array $raw, array $rows, array $visible, array $pool, bool $complete, ?string $currency, bool $bounded = false): ConfigurationProjection
    {
        $model = new OfferingOption($offering, $raw);
        $scheduling = is_array($raw['scheduling'] ?? null) ? $raw['scheduling'] : [];
        $warnings = [];
        $identifier = ConfigurationValues::field($raw['id'] ?? null, 'integer');
        $id = $identifier['effective'];
        if (!$id) { $id = null;
        $warnings[] = $this->warning('invalid_identifier', 'id'); }

        $price = ConfigurationValues::field(isset($raw['price']) && is_numeric($raw['price']) && (float) $raw['price'] >= 0
            && is_finite((float) $raw['price']) ? Price::value((float) $raw['price'], (string) $currency) : null, 'string');
        if (isset($raw['price']) && $price['effective'] === null) $price['source'] = 'invalid';
        $rawIds = $scheduling['eligible_resource_ids'] ?? [];
        if (is_string($rawIds)) $rawIds = $rawIds === '' ? [] : explode(',', $rawIds, $bounded ? self::RELATION_LIMIT + 1 : PHP_INT_MAX);
        if ($bounded && is_array($rawIds) && count($rawIds) > self::RELATION_LIMIT)
            throw new ServiceError('configuration_too_large');
        $idsValid = is_array($rawIds) && (!isset($raw['scheduling']) || is_array($raw['scheduling']));
        foreach (is_array($rawIds) ? $rawIds : [] as $rawId)
        {
            $parsed = ConfigurationValues::field(is_string($rawId) ? trim($rawId) : $rawId, 'integer');
            if (!$parsed['effective']) $idsValid = false;
        }

        $ids = $idsValid ? $model->eligibleResourceIds() : [];
        if (!$idsValid) $warnings[] = $this->warning('invalid_value', 'eligibility');
        $allIds = array_map(static fn(array $row): int => (int) $row['id'], $rows);
        $missing = $complete ? array_values(array_diff($ids, $allIds)) : [];
        $safeIds = array_values(array_intersect($ids, array_keys($visible)));
        sort($safeIds, SORT_NUMERIC);
        sort($missing, SORT_NUMERIC);
        $eligible = !$idsValid ? [] : ($ids ? array_values(array_intersect($pool, $safeIds)) : $pool);
        $selection = ConfigurationValues::choice($scheduling['resource_selection_mode'] ?? null, array_keys(ResourceSelectionModes::get()), ResourceSelectionModes::NONE);
        $required = $model->requiredResourceIds();
        if ($complete && array_diff($required, $pool)) $warnings[] = $this->warning('missing_resources', 'required_resource_ids');
        if ($missing) $warnings[] = $this->warning('missing_reference', 'eligibility');
        if ($complete && $ids && array_diff($safeIds, $pool)) $warnings[] = $this->warning('ineligible_reference', 'eligibility');
        if ($complete && $selection['effective'] !== ResourceSelectionModes::NONE && !$eligible)
            $warnings[] = $this->warning('missing_resources', 'eligibility');
        $data = [
            'id' => $id, 'title' => ConfigurationValues::field($raw['title'] ?? null, 'string'), 'price' => $price,
            'count' => ConfigurationValues::field($raw['count'] ?? null, 'integer'),
            'min_buy' => ConfigurationValues::field($raw['min_buy'] ?? null, 'integer', 0),
            'max_buy' => ConfigurationValues::field($raw['max_buy'] ?? null, 'integer'),
            'seats' => ConfigurationValues::field($raw['seats'] ?? null, 'integer', 1),
            'duration' => $this->duration($scheduling['duration'] ?? null),
            'duration_minutes' => ConfigurationValues::field($scheduling['duration_minutes'] ?? null, 'integer', $model->durationMinutes()),
            'buffer_before_minutes' => ConfigurationValues::field($scheduling['buffer_before_minutes'] ?? null, 'integer', 0),
            'buffer_after_minutes' => ConfigurationValues::field($scheduling['buffer_after_minutes'] ?? null, 'integer', 0),
            'resource_selection_mode' => $selection,
            'capacity_behavior' => ConfigurationValues::choice($scheduling['capacity_behavior'] ?? null, array_keys(OptionCapacityBehaviors::get()), OptionCapacityBehaviors::OPTION_COUNT),
            'eligibility' => ['mode' => !$idsValid ? 'invalid' : ($ids ? 'explicit' : 'pool'), 'resource_ids' => $safeIds,
                'eligible_resource_ids' => $eligible, 'missing_resource_ids' => $missing, 'partial' => !$complete],
            'sell_window' => $this->sellWindow($raw['sell_window'] ?? null, array_key_exists('sell_window', $raw), $warnings), 'partial' => !$complete,
        ];
        if ($required) $data['eligibility']['required_resource_ids'] = array_values(array_intersect($required, array_keys($visible)));
        if ($data['max_buy']['effective'] !== null && $data['min_buy']['effective'] > $data['max_buy']['effective'])
            $warnings[] = $this->warning('invalid_quantity', 'max_buy');
        if ($data['seats']['effective'] === 0) $warnings[] = $this->warning('invalid_capacity', 'seats');
        $parts = array_column($data['duration'], 'effective');
        if (!in_array(null, $parts, true) && $data['duration_minutes']['effective'] !== null
            && $data['duration_minutes']['effective'] !== $parts[0] * 1440 + $parts[1] * 60 + $parts[2])
            $warnings[] = $this->warning('inconsistent_duration', 'duration_minutes');
        $this->required($data, ['title', 'price', 'count'], $warnings);
        return $this->finish($data, $warnings);
    }

    /**
     * @param array<int, array<string, string>> $warnings
     * @return array<string, mixed>
     */
    private function schedule(int $id, ?string $timezone, array &$warnings, bool $bounded): array
    {
        $frequency = ConfigurationValues::choice($this->meta($id, 'freq'), self::FREQUENCIES);
        $intraday = $this->meta($id, 'intraday_schedule');
        $data = [
            'frequency' => $frequency,
            'starts_at' => ConfigurationTime::local($this->meta($id, 'schedule_start'), $timezone),
            'duration' => $this->duration($this->meta($id, 'schedule_duration')),
            'duration_iso' => ConfigurationValues::field($this->meta($id, 'schedule_duration_iso'), 'string', 'PT2H'),
            'interval' => ConfigurationValues::field($this->meta($id, 'interval'), 'integer'),
            'finish_method' => ConfigurationValues::choice($this->meta($id, 'finish_method'), ['count', 'until']),
            'count' => ConfigurationValues::field($this->meta($id, 'count'), 'integer'),
            'until' => $this->meta($id, 'schedule_until') === null ? null : ConfigurationTime::local($this->meta($id, 'schedule_until'), $timezone),
            'sessions' => [],
        ];
        if (!empty($intraday['schedule']['rolling'])) $data['rolling'] = true;
        if ($data['interval']['effective'] === 0)
        {
            $data['interval'] = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
            $warnings[] = $this->warning('invalid_quantity', 'schedule.interval');
        }

        if ($data['count']['effective'] === 0)
        {
            $data['count'] = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
            $warnings[] = $this->warning('invalid_quantity', 'schedule.count');
        }

        if ($data['duration_iso']['effective'] !== null)
        {
            try
            {
                $interval = new DateInterval($data['duration_iso']['effective']);
                $parts = array_column($data['duration'], 'effective');
                if ($interval->y || $interval->m || $interval->invert)
                    $warnings[] = $this->warning('unsupported_mode', 'schedule.duration_iso');
                else if (!in_array(null, $parts, true)
                    && $parts[0] * 86400 + $parts[1] * 3600 + $parts[2] * 60 !== $interval->d * 86400 + $interval->h * 3600 + $interval->i * 60 + $interval->s)
                    $warnings[] = $this->warning('inconsistent_duration', 'schedule.duration_iso');
            }
            catch (Exception $error)
            {
                $data['duration_iso'] = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
            }
        }

        foreach (['minutes' => range(0, 59), 'hours' => range(0, 23), 'monthdays' => array_merge(range(-31, -1), range(1, 31)),
            'days' => array_keys(Weekdays::get()), 'months' => range(1, 12), 'setpos' => array_merge(range(-366, -1), range(1, 366))] as $key => $allowed)
        {
            $rows = $this->meta($id, $key);
            if ($bounded && is_array($rows) && count($rows) > self::RELATION_LIMIT)
                throw new ServiceError('configuration_too_large');
            $data[$key] = $this->ruleList($rows, $allowed);
        }

        $sessions = $this->meta($id, 'sessions');
        if ($bounded && is_array($sessions) && count($sessions) > self::ITEM_LIMIT)
            throw new ServiceError('configuration_too_large');
        if ($sessions !== null && !is_array($sessions)) $warnings[] = $this->warning('invalid_value', 'schedule.sessions');
        foreach (is_array($sessions) ? $sessions : [] as $session)
        {
            if (!is_array($session)) { $warnings[] = $this->warning('invalid_value', 'schedule.sessions');
continue; }

            $start = ConfigurationTime::local($session['start'] ?? null, $timezone);
            $end = ConfigurationTime::local($session['end'] ?? null, $timezone);
            if ($start['local'] !== null && $end['local'] !== null && $end['local'] <= $start['local'])
                $warnings[] = $this->warning('invalid_interval', 'schedule.sessions');
            $data['sessions'][] = ['starts_at' => $start, 'ends_at' => $end];
        }

        usort($data['sessions'], static fn(array $a, array $b): int => strcmp((string) $a['starts_at']['local'], (string) $b['starts_at']['local']));
        if ($frequency['effective'] === null || ($frequency['effective'] === RepeatTypes::CUSTOM && !$data['sessions']))
            $warnings[] = $this->warning('missing_schedule', 'schedule');
        if ($frequency['effective'] !== null && $frequency['effective'] !== RepeatTypes::CUSTOM)
        {
            $duration = array_column($data['duration'], 'effective');
            if (in_array(null, $duration, true) || array_sum($duration) === 0)
                $warnings[] = $this->warning('missing_value', 'schedule.duration');
            if ($data['interval']['source'] === 'missing') $warnings[] = $this->warning('missing_schedule', 'schedule.interval');
            if ($data['finish_method']['effective'] === null) $warnings[] = $this->warning('missing_schedule', 'schedule.finish_method');
            if ($data['finish_method']['effective'] === 'count' && $data['count']['source'] === 'missing')
                $warnings[] = $this->warning('missing_schedule', 'schedule.count');
            if ($data['finish_method']['effective'] === 'until' && $data['until'] === null)
                $warnings[] = $this->warning('missing_schedule', 'schedule.until');
            if ($data['finish_method']['effective'] === 'until' && $data['until'] !== null
                && $data['until']['local'] !== null && $data['starts_at']['local'] !== null
                && $data['until']['local'] < $data['starts_at']['local'])
                $warnings[] = $this->warning('invalid_interval', 'schedule.until');
        }

        return $data;
    }

    /**
     * @param mixed $raw
     * @param list<int|string> $allowed
     * @return array<string, mixed>
     */
    private function ruleList($raw, array $allowed): array
    {
        if ($raw === null) return ['configured' => null, 'effective' => [], 'source' => 'default'];
        if (!is_array($raw)) return ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        $values = [];
        foreach ($raw as $value)
        {
            if (is_int($allowed[0]) && is_string($value) && preg_match('/^-?[0-9]+$/D', $value)) $value = (int) $value;
            if (!in_array($value, $allowed, true)) return ['configured' => null, 'effective' => null, 'source' => 'invalid'];
            $values[] = $value;
        }

        $values = array_values(array_unique($values, SORT_REGULAR));
        sort($values);
        return ['configured' => $values, 'effective' => $values, 'source' => 'stored'];
    }

    /**
     * @param mixed $raw
     * @return array<string, mixed>
     */
    private function duration($raw): array
    {
        $parts = is_array($raw) ? $raw : [];
        $result = [];
        foreach (['days', 'hours', 'minutes'] as $key)
            $result[$key] = ConfigurationValues::field($parts[$key] ?? null, 'integer');
        if ($raw !== null && !is_array($raw))
            foreach ($result as &$field) $field = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        return $result;
    }

    /**
     * @param mixed $raw
     * @param list<array<string, string>> $warnings
     * @return array<string, mixed>
     */
    private function sellWindow($raw, bool $present, array &$warnings): array
    {
        $invalid = $present && !is_array($raw);
        $raw = $this->container($raw, $present, 'sell_window', $warnings);
        $result = [];
        foreach (['start', 'end'] as $key)
        {
            $partInvalid = array_key_exists($key, $raw) && !is_array($raw[$key]);
            $part = $this->container($raw[$key] ?? null, array_key_exists($key, $raw), 'sell_window.' . $key, $warnings);
            $result[$key] = [
                'time' => ConfigurationValues::field($part['time'] ?? null, 'integer', 0),
                'type' => ConfigurationValues::choice($part['type'] ?? null, ['minutes', 'hours', 'days', 'weeks', 'months', 'years'], 'days'),
                'pointer' => ConfigurationValues::choice($part['pointer'] ?? null, ['before_start', 'after_start'], 'before_start'),
            ];
            if ($invalid || $partInvalid)
                foreach ($result[$key] as &$field) $field = ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        }

        return $result;
    }

    /**
     * @param mixed $value
     * @param list<array<string, string>> $warnings
     * @return array<string, mixed>
     */
    private function container($value, bool $present, string $path, array &$warnings): array
    {
        if ($present && !is_array($value)) $warnings[] = $this->warning('invalid_value', $path);
        return is_array($value) ? $value : [];
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    private function clock($value): array
    {
        $field = ConfigurationValues::field($value, 'string');
        if ($field['effective'] !== null && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', $field['effective']))
            return ['configured' => null, 'effective' => null, 'source' => 'invalid'];
        return $field;
    }

    /** @return mixed */
    private function meta(int $id, string $key)
    {
        return metadata_exists('post', $id, 'daytidy_' . $key) ? get_post_meta($id, 'daytidy_' . $key, true) : null;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $keys
     * @param list<array<string, string>> $warnings
     */
    private function required(array $data, array $keys, array &$warnings): void
    {
        foreach ($keys as $key)
            if ($data[$key]['source'] === 'missing') $warnings[] = $this->warning('missing_value', $key);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<array<string, string>> $warnings
     * @param array<mixed> $dependencies
     */
    private function finish(array $data, array $warnings, array $dependencies = []): ConfigurationProjection
    {
        $this->collectWarnings($data, '', $warnings);
        $warnings = array_values(array_unique($warnings, SORT_REGULAR));
        usort($warnings, static fn(array $a, array $b): int => [$a['path'], $a['code']] <=> [$b['path'], $b['code']]);
        $state = 'valid';
        foreach ($warnings as $warning)
        {
            if (in_array($warning['code'], ['fixed_offset_timezone', 'feature_unavailable', 'overlapping_windows'], true)) continue;
            if (strpos($warning['code'], 'missing_') === 0) { if ($state === 'valid') $state = 'incomplete'; }
            else $state = 'invalid';
        }

        $data['state'] = $state;
        $data['warnings'] = $warnings;
        return new ConfigurationProjection($data, $dependencies);
    }

    /**
     * @param array<mixed> $data
     * @param list<array<string, string>> $warnings
     */
    private function collectWarnings(array $data, string $path, array &$warnings): void
    {
        if (($data['source'] ?? '') === 'invalid') $warnings[] = $this->warning('invalid_value', $path);
        if (($data['kind'] ?? '') === 'fixed_offset') $warnings[] = $this->warning('fixed_offset_timezone', $path);
        if (isset($data['status']) && in_array($data['status'], ['invalid', 'ambiguous', 'nonexistent'], true))
            $warnings[] = $this->warning('invalid_local_time', $path);
        if (($data['status'] ?? '') === 'missing') $warnings[] = $this->warning('missing_value', $path);
        foreach ($data as $key => $value)
            if (is_array($value) && $key !== 'warnings') $this->collectWarnings($value, $path === '' ? (string) $key : $path . '.' . $key, $warnings);
        foreach ($data['warnings'] ?? [] as $warning)
            $warnings[] = $this->warning($warning['code'], $path . '.' . $warning['path']);
    }

    /** @return array{code: string, path: string} */
    private function warning(string $code, string $path): array { return ['code' => $code, 'path' => $path]; }

    private function checkQuery(): void
    {
        if ($this->db->wpdb()->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }
}
