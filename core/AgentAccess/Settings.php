<?php
namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Connect\Product;
use DayTidy\Licensing\Entitlements;

final class Settings
{
    private const PAGE_SIZE = 20;
    private const ACTIONS = [
        'public-enable', 'public-disable', 'a2a-enable', 'a2a-disable', 'a2a-health',
        'guest-enable', 'guest-disable', 'guest-verification', 'guest-stripe-enable', 'guest-stripe-disable',
        'guest-cancellation-enable', 'guest-cancellation-disable',
        'rotate',
    ];

    public static function pro(): bool
    {
        return Product::active() && Entitlements::allows('daytidy_pro');
    }

    public static function nonce(string $action): string
    {
        return 'daytidy-ai-agents:' . $action;
    }

    /**
     * @param array<string, mixed> $input Unslashed form input.
     * @return array<string, mixed>
     */
    public static function submit(string $method, array $input): array
    {
        Administration::authorize();
        if ($method !== 'POST') throw new ServiceError(ServiceError::FORBIDDEN);
        $action = $input['agent_action'] ?? '';
        if (!in_array($action, self::ACTIONS, true)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        if (!is_string($input['_wpnonce'] ?? null) || !wp_verify_nonce($input['_wpnonce'], self::nonce($action)))
            throw new ServiceError(ServiceError::FORBIDDEN);
        if ($action === 'rotate' && !self::pro())
            throw new ServiceError(ServiceError::FORBIDDEN);

        $store = new Store();
        switch ($action)
        {
            case 'public-enable':
                if (!in_array(Site::publicStatus($store), ['available', 'disabled', 'url_changed'], true))
                    throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                Site::enable($store, true);
                break;
            case 'public-disable':
                Site::enable($store, false);
                break;
            case 'guest-enable':
            case 'guest-disable':
                GuestSettings::setEnabled($store, $action === 'guest-enable');
                break;
            case 'guest-stripe-enable':
            case 'guest-stripe-disable':
                GuestPayments::activate($store, $action === 'guest-stripe-enable');
                break;
            case 'guest-cancellation-enable':
            case 'guest-cancellation-disable':
                GuestSettings::setCancellationEnabled($store, $action === 'guest-cancellation-enable');
                break;
            case 'guest-verification':
                $offerings = $input['offerings'] ?? null;
                if (is_array($offerings))
                {
                    foreach ($offerings as $offering)
                        if (!is_string($offering) || !preg_match('/^[1-9][0-9]*$/D', $offering))
                            throw new ServiceError(ServiceError::INVALID_ARGUMENT);

                    $offerings = implode(',', $offerings);
                }

                if (!is_string($offerings)) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                GuestSettings::setUnverified($store, trim($offerings));
                break;
            case 'a2a-enable':
                if (!Site::available($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                Site::enableA2a($store, true);
                break;
            case 'a2a-disable':
                Site::enableA2a($store, false);
                break;
            case 'a2a-health':
                return ['health' => Health::a2a($store)];
            case 'rotate':
                if (($input['confirm_rotation'] ?? '') !== 'yes') throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                Site::rotate($store, false);
                break;
        }

        return [];
    }

    /** @return array<string, mixed> */
    public static function read(): array
    {
        Administration::authorize();
        $store = new Store();
        $identity = $store->identity();
        $pro = self::pro();
        $public = Site::publicStatus($store);
        $available = $public === 'available';
        $a2a = $available ? Site::a2aStatus($store) : 'agent_unavailable';
        $guestContract = GuestSettings::enabled($store) || GuestSettings::cancellationEnabled($store);
        $audit = $pro ? array_map(static function (array $row): array
        {
            return array_intersect_key($row, array_flip([
                'time', 'action', 'outcome', 'reason', 'request_id', 'operation_id',
            ]));
        }, $store->recentAudit(self::PAGE_SIZE)) : [];

        return [
            'pro' => $pro,
            'abilities_supported' => $pro && version_compare(get_bloginfo('version'), '6.9', '>=')
                && function_exists('wp_register_ability') && function_exists('wp_register_ability_category'),
            'public' => ['state' => $public, 'enabled' => !empty($identity['enabled']), 'urls' => $available ? array_filter([
                'catalog' => Site::endpoint('offerings'), 'rest' => Site::resource(),
                'guest' => $guestContract ? Site::endpoint('guest/openapi') : null,
            ]) : []],
            'a2a' => ['state' => $a2a, 'enabled' => !empty($identity['a2a_enabled']), 'urls' => $a2a === 'available' ? array_filter([
                'card' => Site::endpoint('agent-card'), 'a2a' => Site::a2aResource(), 'alias' => A2aDiscovery::rootCardUrl(),
            ]) : []],
            'guest' => ['enabled' => !empty($identity['guest_booking_enabled']), 'ready' => GuestSettings::ready($store),
                'unverified' => $identity['guest_unverified_offerings'] ?? [], 'stripe' => GuestPayments::settings($store)],
            'guest_cancellation' => ['enabled' => !empty($identity['guest_cancellation_enabled']),
                'ready' => GuestSettings::cancellationReady($store)],
            'audit' => $audit,
        ];
    }
}
