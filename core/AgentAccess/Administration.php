<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use DayTidy\Capabilities;
use DayTidy\Booking\CheckoutReservation;
use WP_CLI;

final class Administration
{
    public static function authorize(): void
    {
        if (!current_user_can(Capabilities::MANAGE_SETTINGS))
            throw new ServiceError(ServiceError::FORBIDDEN);
    }

    public static function cli(): void
    {
        if (!defined('WP_CLI') || !WP_CLI) return;
        WP_CLI::add_command('daytidy agent', static function (array $args, array $options): void
        {
            try
            {
                self::authorize();
                Store::install();
                $store = new Store();
                switch ($args[0] ?? '')
                {
                    case 'a2a-enable':
                        Site::enableA2a($store, true);
                        break;
                    case 'a2a-disable':
                        Site::enableA2a($store, false);
                        break;
                    case 'a2a-status':
                        WP_CLI::line(wp_json_encode([
                            'status' => Site::a2aStatus($store), 'resource' => Site::a2aResource(),
                            'card' => Site::endpoint('agent-card'),
                        ]));
                        break;
                    case 'enable':
                        Site::enable($store, true);
                        break;
                    case 'disable':
                        Site::enable($store, false);
                        break;
                    case 'delegated-payment-status':
                    case 'delegated-payment-reconcile':
                        $booking = absint($args[1] ?? 0);
                        $checkout = CheckoutReservation::agent($booking);
                        if (empty($checkout['delegated'])) throw new ServiceError(ServiceError::NOT_FOUND);
                        if ($args[0] === 'delegated-payment-reconcile')
                        {
                            $adapter = GuestPayments::adapter();
                            if (!$adapter) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                            (new CheckoutReservation())->expire($booking);
                            $adapter->reconcile($booking);
                            $checkout = CheckoutReservation::agent($booking);
                        }

                        WP_CLI::line(wp_json_encode([
                            'booking_id' => $booking, 'operation_id' => $checkout['operation_id'],
                            'provider_reference' => $checkout['reference'] ?? null,
                            'hold_open' => CheckoutReservation::hasCheckoutHold($booking),
                            'payment' => array_intersect_key($checkout['delegated'], array_flip([
                                'attempt', 'status', 'reason', 'merchant', 'environment', 'submitted_at', 'effects',
                            ])),
                        ]));
                        break;
                    case 'reconcile-uncommitted':
                        (new OperationLedger($store))->reconcileUncommitted($args[1] ?? '', new Activity($store));
                        break;
                    case 'rotate':
                    case 'reset-clone':
                        Site::rotate($store, $args[0] === 'reset-clone');
                        break;
                    default:
                        throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                }
            }
            catch (ServiceError $error)
            {
                WP_CLI::error($error->reason());
            }
        });
    }
}
