<?php

namespace DayTidy\Application\Owner;

use DayTidy\AjaxValidationResult;
use DayTidy\Application\Configuration\Input;
use DayTidy\Application\Configuration\Transaction;
use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Records;
use DayTidy\Posts\Offering;
use DayTidy\SingleOffering\Config as OfferingPage;
use DayTidy\Posts\Booking;
use DayTidy\Db;
use DayTidy\Data\BookingProgressStyles;
use DayTidy\Data\Gateways;
use DayTidy\Modules;
use DayTidy\Modules\Base;
use DayTidy\Options\General;
use DayTidy\Options\Modules as ModuleOptions;
use DayTidy\Options\Payment;
use Webilia\WP\Option;

/** Project and change the native configuration without serializing option containers. */
final class SetupOptions
{
    private const TOGGLES = ['booking/coupons', 'views/core', 'resources/groups', 'offering/single_page',
        'booking/admin-calendar', 'booking/advanced-reports'];
    private const PROVISIONABLE_MODULES = ['integrations/block_editor', 'features/dashboard', 'offering/midnight',
        'booking/online-refunds', 'booking/online-payments'];
    private const PRESENTATION = [
        'offering/presenter' => ['daytidy-offering-presenter', 'daytidy_presenters'],
        'offering/sponsor' => ['daytidy-offering-sponsor', 'daytidy_sponsors'],
        'offering/agenda' => [null, 'daytidy_agenda'],
        'offering/info_link' => [null, 'daytidy_info_link'],
        'offering/fallback-image' => ['daytidy-offering-category', 'daytidy_fallback_image'],
    ];
    private const ENABLE_ONLY = [
        'notifications/operations' => 'reminders_and_delivery_logs',
    ];
    private const PRO_MODULES = [
        'resources/groups' => 'resources/core', 'booking/coupons' => 'booking/core',
        'booking/online-payments' => 'booking/core', 'booking/online-refunds' => 'booking/core',
        'booking/admin-calendar' => 'booking/core', 'booking/advanced-reports' => 'booking/core',
        'booking/advanced-operations' => 'booking/core', 'notifications/operations' => 'notifications/core',
        'offering/presenter' => 'offering/core', 'offering/sponsor' => 'offering/core',
        'offering/fallback-image' => 'offering/core', 'features/dashboard' => '',
    ];
    private const OFFLINE = [Gateways::ONSITE, Gateways::WIRE_TRANSFER];
    private const ONLINE = [Gateways::STRIPE, Gateways::PAYPAL_STANDARD, Gateways::WOO_CART];

