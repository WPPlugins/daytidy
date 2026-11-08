// The PHP shared renderer owns the structure. Product code fills its message slot.
export function notice(message, tone = 'info', { rich = false } = {})
{
    const normalized = tone === 'error' ? 'danger' : tone
    const template = document.createElement('template')
    template.innerHTML = window.daytidy.notices[normalized] || window.daytidy.notices.info
    const element = template.content.firstElementChild
    const slot = element.querySelector('.wui-notice__message')
    if (rich) slot.replaceChildren(sanitizeMessage(message))
    else slot.textContent = message || ''
    return `<div class="wui daytidy-ui">${element.outerHTML}</div>`
}

// Rich endpoint messages contain lists/help links. Keep a small explicit allowlist;
// neither response HTML nor user-supplied attributes enter the trusted slot raw.
function sanitizeMessage(message)
{
    const template = document.createElement('template')
    template.innerHTML = String(message || '')
    const allowed = new Set(['A', 'P', 'UL', 'OL', 'LI', 'BR', 'STRONG', 'EM', 'B', 'CODE', 'SPAN'])
    for (const element of [...template.content.querySelectorAll('*')].reverse())
    {
        if (!allowed.has(element.tagName))
        {
            if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'SVG', 'MATH'].includes(element.tagName)) element.remove()
            else element.replaceWith(...element.childNodes)
            continue
        }
        const href = element.tagName === 'A' ? element.getAttribute('href') : null
        for (const attribute of [...element.attributes]) element.removeAttribute(attribute.name)
        if (href)
        {
            try
            {
                const url = new URL(href, document.baseURI)
                if (['http:', 'https:', 'mailto:'].includes(url.protocol)) element.setAttribute('href', href)
            }
            catch { /* Invalid links remain readable text. */ }
        }
    }
    return template.content
}
