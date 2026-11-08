import { notice } from '../core/ui/notices'

export default function initConnect($)
{
    $(document).on('submit.daytidyConnect', '[data-daytidy-connect-license]', async function(event)
    {
        event.preventDefault()
        const form = this
        const busy = window.WebiliaUI?.busy
        if (!busy || busy.isBusy(form)) return
        const data = new FormData(form)
        data.set('action', form.dataset.action)
        busy.setBusy(form, true, { controls: [...form.elements] })
        const output = form.querySelector('[data-daytidy-connect-message]')
        output.replaceChildren()
        try
        {
            const response = await fetch(window.daytidy.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' })
            const result = await response.json()
            // The manual handlers return escaped text; treat it as text, never HTML.
            output.innerHTML = notice(result.message || form.dataset.failure, result.success ? 'success' : 'danger', { rich: true })
            if (result.data?.reload) window.location.reload()
        }
        catch
        {
            output.innerHTML = notice(form.dataset.failure, 'danger')
        }
        finally { busy.setBusy(form, false) }
    })
    $(document).on('submit.daytidyConnect', '[data-daytidy-connect-operation]', function(event)
    {
        const busy = window.WebiliaUI?.busy
        if (!busy || busy.isBusy(this)) { event.preventDefault(); return }
        busy.setBusy(this, true, { controls: [...this.elements] })
    })
}
