// Adds visual feedback without taking ownership of the shared busy state.
export function mountBusyFeedback(root)
{
    if (!root || root.querySelector(':scope > .daytidy-busy-feedback')) return

    const overlay = document.createElement('div')
    overlay.className = 'daytidy-busy-feedback'
    const status = document.createElement('div')
    status.className = 'daytidy-busy-feedback-status'
    status.setAttribute('role', 'status')
    status.setAttribute('aria-label', window.daytidy?.i18n?.loading || 'Loading...')
    const spinner = document.createElement('span')
    spinner.className = 'wui-spinner'
    spinner.setAttribute('aria-hidden', 'true')
    status.append(spinner)
    overlay.append(status)
    root.append(overlay)
}
