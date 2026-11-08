export const controller = (name, init) => ({
    name,
    init
})

export const initControllers = ($, controllers, context = {}) =>
{
    controllers.forEach((item) =>
    {
        if (!item || typeof item.init !== 'function') return

        item.init($, context)
    })
}
