import { controller, initControllers } from './core/init-controllers'

const commandPalette = controller('command-palette', () =>
{
    const wp = window.wp
    const config = window.daytidyCommandPalette
    if (!config || !wp?.apiFetch || !wp?.data || !wp?.element) return

    const commands = wp.data.dispatch('core/commands')
    if (!commands?.registerCommandLoader) return

    const { createElement, useEffect, useState } = wp.element
    // Give the DayTidy mark the same optical padding as WordPress command icons.
    const icon = createElement(
        'svg',
        {
            viewBox: '-260 -260 2080 2080',
            fill: 'currentColor',
            'aria-hidden': true,
            focusable: false,
        },
        createElement('path', { d: 'M99.23,503.33h1181.76c80.37,0,127.54-90.65,81.19-156.31-27.04-38.3-57.29-74.18-90.35-107.24C1123.68,91.64,919.02,0,692.96,0H99.23C44.43,0,0,44.43,0,99.23v304.88c0,54.8,44.43,99.23,99.23,99.23Z' }),
        createElement('path', { d: 'M1412.28,709.13h-503.76c-54.8,0-99.23,44.43-99.23,99.23v645.15c0,63.65,59.14,111.12,121.15,96.79,332.95-76.96,581.13-375.32,581.13-731.66,0-4.17-.03-8.33-.09-12.48-.81-53.94-45.26-97.02-99.2-97.02Z' }),
        createElement('rect', { y: 709.13, width: 603.5, height: 860.43, rx: 99.56, ry: 99.56 })
    )

    function useSearchCommands({ search })
    {
        const query = search.trim()
        const [state, setState] = useState({ query: '', items: [], isLoading: false })

        useEffect(() =>
        {
            setState({ query, items: [], isLoading: Boolean(query) })
            if (!query) return

            let active = true
            const timer = window.setTimeout(() =>
            {
                wp.apiFetch({
                    path: config.path + '?search=' + encodeURIComponent(query),
                    headers: { 'X-WP-Nonce': config.nonce },
                }).then(response =>
                {
                    if (active) setState({ query, items: Array.isArray(response?.items) ? response.items : [], isLoading: false })
                }).catch(() =>
                {
                    if (active) setState({ query, items: [], isLoading: false })
                })
            }, 200)

            return () =>
            {
                active = false
                window.clearTimeout(timer)
            }
        }, [query])

        if (!query || state.query !== query) return { commands: [], isLoading: Boolean(query) }

        return {
            commands: state.items.map(item =>
            {
                const name = 'daytidy/' + item.kind + '-' + item.id
                const booking = item.kind === 'booking'
                const label = booking ? item.title : item.title + ' — ' + item.type_label

                return {
                    name,
                    label,
                    searchLabel: label + ' ' + name,
                    // Keep server-side booking matches visible in WordPress's client-side filter.
                    keywords: booking ? [query] : [],
                    icon,
                    category: 'edit',
                    callback: ({ close }) =>
                    {
                        close()
                        window.location.assign(item.url)
                    },
                }
            }),
            isLoading: state.isLoading,
        }
    }

    commands.registerCommandLoader({ name: 'daytidy/search-records', hook: useSearchCommands, category: 'edit' })
})

initControllers(null, [commandPalette])
