import { controller, initControllers } from './core/init-controllers'
import { successToast } from './core/ui/toasts'
import { notice } from './core/ui/notices'

jQuery(($) =>
{
    initControllers($, [controller('ai-connections-forms', () =>
    {
        const ui = window.WebiliaUI
        if (!ui?.busy || !ui.toast) return

        const showError = (content, message) =>
        {
            content.querySelector('[data-daytidy-ai-feedback]').innerHTML = notice(message, 'danger')
        }
        let pending = false
        $(document).on('submit.daytidyAiConnections', '[data-daytidy-ai-connection-form]', async function(event)
        {
            const content = this.closest('[data-daytidy-ai-connections-content]')
            const button = event.originalEvent?.submitter || this.querySelector('button[type="submit"]')
            if (!content || !button) return

            event.preventDefault()
            if (pending) return

            const payload = new FormData(this)
            const previousFocus = document.activeElement
            const spinner = document.createElement('span')
            spinner.className = 'wui-spinner'
            spinner.setAttribute('aria-hidden', 'true')

            pending = true
            ui.busy.setBusy(button, true, { controls: [...this.elements] })
            button.prepend(spinner)

            try
            {
                const response = await fetch(this.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: payload,
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'error'
                })
                const { success, data } = await response.json()
                if (typeof success !== 'boolean' || typeof data?.message !== 'string')
                {
                    showError(content, content.dataset.requestError)
                    return
                }

                if (response.ok && typeof data.html === 'string')
                {
                    const focus = document.activeElement
                    const restoreFocus = content.contains(focus)
                        || (focus === document.body && content.contains(previousFocus))
                    content.innerHTML = data.html
                    $(document).trigger('daytidy:vertical-tabs:refresh')
                    if (restoreFocus) (content.querySelector('.daytidy-vertical-tab-contents.daytidy-is-active') || content).focus({ preventScroll: true })
                }

                if (success) successToast(data.message)
                else showError(content, data.message)
            }
            catch
            {
                showError(content, content.dataset.requestError)
            }
            finally
            {
                spinner.remove()
                ui.busy.setBusy(button, false)
                pending = false
                if (document.activeElement === document.body && this.contains(previousFocus) && this.isConnected)
                    previousFocus.focus({ preventScroll: true })
            }
        })
    })])
})
