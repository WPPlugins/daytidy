// Move the original checkout controls while preserving their gateway context.
// Booking and payment are separate bundles; the symbol keeps their context shared.
const checkoutContext = Symbol.for('daytidy.paymentFooterContext')

export const paymentCheckoutRoot = (element) => element[checkoutContext]?.root || element.closest('.daytidy-pg-checkout-form')
export const paymentCheckoutActions = (element) => element[checkoutContext]?.action || element

export function mountPaymentFooter(module)
{
    const target = module.querySelector('[data-daytidy-booking-payment-actions]')
    if (!target) return

    module.querySelectorAll('[data-daytidy-checkout-action]').forEach((action) =>
    {
        if (target.contains(action)) return
        const gatewayForm = action.closest('[data-daytidy-booking-gateway-form]')
        const gateway = gatewayForm?.getAttribute('data-daytidy-booking-gateway-form') || ''
        const sourceForm = action.closest('form')
        if (sourceForm && sourceForm !== target.closest('form'))
        {
            if (!sourceForm.id) sourceForm.id = `daytidy-checkout-${crypto.randomUUID()}`
            action.querySelectorAll('button, input, select, textarea').forEach((control) =>
            {
                if (control.form === sourceForm && !control.hasAttribute('form')) control.setAttribute('form', sourceForm.id)
            })
        }
        const provider = action.closest('[data-daytidy-stripe-checkout], [data-daytidy-paypal-checkout]')
        if (provider)
        {
            provider[checkoutContext] = { root: action.closest('.daytidy-pg-checkout-form'), action }
        }

        const group = document.createElement('div')
        group.className = 'daytidy-booking-payment-action'
        group.setAttribute('data-daytidy-booking-gateway-action', gateway)
        group.classList.toggle('daytidy-is-hidden', Boolean(gatewayForm?.classList.contains('daytidy-is-hidden')))
        group.append(action)
        target.append(group)
    })
}

export function selectPaymentFooter(module, gateway)
{
    module.querySelectorAll('[data-daytidy-booking-gateway-action]').forEach((group) =>
    {
        group.classList.toggle('daytidy-is-hidden', group.getAttribute('data-daytidy-booking-gateway-action') !== gateway)
    })
}
