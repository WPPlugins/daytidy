import { notice } from '../core/ui/notices'
const { isBusy, setBusy } = window.WebiliaUI.busy
import DayTidy from '../core/daytidy'

const namespace = '.daytidyOnboarding'
const stepSelector = '[data-daytidy-onboarding-step]'
const modalSelector = '#daytidy-offering-wizard'
const initialized = new WeakSet()
const completed = new WeakSet()

const todayPlus = (days) =>
{
    const date = new Date()
    date.setDate(date.getDate() + days)

    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')

    return `${year}-${month}-${day}`
}

const activeStep = ($wizard) => Number($wizard.attr('data-daytidy-onboarding-current-step') || 1)

const setStep = ($wizard, step) =>
{
    const normalized = Math.max(1, Math.min(3, Number(step) || 1))
    const previous = Number($wizard.attr('data-daytidy-onboarding-current-step') || 0)
    const $next = $wizard.find('[data-daytidy-onboarding-next]')
    const nextLabels = {
        1: $next.attr('data-next-offering-label'),
        2: $next.attr('data-next-publish-label')
    }

    $wizard.attr('data-daytidy-onboarding-current-step', normalized)
    $wizard.find(stepSelector).addClass('daytidy-is-hidden')
    $wizard.find(`[data-daytidy-onboarding-step="${normalized}"]`).removeClass('daytidy-is-hidden')

    $wizard.find('[data-daytidy-onboarding-progress]').each(function()
    {
        const $item = jQuery(this)
        const step = Number($item.attr('data-daytidy-onboarding-progress'))
        const active = step === normalized
        $item.toggleClass('daytidy-is-active', active)
        $item.toggleClass('daytidy-is-complete', step < normalized)
        if (active) $item.attr('aria-current', 'step')
        else $item.removeAttr('aria-current')
    })

    $wizard.find('[data-daytidy-onboarding-prev]').toggleClass('daytidy-is-hidden', normalized === 1)
    $next.toggleClass('daytidy-is-hidden', normalized === 3)
    $wizard.find('[data-daytidy-onboarding-next-label]').text(nextLabels[normalized] || $next.attr('data-next-label') || '')
    $wizard.find('[data-daytidy-onboarding-submit]').toggleClass('daytidy-is-hidden', normalized !== 3)

    if (previous && previous !== normalized)
    {
        focusStep($wizard)
    }
}

const focusStep = ($wizard) =>
{
    const modal = $wizard.closest(modalSelector)[0]
    if (modal?.hidden) return
    const heading = $wizard.find(`${stepSelector}:not(.daytidy-is-hidden) h2`)[0]
    heading?.focus({ preventScroll: true })
    const scroller = modal?.querySelector('.wui-modal__body')
    if (scroller) scroller.scrollTop = 0
}

const validateSteps = ($wizard, all = false) =>
{
    const steps = all ? $wizard.find(stepSelector) : $wizard.find(`${stepSelector}:not(.daytidy-is-hidden)`)
    const controls = [...$wizard[0].elements]
    for (const step of steps)
    {
        const invalid = controls.find(control => step.contains(control) && control.willValidate && !control.validity.valid)
        if (!invalid) continue
        setStep($wizard, step.dataset.daytidyOnboardingStep)
        invalid.focus()
        invalid.reportValidity()
        return false
    }
    return true
}

const selectedUseCase = ($wizard) => $wizard.find('[data-daytidy-onboarding-use-case]:checked').first()

const updateResource = ($wizard) =>
{
    const enabled = $wizard.find('[data-daytidy-onboarding-resource-toggle]').is(':checked')
    const $dependent = $wizard.find('[data-daytidy-onboarding-resource-dependent]')

    $dependent.toggleClass('daytidy-is-hidden', !enabled)
    $dependent.find(':input').prop('disabled', !enabled)
}

