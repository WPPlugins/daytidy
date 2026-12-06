import { setButtonLoading, setElementHidden } from '../core/ui/toggle'
import { notice } from '../core/ui/notices'
import { scrollBookingToTop } from './booking/scroll'
import { mountPaymentFooter, paymentCheckoutRoot, paymentCheckoutActions } from './booking/payment-footer'

const initializedKey = 'daytidyPaymentGatewayInitialized'
const fallbackErrorMessage = 'Payment could not be completed.'

const resetMessage = ($message) =>
{
    $message.empty()
    setElementHidden($message, true)
}

const showError = ($message, message) =>
{
    $message.html(notice(message || fallbackErrorMessage, 'danger'))
    setElementHidden($message, false)
}

const paymentMessage = ($wrapper) => jQuery(paymentCheckoutRoot($wrapper[0])).find('.daytidy-payment-message').first()
// DOM replacement clears jQuery data before the payment finally handler runs.
const paymentBusyRoots = new WeakMap()
const busy = () => window.WebiliaUI.busy
const busyRoot = ($wrapper) => paymentBusyRoots.get($wrapper[0]) || $wrapper.closest('.daytidy-booking-module')[0] || $wrapper[0]
const setBusy = ($wrapper, active) =>
{
    const root = busyRoot($wrapper)
    if (active) paymentBusyRoots.set($wrapper[0], root)
    busy().setBusy(root, active, { controls: jQuery(root).find(':input').get() })
    if (!active) paymentBusyRoots.delete($wrapper[0])
}

async function handlePaymentResponse($, response, $wrapper, $message, defaultMessage)
{
    if (!response.success && !response.data?.output)
    {
        showError($message, response.message || defaultMessage)
        return
    }
    const $module = $wrapper.closest('.daytidy-booking-module')
    const output = response.data?.output || ''
    if (output)
    {
        await window.DayTidyFrontend.ensureAssets(response.assets || {})
        const form = $module.find('.daytidy-booking-module-form').first()
        form.html(output)
        await window.DayTidyFrontend.mount(form[0])
        scrollBookingToTop($module)
    }
    if (!response.success)
    {
        $module.find('.daytidy-booking-message').html(notice(response.message || defaultMessage, 'danger'))
        return
    }
    if (parseInt(response.data?.payment) === 1) $module.trigger('daytidy:booking:markProgressStep', ['thankyou', 'complete'])
    if (response.data?.url) setTimeout(() => window.location.replace(response.data.url), output ? 2000 : 200)
}

function initStripeCheckout($, $wrapper)
{
    if ($wrapper.data(initializedKey)) return
    const defaultMessage = $wrapper.data('errorMessage') || fallbackErrorMessage
    const paymentIntent = $wrapper.data('paymentIntent')
    const clientSecret = $wrapper.data('clientSecret')
    const $message = paymentMessage($wrapper)
    if (!clientSecret || !paymentIntent) return
    if (typeof window.Stripe !== 'function')
    {
        showError($message, defaultMessage)
        return
    }
    $wrapper.data(initializedKey, true)
    const stripeApi = window.Stripe($wrapper.attr('data-public-key'))
    const elements = stripeApi.elements({ clientSecret })
    const payment = elements.create('payment', {})
    payment.mount($wrapper.find('[data-daytidy-payment-element]')[0])
    const addressMode = $wrapper.data('addressMode')
    if (addressMode) elements.create('address', { mode: addressMode }).mount($wrapper.find('[data-daytidy-address-element]')[0])
    if (parseInt($wrapper.data('linkAuth')) === 1) elements.create('linkAuthentication').mount($wrapper.find('[data-daytidy-link-auth-element]')[0])
    payment.addEventListener('change', () => resetMessage($message))

    const $actions = $(paymentCheckoutActions($wrapper[0]))
    $actions.off('click.daytidyStripe', '[data-daytidy-stripe-submit]').on('click.daytidyStripe', '[data-daytidy-stripe-submit]', async (event) =>
    {
        event.preventDefault()
        if (busy().isBusy(busyRoot($wrapper))) return
        const button = event.currentTarget
        resetMessage($message)
        setButtonLoading(button, true)
        setBusy($wrapper, true)
        try
        {
            const prepare = await $.ajax({
                type: 'POST', url: $wrapper.data('ajaxUrl'), dataType: 'JSON', cache: false,
                data: { action: 'daytidy_stripe_prepare', payment_intent: paymentIntent, daytidy_ref_id: $wrapper.data('bookingRefId') }
            })
            if (!prepare.success)
            {
                await handlePaymentResponse($, prepare, $wrapper, $message, defaultMessage)
                return
            }
            const result = await stripeApi.confirmPayment({
                elements,
                confirmParams: { return_url: $wrapper.data('returnUrl') },
                redirect: 'if_required'
            })
            if (result.error)
            {
                showError($message, result.error.message || defaultMessage)
                return
            }
            if (!result.paymentIntent) return
            const response = await $.ajax({
                type: 'POST', url: $wrapper.data('ajaxUrl'), dataType: 'JSON', cache: false,
                data: { action: 'daytidy_stripe_confirm', payment_intent: result.paymentIntent.id, daytidy_ref_id: $wrapper.data('bookingRefId') }
            })
            await handlePaymentResponse($, response, $wrapper, $message, defaultMessage)
        }
        catch (error) { showError($message, error.message || error.statusText || defaultMessage) }
        finally
        {
            setBusy($wrapper, false)
            setButtonLoading(button, false)
        }
    })
}

