import initAdminBar from './frontend/admin-bar'
import { controller, initControllers } from './core/init-controllers'

// This entry is printed in the footer after the menu marker. Run immediately
// so WordPress's DOM-ready admin-bar initializer discovers the new menu item.
initControllers(jQuery, [
    controller('admin-bar', initAdminBar)
])