const applyUseCase = ($wizard) =>
{
    let $input = selectedUseCase($wizard)
    if (!$input.length)
    {
        $input = $wizard.find('[data-daytidy-onboarding-use-case]').first()
        $input.prop('checked', true)
    }

    const title = $input.attr('data-title') || 'Offering'
    const option = $input.attr('data-option') || 'Standard'
    const resource = $input.attr('data-resource') || 'Provider'
    const resourcesEnabled = $input.attr('data-resource-enabled') === '1'
    const resourceManaged = $input.attr('data-resource-managed') === '1'
    const defaultDays = Number($input.attr('data-default-start-days') || 7)
    const durationMinutes = Number($input.attr('data-duration-minutes') || 60)

    $wizard.find('[data-daytidy-onboarding-title]').val(`My ${title}`)
    $wizard.find('[data-daytidy-onboarding-option]').val(option)
    $wizard.find('[data-daytidy-onboarding-option-label]').text($input.attr('data-option-label') || '')
    $wizard.find('[data-daytidy-onboarding-resource]').val(resource)
    $wizard.find('[data-daytidy-onboarding-resource-toggle]').prop('checked', resourcesEnabled)
    $wizard.find('[data-daytidy-onboarding-resource-row]').toggleClass('daytidy-is-hidden', !resourceManaged)
    updateResource($wizard)

    $wizard.find('#daytidy-onboarding-start-date').val(todayPlus(defaultDays))
    $wizard.find('#daytidy-onboarding-duration').val(durationMinutes)
}

const updatePayment = ($wizard) =>
{
    const offline = $wizard.find('[data-daytidy-onboarding-payment]').val() === 'offline'
    $wizard.find('[data-daytidy-onboarding-price-row]').toggleClass('daytidy-is-hidden', !offline)
    $wizard.find('[data-daytidy-onboarding-price]').prop('disabled', !offline)
}

const updatePageMode = ($wizard) =>
{
    const existing = $wizard.find('[data-daytidy-onboarding-page-mode]:checked').val() === 'existing'
    $wizard.find('[data-daytidy-onboarding-page-row]').toggleClass('daytidy-is-hidden', !existing)
    $wizard.find('[data-daytidy-onboarding-page-select]').prop('disabled', !existing).prop('required', existing)
}

const message = ($wizard, response) =>
{
    const $message = $wizard.find('[data-daytidy-onboarding-message]')
    if (!response || !response.message)
    {
        $message.empty()
        return
    }

    $message.html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
    if (!$wizard.closest(modalSelector)[0]?.hidden)
    {
        $message.attr('tabindex', '-1')[0].focus()
    }
}

const showResult = ($wizard, response) =>
{
    const data = response.data || {}
    const $modal = $wizard.closest(modalSelector)
    const $result = $modal.find('[data-daytidy-onboarding-result]')
    completed.add($modal[0])

    $wizard.addClass('daytidy-is-hidden')
    $result.removeClass('daytidy-is-hidden')
    $result.find('[data-daytidy-onboarding-result-page]').attr('href', data.page_url || '#')
    $result.find('[data-daytidy-onboarding-result-page]').toggleClass('daytidy-is-hidden', !data.page_url)
    $result.find('[data-daytidy-onboarding-result-offering]').attr('href', data.edit_url || '#')
    $result.find('[data-daytidy-onboarding-result-payments]').attr('href', data.payments_url || data.settings_url || '#')

    if (!data.page_url)
    {
        $result.find('[data-daytidy-onboarding-result-title]').text($result.attr('data-later-title') || '')
        $result.find('[data-daytidy-onboarding-result-description]').text($result.attr('data-later-description') || '')
    }

    $result.find('[data-daytidy-onboarding-result-message]').text($result.find('[data-daytidy-onboarding-result-title]').text())

    if (!$modal[0].hidden) $result.find('[data-daytidy-onboarding-result-title]')[0]?.focus()
    else window.location.reload()

    if (data.booking_module_enabled === false)
    {
        $result.find('[data-daytidy-onboarding-result-warning]').html(notice('The offering and page were created. Enable the DayTidy Booking module before testing the public booking form.', 'warning'))
    }
}

