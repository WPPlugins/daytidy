export default function initTaxonomyMetabox($, context = {})
{
    const root = context.root || document

    $(root).find('[data-daytidy-readonly-taxonomy]').each(function()
    {
        const taxonomy = $(this).attr('data-daytidy-readonly-taxonomy') || ''
        if (taxonomy) $(`#${taxonomy}-adder`).addClass('daytidy-is-hidden')
    })
}
