const setResourcePostboxState = ($postbox, closed) =>
{
    $postbox.toggleClass('closed', closed)
    $postbox.find('> .postbox-header .handlediv').attr('aria-expanded', closed ? 'false' : 'true')
}

export default function initResourcePostboxes($)
{
    $(document).on('click.daytidyResourcesPostboxes', '.daytidy-resource-edit-wrap .postbox .handlediv', function(e)
    {
        e.preventDefault()

        const $postbox = $(this).closest('.postbox')

        setResourcePostboxState($postbox, !$postbox.hasClass('closed'))
    })
}
