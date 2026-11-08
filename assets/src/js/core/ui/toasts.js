export function successToast(message)
{
    return showToast(message, 'success')
}

export function errorToast(message)
{
    return showToast(message, 'danger')
}

// Keep body-mounted shared toasts inside the independent product theme.
function showToast(message, tone)
{
    let root = document.querySelector('[data-daytidy-toast-root]')
    if (!root)
    {
        root = document.createElement('div')
        root.className = 'wui daytidy-ui'
        root.dataset.daytidyToastRoot = ''
        document.body.append(root)
    }

    // Endpoints use escaped messages; the shared toast accepts plain text only.
    const template = document.createElement('template')
    template.innerHTML = String(message || '')
    template.content.querySelectorAll('script, style').forEach((element) => element.remove())
    template.content.querySelectorAll('p, li').forEach((element) => element.append(' '))
    template.content.querySelectorAll('br').forEach((element) => element.replaceWith(' '))
    return window.WebiliaUI.toast.show(template.content.textContent.replace(/\s+/g, ' ').trim(), {
        root,
        tone,
        closeLabel: window.daytidy.i18n.dismiss_toast
    })
}