export default function initOnboarding($)
{
    const daytidy = new DayTidy()

    $('[data-daytidy-onboarding-wizard]').each(function()
    {
        if (initialized.has(this)) return
        initialized.add(this)
        const $wizard = $(this)
        applyUseCase($wizard)
        updatePayment($wizard)
        updatePageMode($wizard)
        setStep($wizard, 1)
    })

    $(document)
        .off(namespace)
        .on(`wui:modal:opened${namespace}`, modalSelector, function()
        {
            focusStep($(this).find('[data-daytidy-onboarding-wizard]'))
        })
        .on(`wui:modal:closed${namespace}`, modalSelector, function()
        {
            if (completed.has(this)) window.location.reload()
        })
        .on(`click${namespace}`, `a[href$="#daytidy-offering-wizard"]`, function(event)
        {
            const target = new URL(this.href, window.location.href)
            if (target.origin !== window.location.origin || target.pathname !== window.location.pathname || !$(modalSelector).length) return
            event.preventDefault()
            window.WebiliaUI.modal.open($(modalSelector)[0])
        })
        .on(`change${namespace}`, '[data-daytidy-onboarding-use-case]', function()
        {
            applyUseCase($(this).closest('[data-daytidy-onboarding-wizard]'))
        })
        .on(`change${namespace}`, '[data-daytidy-onboarding-resource-toggle]', function()
        {
            updateResource($(this).closest('[data-daytidy-onboarding-wizard]'))
        })
        .on(`change${namespace}`, '[data-daytidy-onboarding-payment]', function()
        {
            updatePayment($(this).closest('[data-daytidy-onboarding-wizard]'))
        })
        .on(`change${namespace}`, '[data-daytidy-onboarding-page-mode]', function()
        {
            updatePageMode($(this).closest('[data-daytidy-onboarding-wizard]'))
        })
        .on(`click${namespace}`, '[data-daytidy-onboarding-prev]', function(event)
        {
            event.preventDefault()
            const $wizard = $(this).closest('[data-daytidy-onboarding-wizard]')
            setStep($wizard, activeStep($wizard) - 1)
        })
        .on(`click${namespace}`, '[data-daytidy-onboarding-next]', function(event)
        {
            event.preventDefault()
            const $wizard = $(this).closest('[data-daytidy-onboarding-wizard]')
            if (validateSteps($wizard)) setStep($wizard, activeStep($wizard) + 1)
        })
        .on(`submit${namespace}`, '[data-daytidy-onboarding-wizard]', function(event)
        {
            event.preventDefault()
            const $wizard = $(this)

            if (isBusy($wizard[0])) return
            if (activeStep($wizard) !== 3)
            {
                if (validateSteps($wizard)) setStep($wizard, activeStep($wizard) + 1)
                return
            }

            if (!validateSteps($wizard, true)) return

            const payload = `${$($wizard[0].elements).serialize()}&action=${encodeURIComponent($wizard.attr('data-action'))}&_wpnonce=${encodeURIComponent($wizard.attr('data-nonce'))}`

            setBusy($wizard[0], true, { controls: [...$wizard[0].elements] })
            message($wizard, { success: 1, message: '' })

            $.post(daytidy.get('ajaxurl'), payload)
                .done((response) =>
                {
                    if (!response || !response.success)
                    {
                        message($wizard, response && response.message ? response : { success: 0, message: 'Request failed.' })
                        return
                    }

                    showResult($wizard, response)
                })
                .fail(() =>
                {
                    message($wizard, { success: 0, message: 'Request failed.' })
                })
                .always(() =>
                {
                    setBusy($wizard[0], false, { controls: [...$wizard[0].elements] })
                })
        })
        .on(`click${namespace}`, '[data-daytidy-onboarding-dismiss]', function(event)
        {
            event.preventDefault()
            const $button = $(this)
            const $entry = $button.closest('[data-daytidy-onboarding-entry], [data-daytidy-onboarding-wizard]')
            const redirect = $button.attr('data-redirect') || ''

            setBusy($button[0], true, { controls: $button.get() })

            $.post(daytidy.get('ajaxurl'), {
                action: 'daytidy-onboarding-dismiss',
                _wpnonce: $button.attr('data-nonce') || ''
            }).done((response) =>
            {
                if (!response || !response.success) return

                if (redirect)
                {
                    window.location.href = redirect
                    return
                }

                $entry.addClass('daytidy-is-hidden')
            }).always(() =>
            {
                setBusy($button[0], false, { controls: $button.get() })
            })
        })

    const openDeepLink = () =>
    {
        const modal = $(modalSelector)[0]
        if (!modal || window.location.hash !== modalSelector) return
        window.WebiliaUI.modal.open(modal)
        window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search)
    }
    $(window).off(`hashchange${namespace}`).on(`hashchange${namespace}`, openDeepLink)
    openDeepLink()
}