function initPaypalCheckout($, $wrapper)
{
    if ($wrapper.data(initializedKey)) return
    const defaultMessage = $wrapper.data('errorMessage') || fallbackErrorMessage
    const $message = paymentMessage($wrapper)
    const paypalApi = window[$wrapper.attr('data-sdk-namespace')]
    if (!paypalApi)
    {
        showError($message, defaultMessage)
        return
    }
    $wrapper.data(initializedKey, true)
    paypalApi.Buttons({
        createOrder: (data, actions) => actions.order.create({ purchase_units: [{
            description: $wrapper.data('description'),
            amount: { value: $wrapper.attr('data-amount'), currency_code: $wrapper.attr('data-currency') }
        }] }),
        onApprove: async (data, actions) =>
        {
            if (busy().isBusy(busyRoot($wrapper))) return
            resetMessage($message)
            setBusy($wrapper, true)
            try
            {
                const prepare = await $.ajax({
                    type: 'POST', url: $wrapper.data('ajaxUrl'), dataType: 'JSON',
                    data: { action: 'daytidy_paypal_prepare', daytidy_ref_id: $wrapper.data('bookingRefId'), paypal_order_id: data.orderID }
                })
                if (!prepare.success)
                {
                    await handlePaymentResponse($, prepare, $wrapper, $message, defaultMessage)
                    return
                }
                const order = await actions.order.capture()
                if (order.status !== 'COMPLETED') return
                $wrapper.empty()
                const response = await $.ajax({
                    type: 'POST', url: $wrapper.data('ajaxUrl'), dataType: 'JSON',
                    data: { action: 'daytidy_paypal_confirm', daytidy_ref_id: $wrapper.data('bookingRefId'), paypal_order_id: order.id }
                })
                await handlePaymentResponse($, response, $wrapper, $message, defaultMessage)
            }
            catch (error)
            {
                showError($message, error.message || error.statusText || defaultMessage)
                throw error
            }
            finally { setBusy($wrapper, false) }
        },
        onError: (error) => showError($message, error.message || defaultMessage)
    }).render($wrapper[0])
}

export default function initPaymentGateways($, root = document)
{
    $(root).find('.daytidy-booking-module').addBack('.daytidy-booking-module').add($(root).closest('.daytidy-booking-module')).each(function() { mountPaymentFooter(this) })
    $(root).find('[data-daytidy-stripe-checkout]').addBack('[data-daytidy-stripe-checkout]').each(function() { initStripeCheckout($, $(this)) })
    $(root).find('[data-daytidy-paypal-checkout]').addBack('[data-daytidy-paypal-checkout]').each(function() { initPaypalCheckout($, $(this)) })
}
