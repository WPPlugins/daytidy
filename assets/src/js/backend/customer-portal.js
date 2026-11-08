import { notice } from '../core/ui/notices'
const { setBusy } = window.WebiliaUI.busy
import DayTidy from '../core/daytidy'

export default function initCustomerPortalSettings($)
{
    const daytidy = new DayTidy()
    const rootSelector = '[data-daytidy-customer-portal-page-setup]'

    function message($root, response)
    {
        $root.find('[data-daytidy-customer-portal-page-message]').html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
    }

    function updatePageSelect($root, data)
    {
        const pageId = String(data.page_id || '')
        if (!pageId) return

        const selector = $root.attr('data-daytidy-customer-portal-page-select') || '#daytidy_customer_portal_page_id'
        const $select = $(selector)
        if (!$select.length) return

        if (!$select.find(`option[value="${pageId}"]`).length)
        {
            $select.append(new Option(data.title || pageId, pageId, true, true))
        }

        $select.val(pageId).trigger('change')
    }

    function updateViewLink($root, data)
    {
        if (!data.permalink) return

        $root.find('[data-daytidy-customer-portal-view-page]')
            .attr('href', data.permalink)
            .removeClass('daytidy-is-hidden')
    }

    function updateFallbackUrl($root, data)
    {
        if (!data.fallback_url) return

        $root.find('[data-daytidy-customer-portal-fallback-url]').text(data.fallback_url)
        $root.find('[data-daytidy-customer-portal-fallback-row]').removeClass('daytidy-is-hidden')
    }

    $(document)
        .off('click.daytidyCustomerPortalSettings', '[data-daytidy-customer-portal-create-page]')
        .on('click.daytidyCustomerPortalSettings', '[data-daytidy-customer-portal-create-page]', function(event)
        {
            event.preventDefault()

            const $button = $(this)
            const $root = $button.closest(rootSelector)

            setBusy($button[0], true, { controls: $button.get() })

            $.post(daytidy.get('ajaxurl'), {
                action: 'daytidy_customer_portal_create_page',
                _wpnonce: $button.attr('data-nonce')
            }).done((response) =>
            {
                message($root, response)
                if (!response.success || !response.data) return

                updatePageSelect($root, response.data)
                updateViewLink($root, response.data)
                updateFallbackUrl($root, response.data)
            }).fail(() =>
            {
                message($root, {
                    success: 0,
                    message: $root.attr('data-daytidy-customer-portal-request-failed') || 'Request failed.'
                })
            }).always(() =>
            {
                setBusy($button[0], false, { controls: $button.get() })
            })
        })
}