    /**
     * @return array<mixed>
     */
    public function modules(): array
    {
        $items = [];
        $config = Config::modules();
        foreach (Modules::get() as $module)
        {
            if (!$module instanceof Base) continue;
            $parent = $module->parent;
            $mode = $this->enablement($module->key);
            $ready = !$parent || Modules::enabled($parent);
            $toggle = !$ready ? 'blocked' : ['toggle' => 'editable', 'enable_only' => 'enable_only',
                'admin' => 'admin_only'][$mode];
            $editable = ($ready && $mode !== 'admin') || $module->key === 'booking/core';
            $items[$module->key] = [
                'key' => $module->key, 'label' => $module->name(), 'installed' => true, 'entitled' => true,
                'enabled' => Modules::enabled($module->key) && (!$parent || Modules::enabled($parent)),
                'configured_enabled' => array_key_exists($module->key, $config) ? (bool) $config[$module->key] : null,
                'enablement' => $mode, 'toggle_capability' => $toggle,
                'dependencies' => $parent ? [$parent] : [],
                'access' => $editable ? 'editable' : 'read_only',
                'restriction' => !$ready ? 'module_required' : ($mode === 'admin' ? 'module_managed_in_admin' : null),
                'settings' => $module->key === 'booking/core' ? [
                    'progress_style' => array_keys(BookingProgressStyles::get()),
                    'schedule_picker_unavailable_dates' => ['disabled', 'hidden'],
                ] : [],
                'configured' => $module->key === 'booking/core' ? $this->bookingDisplayOptions() : (object) [],
            ];
            if ($module->key === OfferingPage::MODULE)
            {
                $items[$module->key]['settings'] = ['mode' => array_keys(OfferingPage::modeOptions())];
                $items[$module->key]['configured'] = ['mode' => OfferingPage::modeProjection()];
            }
        }

        foreach (self::PRO_MODULES as $key => $parent)
        {
            if (!isset($items[$key])) $items[$key] = ['key' => $key, 'installed' => class_exists('DayTidyPro\\ModuleBridge'),
                'entitled' => false, 'enabled' => false, 'access' => 'disabled', 'settings' => [],
                'configured_enabled' => array_key_exists($key, $config) ? (bool) $config[$key] : null,
                'enablement' => 'admin', 'toggle_capability' => 'blocked', 'dependencies' => $parent ? [$parent] : []];
        }

        return ['items' => array_values($items), 'admin_url' => $this->moduleAdminUrl()];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function module(string $key, array $values): array
    {
        $items = array_column($this->modules()['items'], null, 'key');
        $before = $items[$key] ?? null;
        if (!$before || !$before['entitled']) throw new ServiceError('module_required', $key);
        $after = $before;
        if ($key === 'booking/core')
        {
            if (!$before['enabled']) throw new ServiceError('module_required', $key);
            $keys = array_keys($before['settings']);
            Input::object($values, $keys, 'values');
            $option = new General();
            $raw = $this->raw($option);
            $after['configured'] = $before['configured'];
            foreach ($values as $field => $value)
                $after['configured'][$field] = Input::choice($value, $before['settings'][$field], $field);
            $next = $raw;
            $next['modules']['booking'] = array_replace($raw['modules']['booking'] ?? [], array_intersect_key($after['configured'], $values));
            return compact('before', 'after', 'option', 'raw', 'next') + ['reload' => false];
        }

        if ($key === OfferingPage::MODULE && array_key_exists('mode', $values))
        {
            if (!$before['enabled']) throw new ServiceError('module_required', $key);
            Input::object($values, ['mode'], 'values');
            $page_mode = Input::choice($values['mode'], $before['settings']['mode'], 'mode');
            $option = new General();
            $raw = $this->raw($option);
            if (!is_array($raw['modules'] ?? []) || !is_array($raw['modules'][$key] ?? []))
                throw new ServiceError('invalid_state');
            $next = $raw;
            $next['modules'][$key]['mode'] = $page_mode;
            $after['configured']['mode'] = OfferingPage::modeProjection(null, $page_mode);
            return compact('before', 'after', 'option', 'raw', 'next', 'page_mode') + ['reload' => false];
        }

        Input::object($values, ['enabled'], 'values');
        $enabled = Input::boolean($values['enabled'] ?? null, 'enabled');
        $mode = $before['enablement'];
        if ($mode === 'admin' || ($mode === 'enable_only' && !$enabled && $before['enabled']))
        {
            return compact('before', 'after') + ['conflict' => 'browser_required',
                'effects' => ['reload_required' => false, 'admin_url' => $this->moduleAdminUrl(),
                    'reason' => $mode === 'enable_only' ? 'active_workflows_require_admin' : 'module_managed_in_admin']];
        }

        $after['enabled'] = $enabled;
        $after['configured_enabled'] = $enabled;
        foreach ($before['dependencies'] as $parent)
            if ($after['enabled'] && empty($items[$parent]['enabled'])) throw new ServiceError('module_required', $parent);
        foreach ($items as $dependent)
            if (!$after['enabled'] && $dependent['enabled'] && in_array($key, $dependent['dependencies'], true))
                throw new ServiceError('configuration_conflict', $dependent['key']);

        if ($key === 'booking/online-refunds' && $enabled && empty($items['booking/online-payments']['enabled']))
            throw new ServiceError('module_required', 'booking/online-payments');
        if ($key === 'booking/online-payments' && !$enabled && $before['enabled'])
        {
            $reason = !empty($items['booking/online-refunds']['enabled']) ? 'disable_online_refunds_first' : $this->paymentDisableRestriction();
            if ($reason)
                return ['before' => $before, 'after' => $before, 'conflict' => 'browser_required', 'effects' => [
                    'reload_required' => false, 'enabled_on_next_request' => true, 'reason' => $reason,
                    'admin_url' => $this->moduleAdminUrl(),
                ]];
        }

        if ($key === 'resources/groups' && $before['enabled'] && !$after['enabled'])
        {
            $db = new Db();
            $references = $db->getVar("SELECT id FROM #__daytidy_resources WHERE scope='offering' LIMIT 1");
            if ($db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
            if ($references) throw new ServiceError('configuration_conflict', $key);
        }

        if ($key === 'booking/coupons' && $before['enabled'] && !$after['enabled']
            && CheckoutReservation::hasActiveCouponHold(new Db()))
            throw new ServiceError('booking_conflict');

        $effects = ['reload_required' => $before['enabled'] !== $enabled,
            'feature' => self::ENABLE_ONLY[$key] ?? $key, 'enabled_on_next_request' => $enabled];
        $revision = null;
        $offerings = [];
        if (isset(self::PRESENTATION[$key]))
        {
            [$references, $revision, $offerings] = $this->presentationReferences($key);
            $effects += $references;
            if ($before['enabled'] && !$enabled && ($references['active_offering_count'] || $references['affected_booking_count']))
            {
                $effects['reload_required'] = false;
                $effects['enabled_on_next_request'] = true;
                $effects['reason'] = 'active_offerings_reference_module';
                $effects['admin_url'] = $this->moduleAdminUrl();
                return ['before' => $before, 'after' => $before, 'conflict' => 'configuration_conflict'] + compact('effects', 'revision');
            }
        }

        $option = new ModuleOptions();
        $raw = $this->raw($option);
        $next = array_replace($raw, [$key => (int) $after['enabled']]);
        $current = array_replace(array_column($items, 'enabled', 'key'), Config::modules());
        $effective = array_replace($current, [$key => (int) $after['enabled']]);
        $validation = AjaxValidationResult::from(apply_filters(
            'DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModules__validate/results', AjaxValidationResult::valid(), $effective
        ));
        if (!$validation->validRequest()) throw new ServiceError('invalid_argument');
        $filtered = apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModules__perform/data', $effective);
        if (!is_array($filtered) || (bool) ($filtered[$key] ?? false) !== $enabled
            || Modules::enabled($key, $effective) !== $enabled)
            throw new ServiceError('configuration_conflict', $key);
        $original = apply_filters('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModules__perform/data', $current);
        foreach ($items as $moduleKey => $module)
            if ($moduleKey !== $key && (!empty($original[$moduleKey]) !== !empty($filtered[$moduleKey])))
                throw new ServiceError('configuration_conflict', $moduleKey);

        if ($key === 'booking/online-payments')
        {
            $effects['gateway_onboarding'] = 'admin';
            $effects['payment_settings_url'] = admin_url('admin.php?page=daytidy-settings&tab=payment');
        }

        if ($key === 'offering/midnight' && $before['enabled'] !== $enabled && Config::general()->midnight() !== 12)
        {
            $db = new Db();
            $affected = $db->getVar($db->prepare(
                "SELECT ID FROM #__posts WHERE post_type=%s AND post_status IN ('publish','private','future') LIMIT 1", Offering::PT
            ));
            if ($db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
            if ($affected)
                return ['before' => $before, 'after' => $before, 'conflict' => 'browser_required', 'effects' => [
                    'reason' => 'published_offerings_use_custom_midnight', 'admin_url' => $this->moduleAdminUrl(),
                ]];
        }

        return compact('before', 'after', 'option', 'raw', 'next', 'effects', 'revision', 'offerings') + ['reload' => $effects['reload_required']];
    }

    /**
     * @return array<mixed>
     */
    public function payments(): array
    {
        $registered = Gateways::all();
        $methods = [];
        foreach (array_unique(array_merge([Gateways::FREE], self::OFFLINE, self::ONLINE, array_keys($registered))) as $key)
        {
            $gateway = $registered[$key] ?? null;
            $active = $gateway && $gateway->enabled();
            $editable = $gateway && $this->gatewayEditable($key, $gateway);
            $methods[] = ['key' => $key, 'label' => $gateway ? $gateway->name() : $key,
                'available' => (bool) $gateway, 'active' => $active,
                'access' => $editable ? 'editable' : ($key === Gateways::FREE ? 'read_only' : 'needs_human_setup'),
                'checkout' => $key === Gateways::FREE ? 'zero_total' : (in_array($key, self::OFFLINE, true) ? 'manual_unpaid' : 'browser'),
                'enablement' => $editable ? (in_array($key, self::OFFLINE, true) ? 'toggle' : 'enable_only') : 'admin',
                'editable_fields' => $editable ? ['enabled', 'name'] : []];
        }

        $option = new Payment();
        $raw = $this->raw($option);
        return ['methods' => $methods, 'checkout_mode' => ($raw['method'] ?? '') === 'gateways' ? 'gateways' : 'unsupported',
            'deposit_policy' => 'unsupported', 'admin_url' => admin_url('admin.php?page=daytidy-settings&tab=payment')];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function payment(string $key, array $values): array
    {
        Input::object($values, ['enabled', 'name'], 'values');
        $gateway = Gateways::all()[$key] ?? null;
        if (!$gateway || !$this->gatewayEditable($key, $gateway)) throw new ServiceError('browser_required');
        $option = new Payment();
        $raw = $this->raw($option);
        $configuration = $raw['gateways'][$key] ?? [];
        if (!is_array($configuration)) throw new ServiceError('invalid_state');
        $before = ['key' => $key, 'enabled' => $gateway->enabled(), 'name' => $gateway->name()];
        if (array_key_exists('enabled', $values))
        {
            $enabled = Input::boolean($values['enabled'], 'enabled');
            // Existing online checkouts complete through the enabled gateway.
            if (!$enabled && !in_array($key, self::OFFLINE, true)) throw new ServiceError('browser_required');
            $configuration['status'] = (int) $enabled;
        }

        if (array_key_exists('name', $values)) $configuration['name'] = Input::name($values['name'], 'name');
        $next = $raw;
        $next['gateways'][$key] = $configuration;
        $after = ['key' => $key, 'enabled' => (bool) ($configuration['status'] ?? false),
            'name' => $configuration['name'] ?? $gateway->title()];
        return compact('before', 'after', 'option', 'raw', 'next') + ['reload' => false];
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function save(array $plan): array
    {
        $option = $plan['option'];
        if ($this->raw($option) !== $plan['raw']) throw new ServiceError('stale_preview');
        $option->set($plan['next']);
        if ($this->raw($option) !== $plan['next']) throw new ServiceError('configuration_conflict');
        $after = $plan['after'];
        if ($option instanceof ModuleOptions)
        {
            $after = array_column($this->modules()['items'], null, 'key')[$after['key']];
            if ($after['enabled'] !== $plan['after']['enabled'] || $after['configured_enabled'] !== $plan['after']['configured_enabled'])
                throw new ServiceError('configuration_conflict');
        }

        if (isset($plan['page_mode']))
        {
            $mode = OfferingPage::modeProjection();
            if ($mode !== $after['configured']['mode']) throw new ServiceError('configuration_conflict');
        }

        return $after + ['reload_required' => $plan['reload']];
    }

    private function enablement(string $key): string
    {
        if (isset(self::PRESENTATION[$key]) || in_array($key, self::TOGGLES, true)
            || in_array($key, self::PROVISIONABLE_MODULES, true)) return 'toggle';
        return isset(self::ENABLE_ONLY[$key]) ? 'enable_only' : 'admin';
    }

    private function paymentDisableRestriction(): ?string
    {
        $gateways = Gateways::all();
        foreach (self::ONLINE as $key)
        {
            $gateway = $gateways[$key] ?? null;
            if ($gateway && ($gateway->enabled() || (is_callable([$gateway, 'configured']) && $gateway->configured())))
                return 'configured_online_gateway';
        }

        $db = new Db();
        $payment = $db->getVar($db->prepare(
            "SELECT pm.post_id FROM #__postmeta pm INNER JOIN #__posts p ON p.ID=pm.post_id
             WHERE p.post_type=%s AND pm.meta_key IN ('daytidy_gateway_ref_id','daytidy_appointment_checkout_payment')
             AND pm.meta_value NOT IN ('','0') LIMIT 1", Booking::PT
        ));
        if ($db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
        return $payment ? 'existing_checkout_or_payment_history' : null;
    }

    /** @return array{array<string, int>, string, list<int>} */
    private function presentationReferences(string $module): array
    {
        [$taxonomy, $field] = self::PRESENTATION[$module];
        $db = new Db();
        $postMeta = $db->prepare("EXISTS (SELECT 1 FROM #__postmeta pm WHERE pm.post_id=p.ID
            AND pm.meta_key=%s AND pm.meta_value NOT IN ('','0','a:0:{}'))", $field);
        $term = $taxonomy ? $db->prepare(
            'SELECT 1 FROM #__term_relationships tr JOIN #__term_taxonomy tt ON tt.term_taxonomy_id=tr.term_taxonomy_id
             WHERE tr.object_id=p.ID AND tt.taxonomy=%s', $taxonomy
        ) : null;
        if ($module === 'offering/fallback-image')
            $reference = "EXISTS ($term AND EXISTS (SELECT 1 FROM #__termmeta tm WHERE tm.term_id=tt.term_id
                AND tm.meta_key='daytidy_fallback_image' AND CAST(tm.meta_value AS UNSIGNED)>0))";
        else $reference = $term ? "(EXISTS ($term) OR $postMeta)" : $postMeta;

        $rows = $db->getResults($db->prepare(
            "SELECT p.ID,p.post_status FROM #__posts p WHERE p.post_type=%s
             AND p.post_status IN ('draft','pending','publish','future','private') AND $reference ORDER BY p.ID LIMIT 101",
            Offering::PT
        ), ARRAY_A);
        if ($db->wpdb()->last_error) throw new ServiceError('temporarily_unavailable');
        if (count($rows) > 100) throw new ServiceError('browser_required');
        $ids = array_map('intval', array_column($rows, 'ID'));
        $bookings = 0;
        if ($ids)
        {
            $bookings = (int) $db->getVar(
                'SELECT COUNT(DISTINCT booking_post_id) FROM #__daytidy_booking_lines WHERE offering_id IN ('
                . implode(',', $ids) . ') AND session_ends_at > UTC_TIMESTAMP() AND ' . Records::ACTIVE_CAPACITY
            );
            (new Transaction($db))->check();
        }

        // History and the stored presentation data remain intact when a toggle is allowed.
        return [[
            'affected_offering_count' => count($rows),
            'active_offering_count' => count(array_intersect(array_column($rows, 'post_status'), ['publish', 'future', 'private'])),
            'affected_booking_count' => $bookings,
        ], ConfigurationProjection::revision($rows), $ids];
    }

    private function moduleAdminUrl(): string
    {
        return admin_url('admin.php?page=daytidy-settings&tab=modules');
    }

    private function gatewayEditable(string $key, \DayTidy\Interfaces\PaymentGateway\Gateway $gateway): bool
    {
        if (in_array($key, self::OFFLINE, true)) return true;

        return in_array($key, [Gateways::STRIPE, Gateways::PAYPAL_STANDARD], true)
            && Modules::enabled('booking/online-payments') && is_callable([$gateway, 'configured']) && $gateway->configured();
    }

    /**
     * @return array<mixed>
     */
    private function bookingDisplayOptions(): array
    {
        $booking = Config::module('booking');
        $dates = $booking['schedule_picker_unavailable_dates'] ?? 'disabled';
        return [
            'progress_style' => BookingProgressStyles::normalize($booking['progress_style'] ?? null) ?? BookingProgressStyles::HORIZONTAL_1,
            'schedule_picker_unavailable_dates' => in_array($dates, ['disabled', 'hidden'], true) ? $dates : 'disabled',
        ];
    }

    /**
     * @return array<mixed>
     */
    private function raw(Option $option): array
    {
        $raw = $option->get();
        if (!is_array($raw)) throw new ServiceError('invalid_state');
        return $raw;
    }
}
