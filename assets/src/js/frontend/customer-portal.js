import DayTidy from '../core/daytidy'
const { isBusy, setBusy } = window.WebiliaUI.busy
import { notice } from '../core/ui/notices'
import { setButtonLoading } from '../core/ui/toggle'

export default function initCustomerPortal($)
{
    const daytidy = new DayTidy()
    const rootSelector = '[data-daytidy-customer-portal]'
    const messageSelector = '[data-daytidy-customer-portal-message]'

    function token($root)
    {
        return $root.attr('data-daytidy-customer-portal-token') || ''
    }

    function message($panel, response)
    {
        $panel.find(messageSelector).first().html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
    }

    function showPanel($panel)
    {
        $panel.removeClass('daytidy-is-hidden').attr('aria-hidden', 'false')
    }

    function hidePanel($panel)
    {
        $panel.addClass('daytidy-is-hidden').attr('aria-hidden', 'true')
    }

    function requestFailedMessage($root)
    {
        return $root.attr('data-daytidy-customer-portal-request-failed') || 'Request failed.'
    }

    $(document)
        .off('click.daytidyCustomerPortal', '[data-daytidy-customer-portal-send-code]')
        .on('click.daytidyCustomerPortal', '[data-daytidy-customer-portal-send-code]', function()
        {
            const $button = $(this)
            const $root = $button.closest(rootSelector)
            const $panel = $button.closest('.daytidy-customer-portal-management-panel')

            if (isBusy($button[0])) return
            setButtonLoading($button[0], true)
            setBusy($button[0], true, { controls: $button.get() })

            $.post(daytidy.get('ajaxurl'), {
                action: 'daytidy-customer-portal-send-code',
                token: token($root),
                _wpnonce: $button.attr('data-nonce')
            }).done((response) =>
            {
                if (response.success)
                {
                    hidePanel($root.find('[data-daytidy-customer-portal-verify]'))
                    const $codePanel = $root.find('[data-daytidy-customer-portal-code-panel]')
                    showPanel($codePanel)
                    message($codePanel, response)
                }
                else message($panel, response)
            }).fail(() =>
            {
                message($panel, {
                    success: 0,
                    message: requestFailedMessage($root)
                })
            }).always(() =>
            {
                setBusy($button[0], false, { controls: $button.get() })
                setButtonLoading($button[0], false)
            })
        })

    $(document)
        .off('submit.daytidyCustomerPortalCode', '[data-daytidy-customer-portal-code-form]')
        .on('submit.daytidyCustomerPortalCode', '[data-daytidy-customer-portal-code-form]', function(event)
        {
            event.preventDefault()

            const $form = $(this)
            const $root = $form.closest(rootSelector)
            const $panel = $form.closest('.daytidy-customer-portal-management-panel')

            if (isBusy($form[0])) return
            const payload = `${$form.serialize()}&action=daytidy-customer-portal-verify-code&token=${encodeURIComponent(token($root))}`
            const button = event.originalEvent?.submitter || $form.find('[type="submit"]').get(0)
            setButtonLoading(button, true)
            setBusy($form[0], true, { controls: [...$form[0].elements] })

            $.post(daytidy.get('ajaxurl'), payload)
                .done((response) =>
                {
                    if (!response.success)
                    {
                        message($panel, response)
                        return
                    }

                    hidePanel($root.find('[data-daytidy-customer-portal-code-panel]'))
                    showPanel($root.find('[data-daytidy-customer-portal-cancel-wrap]'))
                })
                .fail(() =>
                {
                    message($panel, {
                        success: 0,
                        message: requestFailedMessage($root)
                    })
                })
                .always(() =>
                {
                    setBusy($form[0], false)
                    setButtonLoading(button, false)
                })
        })

    $(document)
        .off('submit.daytidyCustomerPortalCancel', '[data-daytidy-customer-portal-cancel-form]')
        .on('submit.daytidyCustomerPortalCancel', '[data-daytidy-customer-portal-cancel-form]', function(event)
        {
            event.preventDefault()

            const $form = $(this)
            const $root = $form.closest(rootSelector)
            const $panel = $form.closest('.daytidy-customer-portal-management-panel')
            const confirmMessage = $root.attr('data-daytidy-customer-portal-confirm') || ''

            if (confirmMessage && !window.confirm(confirmMessage)) return

            if (isBusy($form[0])) return
            const payload = `${$form.serialize()}&action=daytidy-customer-portal-cancel&token=${encodeURIComponent(token($root))}`
            const button = event.originalEvent?.submitter || $form.find('[type="submit"]').get(0)
            setButtonLoading(button, true)
            setBusy($form[0], true, { controls: [...$form[0].elements] })

            $.post(daytidy.get('ajaxurl'), payload)
                .done((response) =>
                {
                    message($panel, response)
                    if (!response.success) return

                    $form.addClass('daytidy-is-hidden')
                    setTimeout(() => window.location.reload(), 1200)
                })
                .fail(() =>
                {
                    message($panel, {
                        success: 0,
                        message: requestFailedMessage($root)
                    })
                })
                .always(() =>
                {
                    setBusy($form[0], false)
                    setButtonLoading(button, false)
                })
        })
}
