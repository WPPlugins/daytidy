import initAdminBar from './frontend/admin-bar'
import { refreshScrollableContent } from './core/ui/scrollable-content'

const controllers = new Map()
const pending = new Map()
const loaded = new Set()
const nativeSelectScopes = new WeakSet()
let singleOfferingStickyInitialized = false

const initSingleOfferingStickyOffset = () =>
{
    if (!document.querySelector('.daytidy-single-offering--sticky-sidebar .daytidy-single-offering-zone-action')) return

    const update = () =>
    {
        const headers = document.querySelectorAll('#wpadminbar, #masthead, #site-header, .site-header, header, [role="banner"], .elementor-location-header, .elementor-sticky--active, .ct-header, .fusion-header-wrapper')
        const bounds = [...headers]
            .filter((header) => ['fixed', 'sticky'].includes(window.getComputedStyle(header).position))
            .map((header) => header.getBoundingClientRect())
            .filter((rect) => rect.width > 0 && rect.height > 0 && rect.bottom > 0)
            .sort((first, second) => first.top - second.top)
        let offset = 0

        for (const rect of bounds)
        {
            if (rect.top > offset + 16) continue
            offset = Math.max(offset, rect.bottom)
        }

        document.querySelectorAll('.daytidy-single-offering--sticky-sidebar .daytidy-single-offering-zone-action').forEach((sidebar) =>
        {
            sidebar.style.setProperty('--daytidy-single-offering-sticky-offset', `${Math.ceil(offset)}px`)
        })
    }

    update()
    if (singleOfferingStickyInitialized) return
    singleOfferingStickyInitialized = true
    window.addEventListener('scroll', update, { passive: true })
    window.addEventListener('resize', update)
    window.addEventListener('load', update)
}

const keepNativeSelects = ($, root) =>
{
    if (document.body.classList.contains('wp-admin')) return

    const restore = (scope) =>
    {
        if (typeof $.fn.select2 !== 'function') return

        $(scope).find('select.select2-hidden-accessible').each(function()
        {
            if ($(this).data('select2')) $(this).select2('destroy')
        })
    }

    $(root).find('.wui.daytidy-ui').addBack('.wui.daytidy-ui').each(function()
    {
        const scope = this
        restore(scope)
        if (nativeSelectScopes.has(scope)) return

        nativeSelectScopes.add(scope)
        new MutationObserver((changes) =>
        {
            if (changes.some((change) =>
                (change.type === 'attributes' && change.target.matches('select')) ||
                [...change.addedNodes].some((node) => node.nodeType === 1 && (node.matches('select, .select2-container') || node.querySelector('select.select2-hidden-accessible, .select2-container')))
            )) restore(scope)
        }).observe(scope, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] })
    })
}

const inline = (code, id) =>
{
    if (!code.length) return
    const script = document.createElement('script')
    script.id = id
    script.textContent = code.join('\n')
    document.head.append(script)
}

const loadAsset = (asset, scripts) =>
{
    const key = `${scripts ? 'script' : 'style'}:${asset.handle}`
    if (loaded.has(key)) return Promise.resolve()
    if (pending.has(key)) return pending.get(key)
    const id = `${asset.handle}-${scripts ? 'js' : 'css'}`
    // Initial WordPress assets have completed before the DOM-ready mount.
    if (document.getElementById(id))
    {
        loaded.add(key)
        return Promise.resolve()
    }
    const promise = new Promise((resolve, reject) =>
    {
        const finish = () =>
        {
            if (scripts) inline(asset.after || [], `${id}-after`)
            loaded.add(key)
            resolve()
        }
        if (scripts) inline(asset.before || [], `${id}-before`)
        if (!asset.src) return finish()
        const element = document.createElement(scripts ? 'script' : 'link')
        element.id = id
        if (scripts)
        {
            element.src = asset.src
            element.async = false
        }
        else
        {
            element.rel = 'stylesheet'
            element.href = asset.src
            element.media = asset.media || 'all'
        }
        for (const [name, value] of Object.entries(asset.attributes || {})) element.setAttribute(name, value)
        element.onload = finish
        element.onerror = () =>
        {
            element.remove()
            pending.delete(key)
            reject(new Error(`Unable to load ${asset.handle}.`))
        }
        document.head.append(element)
    })
    pending.set(key, promise)
    return promise
}

const ensureAssets = async (assets = {}) =>
{
    // WordPress media scripts need the footer templates when first introduced
    // by AJAX. Copy only inert, named media templates; never execute fragment JS.
    if (assets.media_templates)
    {
        const fragment = document.createElement('template')
        fragment.innerHTML = assets.media_templates
        for (const template of fragment.content.querySelectorAll('script[type="text/html"][id^="tmpl-"]'))
        {
            if (document.getElementById(template.id)) continue
            const element = document.createElement('script')
            element.type = 'text/html'
            element.id = template.id
            element.textContent = template.textContent
            document.body.append(element)
        }
    }
    await Promise.all((assets.styles || []).map((asset) => loadAsset(asset, false)))
    // Server manifests are dependency ordered; keep WordPress's inline setup order.
    for (const asset of assets.scripts || []) await loadAsset(asset, true)
}

const mount = async (root = document, assets = {}) =>
{
    await ensureAssets(assets)
    initSingleOfferingStickyOffset()
    const $ = window.jQuery
    for (const init of controllers.values()) init($, { root })
    keepNativeSelects($, root)
    refreshScrollableContent($, root)
    $(root).trigger('daytidy:frontend:mounted')
}

window.DayTidyFrontend = {
    mount,
    ensureAssets,
    register(name, init)
    {
        controllers.set(name, init)
    }
}

jQuery(($) =>
{
    initAdminBar($)
    mount(document)
})
