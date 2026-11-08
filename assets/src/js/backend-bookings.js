import initBookingsOperations from './backend/bookings'
import { controller, initControllers } from './core/init-controllers'

jQuery(($) =>
{
    initControllers($, [
        controller('bookings-operations', initBookingsOperations)
    ])
})
