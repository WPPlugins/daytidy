import initOfferingEditor from './core/offering-editor'

if (window.DayTidyFrontend) window.DayTidyFrontend.register('offering-editor', initOfferingEditor)
else jQuery(($) => initOfferingEditor($))
