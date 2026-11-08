import initPayment from './frontend/payment-gateways'

window.DayTidyFrontend.register('payment', ($, { root }) => initPayment($, root))
