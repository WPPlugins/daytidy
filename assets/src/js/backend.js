import { initFormControllers } from './core/forms'
import { initUIControllers } from './core/ui'
import './backend/notifications'
import initBookingStatus from './backend/booking-status'
import initBookingBulkActions from './backend/booking-bulk-actions'
import initBookingsListCustomerEmails from './backend/bookings-list'
import initResourcePostboxes from './backend/resources'
import initOfferingResourceDrafts from './core/ui/offering-resource-drafts'
import initReports from './backend/reports'
import './backend/settings'
import initBookingReschedule from './backend/booking-reschedule'
import initManualBooking from './backend/manual-booking'
import initOnboarding from './backend/onboarding'
import initViewBuilder from './backend/views'
import initSingleOfferingSettings from './backend/single-offering'
import initTaxonomyMetabox from './backend/taxonomy-metabox'
import initCustomerPortalSettings from './backend/customer-portal'
import initListFilter from './core/list-filter'
import initListTableSurface from './backend/list-table-surface'
import initAdminFieldClasses from './backend/admin-field-classes'
import initConnect from './backend/connect'
import { controller, initControllers } from './core/init-controllers'

// List-table markup is fully available before this footer script runs. Set up
// its surface immediately so WordPress does not first paint the native layout
// and then visibly move the status and search controls on DOM ready.
initControllers(jQuery, [
    controller('native-admin-field-classes', initAdminFieldClasses),
    controller('list-table-surface', initListTableSurface),
    controller('bookings-list-customer-emails', initBookingsListCustomerEmails)
])

jQuery(($) =>
{
    initFormControllers($)
    initUIControllers($)
    initControllers($, [
        controller('booking-bulk-actions', initBookingBulkActions),
        controller('connect', initConnect),
        controller('list-filter', initListFilter),
        controller('list-table-surface', initListTableSurface),
        controller('booking-status', initBookingStatus),
        controller('booking-reschedule', initBookingReschedule),
        controller('customer-portal-settings', initCustomerPortalSettings),
        controller('manual-booking', initManualBooking),
        controller('onboarding', initOnboarding),
        controller('reports', initReports),
        controller('resource-postboxes', initResourcePostboxes),
        controller('offering-resource-drafts', ($) => initOfferingResourceDrafts($)),
        controller('single-offering-settings', initSingleOfferingSettings),
        controller('taxonomy-metabox', initTaxonomyMetabox),
        controller('view-builder', initViewBuilder)
    ])
})
