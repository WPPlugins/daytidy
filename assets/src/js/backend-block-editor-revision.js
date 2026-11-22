const config = window.daytidyBlockEditorRevision
const { apiFetch, data } = window.wp

let revision
function captureRevision()
{
    // The preloaded edit record supplies the revision of the fields opened in
    // this tab. Subsequent fetches must not rebase those edits onto a new value.
    if (revision) return
    const post = data.select('core/editor')?.getCurrentPost()
    if (String(post?.id) === String(config.id) && post[config.field]) revision = post[config.field]
}

const unsubscribe = data.subscribe(() =>
{
    captureRevision()
    if (revision) unsubscribe()
})
captureRevision()
if (revision) unsubscribe()

const restUrl = new URL(config.restUrl)
const metaboxUrl = new URL(config.metaboxUrl)
const trimRoute = route => route.replace(/\/$/, '')

apiFetch.use((options, next) =>
{
    if (!['POST', 'PUT', 'PATCH'].includes((options.method || 'GET').toUpperCase())) return next(options)
    if (!options.path && !options.url) return next(options)

    const url = new URL(options.path || options.url, window.location.href)
    if (options.path && url.origin !== window.location.origin) return next(options)
    if (!options.path && url.origin === metaboxUrl.origin && url.pathname === metaboxUrl.pathname
        && url.searchParams.has('meta-box-loader') && options.body instanceof window.FormData
        && options.body.get('post_ID') === String(config.id))
    {
        options.body.set(config.field, revision || '')
        return next(options)
    }

    const route = url.searchParams.get('rest_route') || url.pathname
    const plainRoute = options.path || url.searchParams.has('rest_route')
    const expected = plainRoute ? config.route : trimRoute(restUrl.pathname)
    if ((!options.path && url.origin !== restUrl.origin)
        || ![expected, expected + '/autosaves'].includes(trimRoute(route))) return next(options)

    const headers = { ...options.headers, [config.header]: revision || '' }
    return next({ ...options, headers })
})
