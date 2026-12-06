import DayTidy from '../../core/daytidy'
import { notice } from '../../core/ui/notices'
import { updateScrollableContent } from '../../core/ui/scrollable-content'
import { setButtonLoading } from '../../core/ui/toggle'
import { mountBusyFeedback } from '../../core/ui/busy-feedback'
import { scrollBookingToTop } from './scroll'
import { mountPaymentFooter, selectPaymentFooter } from './payment-footer'

(function($)
{
    const daytidy = new DayTidy()

    $.fn.daytidyBooking = function()
    {
        const $module = $(this)
        mountPaymentFooter($module[0])
        if ($module.data('daytidyBookingReady')) return
        $module.data('daytidyBookingReady', true)
        const $form = $module.find('.daytidy-booking-module-form').first()
        const $message = $module.find('.daytidy-booking-message').first()
        const busy = window.WebiliaUI.busy
        mountBusyFeedback($module[0])
        let loadingButton = null

        const isBusy = () => busy.isBusy($module[0])
        const setBusy = (active, button = null) =>
        {
            if (active && button)
            {
                loadingButton = button
                setButtonLoading(button, true)
            }
            busy.setBusy($module[0], active, {
                controls: [...$form[0].elements, ...$module.find('button').get()]
            })
            if (!active && loadingButton)
            {
                setButtonLoading(loadingButton, false)
                loadingButton = null
            }
        }
        const showMessage = (message, success = false, coupon = false) =>
        {
            const $coupon = $module.find('.daytidy-booking-coupon-message')
            let $target = coupon && $coupon.length ? $coupon : $message

            if (!coupon)
            {
                const $actions = $form.find('.daytidy-pg-checkout-actions:visible, .daytidy-booking-next-prev-buttons:visible').first()
                if ($actions.length)
                {
                    $target = $actions.prev('.daytidy-booking-inline-message')
                    if (!$target.length) $target = $('<div class="daytidy-booking-inline-message"></div>').insertBefore($actions)
                }
            }

            $target.html(notice(message, success ? 'success' : 'danger', { rich: true }))
        }
        const replaceStep = async (response) =>
        {
            if (response.data?.output)
            {
                await window.DayTidyFrontend.ensureAssets(response.assets || {})
                $form.html(response.data.output)
                mountPaymentFooter($module[0])
                await window.DayTidyFrontend.mount($form[0])
                window.requestAnimationFrame(() => updateScrollableContent($module))
                syncSelectionSubmit()
            }
            else
            {
                if (response.data?.pricing) $module.find('.daytidy-booking-pricing-wrapper').html(response.data.pricing)
                if (response.data?.json) $form.find('input[name="daytidy[json]"]').val(response.data.json)
            }
        }

        $module.off('daytidy:appointments:refresh.daytidyBooking').on('daytidy:appointments:refresh.daytidyBooking', async (event, focusMode) =>
        {
            if (isBusy()) return
            const data = new FormData($form[0])
            data.set('daytidy[appointment_action]', 'refresh')
            setBusy(true)
            try
            {
                const response = await request(data)
                if (response.success !== 1) showMessage(response.message)
                else
                {
                    await replaceStep(response)
                    if (focusMode) $form.find('[data-appointment-mode]:checked').get(0)?.focus({ preventScroll: true })
                }
            }
            catch (error) { showMessage(error.message || error.statusText || 'Request failed.') }
            finally { setBusy(false) }
        })
        $module.off('daytidy:booking:setBusy.daytidyBooking').on('daytidy:booking:setBusy.daytidyBooking', (event, active) => setBusy(active === true))
        $module.off('daytidy:booking:markProgressStep.daytidyBooking').on('daytidy:booking:markProgressStep.daytidyBooking', (event, step, state) => markProgressStep(step, state || 'complete'))
        $module.off('focusin.daytidyBooking').on('focusin.daytidyBooking', (event) =>
        {
            const target = event.target
            const content = target.closest('.daytidy-booking-step-content')
            const footer = content?.querySelector('.daytidy-booking-actions-footer, :scope > .daytidy-booking-navigation')
            if (!footer || footer.contains(target)) return

            const fieldBounds = target.getBoundingClientRect()
            const footerBounds = footer.getBoundingClientRect()
            if (fieldBounds.bottom > footerBounds.top && fieldBounds.top < footerBounds.bottom)
            {
                target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' })
            }
        })
        $form.off('submit.daytidyBooking').on('submit.daytidyBooking', (event) =>
        {
            // Gateway-owned forms have their own payment submission contract.
            if (event.target !== $form[0]) return
            event.preventDefault()
            submit(undefined, event.originalEvent?.submitter || $form.find('.daytidy-booking-next').get(0))
        })
        $module.off('click.daytidyBooking', '.daytidy-booking-prev').on('click.daytidyBooking', '.daytidy-booking-prev', function() { submit('prev', this) })
        $module.off('click.daytidyGateway', '.daytidy-booking-gateways-list li').on('click.daytidyGateway', '.daytidy-booking-gateways-list li', function()
        {
            if (isBusy()) return
            const gateway = $(this).data('gateway')
            $(this).find('input[type="radio"]').prop('checked', true)
            $module.find('.daytidy-booking-gateways-checkout-forms > li').addClass('daytidy-is-hidden')
                .filter((index, element) => element.getAttribute('data-daytidy-booking-gateway-form') === gateway
                    || element.id === `daytidy-booking-gateways-checkout-forms-${gateway}`).removeClass('daytidy-is-hidden')
            selectPaymentFooter($module[0], gateway)
        })
        $module.off('click.daytidyCoupon', '.daytidy-booking-coupon-apply').on('click.daytidyCoupon', '.daytidy-booking-coupon-apply', () => applyCoupon())
        $module.off('click.daytidyCouponRemove', '[data-daytidy-booking-coupon-remove]').on('click.daytidyCouponRemove', '[data-daytidy-booking-coupon-remove]', () => applyCoupon(''))
        $module.off('keydown.daytidyCouponRemove', '[data-daytidy-booking-coupon-remove]').on('keydown.daytidyCouponRemove', '[data-daytidy-booking-coupon-remove]', function(event)
        {
            if (event.key !== 'Enter' && event.key !== ' ') return
            event.preventDefault()
            $(this).trigger('click')
        })
        $module.off('daytidy:schedule-picker:change.daytidyBooking').on('daytidy:schedule-picker:change.daytidyBooking', syncSelectionSubmit)
        $module.off('input.daytidyBookingOptions change.daytidyBookingOptions', '.daytidy-booking-option input[type="number"], [data-daytidy-booking-quantity]')
            .on('input.daytidyBookingOptions change.daytidyBookingOptions', '.daytidy-booking-option input[type="number"], [data-daytidy-booking-quantity]', updateOptionSummary)
        $module.off('keydown.daytidyCoupon', '.daytidy-booking-coupon-code').on('keydown.daytidyCoupon', '.daytidy-booking-coupon-code', (event) =>
        {
            if (event.key !== 'Enter') return
            event.preventDefault()
            applyCoupon()
        })
        syncSelectionSubmit()

        function syncSelectionSubmit()
        {
            const $pickers = $form.find('[data-daytidy-schedule-picker]')
            if (!$pickers.length) return

            const complete = $pickers.toArray().every((picker) =>
            {
                const $picker = $(picker)
                const $inputs = $picker.find('[data-daytidy-schedule-picker-inputs] input')
                const dateName = $picker.attr('data-daytidy-schedule-picker-date-name') || ''
                const timeName = $picker.attr('data-daytidy-schedule-picker-time-name') || ''
                if (dateName && timeName)
                {
                    return Boolean($inputs.filter(`[name="${dateName}"]`).val() && $inputs.filter(`[name="${timeName}"]`).val())
                }

                const inputName = $picker.attr('data-daytidy-schedule-picker-input-name') || ''
                return Boolean(inputName && $inputs.filter(`[name="${inputName}"]`).toArray().some((input) => input.value))
            })

            $form.find('.daytidy-booking-next').prop('disabled', !complete)
        }

        async function applyCoupon(code = null)
        {
            if (isBusy()) return
            const $coupon = $module.find('.daytidy-booking-field-coupon')
            const $code = $coupon.find('.daytidy-booking-coupon-code')
            const data = new FormData()
            data.append('action', 'daytidy-apply-coupon')
            data.append('_wpnonce', $coupon.attr('data-nonce'))
            data.append('daytidy[json]', $form.find('input[name="daytidy[json]"]').val())
            data.append('daytidy[coupon]', code === null ? $code.val() : code)
            $module.find('.daytidy-booking-coupon-message, .daytidy-booking-inline-message, .daytidy-booking-message').empty()
            setBusy(true, code === null ? $coupon.find('.daytidy-booking-coupon-apply').get(0) : null)
            try
            {
                const response = await request(data)
                await replaceStep(response)
                showMessage(response.message, response.success === 1, true)
            }
            catch (error)
            {
                showMessage(error.message || error.statusText || 'Request failed.', false, true)
            }
            finally { setBusy(false) }
        }

        function updateOptionSummary()
        {
            const $list = $form.find('.daytidy-booking-options-list')
            const $summary = $form.find('.daytidy-booking-options-summary')
            if (!$list.length || !$summary.length) return

            let count = 0
            let total = 0
            $list.find('.daytidy-booking-option').each(function()
            {
                const quantity = Math.max(0, Number($(this).find('input[type="number"], [data-daytidy-booking-quantity]').val()) || 0)
                const price = Number($(this).data('daytidyOptionPrice')) || 0
                count += quantity
                total += quantity * price
            })

            const $label = $summary.find('[data-daytidy-option-label-singular]')
            const format = $list.attr('data-daytidy-price-format') || '{amount}'
            $summary.find('[data-daytidy-selected-count]').text(count)
            $label.text(count === 1 ? $label.attr('data-daytidy-option-label-singular') : $label.attr('data-daytidy-option-label-plural'))
            $summary.find('[data-daytidy-selected-total]').text(format.replace('{amount}', total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })))
        }

        async function submit(method, button)
        {
            if (isBusy()) return
            const data = new FormData($form[0])
            data.append(method === 'prev' ? 'daytidy[prev]' : 'daytidy[next]', 1)
            $module.find('.daytidy-booking-inline-message, .daytidy-booking-message').empty()
            setBusy(true, button)
            try
            {
                const response = await request(data)
                if (response.success !== 1)
                {
                    showMessage(response.message)
                    return
                }
                await replaceStep(response)
                if (response.data?.output) scrollBookingToTop($module)
                if (parseInt(response.data?.payment) === 1) markProgressStep('thankyou', 'complete')
                if (response.data?.url) setTimeout(() => window.location.replace(response.data.url), response.data.output ? 2000 : 200)
            }
            catch (error)
            {
                showMessage(error.message || error.statusText || 'Request failed.')
            }
            finally { setBusy(false) }
        }

        function request(data)
        {
            return $.ajax({ type: 'POST', url: daytidy.get('ajaxurl'), data, processData: false, contentType: false, cache: false, dataType: 'JSON' })
        }

        function markProgressStep(step, state)
        {
            const $step = $module.find(`.daytidy-booking-progress-bar-step-${step}`)
            if (!$step.length) return

            const stateClasses = 'daytidy-booking-progress-bar-step-complete daytidy-booking-progress-bar-step-current daytidy-booking-progress-bar-step-pending'

            $step
                .removeClass(stateClasses)
                .addClass(`daytidy-booking-progress-bar-step-${state}`)
                .attr('data-state', state)

            if (state === 'pending')
            {
                $step.removeClass('daytidy-booking-progress-bar-active').removeAttr('aria-current')

                return
            }

            $step.addClass('daytidy-booking-progress-bar-active')

            if (state === 'current')
            {
                $step.attr('aria-current', 'step')

                return
            }

            $step.removeAttr('aria-current')
        }

    }
}(jQuery))

export default function initBooking($, { root = document } = {})
{
    $(root).find('.daytidy-booking-module').addBack('.daytidy-booking-module').add($(root).closest('.daytidy-booking-module')).each(function()
    {
        $(this).daytidyBooking()
    })
}
