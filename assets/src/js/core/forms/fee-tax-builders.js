const textOrDefault = (value, fallback) =>
{
    const text = String(value === undefined || value === null ? '' : value).trim()
    return text === '' ? fallback : text
}

const summaryNumber = (value) =>
{
    let text = textOrDefault(value, '0')

    if (/^-?\d+(\.\d+)?$/.test(text))
    {
        text = text.replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '')
    }

    return text === '' || text === '-0' ? '0' : text
}

const selectedOptionText = ($select) =>
{
    const optionText = textOrDefault($select.find('option:selected').text(), '')
    return optionText || textOrDefault($select.val(), '')
}

const refreshFeeHeader = ($fee) =>
{
    const label = textOrDefault($fee.find('.daytidy-fees-builder-label').val(), $fee.data('empty-label') || 'Fee')
    const amount = summaryNumber($fee.find('.daytidy-fees-builder-amount').val())
    const type = selectedOptionText($fee.find('.daytidy-fees-builder-type'))

    $fee.find('.daytidy-fees-builder-label-text').text(label)
    $fee.find('.daytidy-fees-builder-summary').text(`${amount}: ${type}`)
}

const refreshTaxHeader = ($tax) =>
{
    const label = textOrDefault($tax.find('.daytidy-taxes-builder-label').val(), $tax.data('empty-label') || 'Tax')
    const rate = summaryNumber($tax.find('.daytidy-taxes-builder-rate').val())

    $tax.find('.daytidy-taxes-builder-label-text').text(label)
    $tax.find('.daytidy-taxes-builder-summary').text(`${rate}%`)
}

const initBuilder = (
    $,
    selector,
    addSelector,
    itemSelector,
    templateSelector,
    counterKey,
    namespace,
    refreshHeader,
    watchedFieldsSelector
) =>
{
    $(selector).each(function()
    {
        const $builder = $(this)
        const name = $builder.data('name')
        const $addButton = $builder.find(addSelector)
        const $poolList = $builder.find('.daytidy-pool')
        const template = $builder.find(templateSelector).html()
        const hasSortable = typeof $.fn.sortable !== 'undefined'
        const toggleSelector = `.${selector.substring(1)}-toggle-options`

        $builder.find(itemSelector).each(function()
        {
            refreshHeader($(this))
        })

        $builder
            .off(`input.${namespace} change.${namespace}`, watchedFieldsSelector)
            .on(`input.${namespace} change.${namespace}`, watchedFieldsSelector, function()
            {
                refreshHeader($(this).closest(itemSelector))
            })
            .off(`click.${namespace}`, toggleSelector)
            .on(`click.${namespace}`, toggleSelector, function()
            {
                $(this).closest(itemSelector)
                    .find('.daytidy-pool-options').toggleClass('daytidy-is-hidden')
            })
            .off(`click.${namespace}`, '.daytidy-pool-trash')
            .on(`click.${namespace}`, '.daytidy-pool-trash', function()
            {
                $(this).closest(itemSelector).remove()
            })

        if (hasSortable && !$poolList.sortable('instance'))
        {
            $poolList.sortable({
                handle: '.daytidy-sortable-handle'
            })
        }

        $addButton.off(`click.${namespace}`).on(`click.${namespace}`, () =>
        {
            const itemId = $builder.data(counterKey)
            const html = template
                .replace(/:n:/g, name)
                .replace(/:d:/g, parseInt(itemId, 10))

            const $item = $(html)
            $poolList.append($item)
            $item.filter(itemSelector).each(function()
            {
                refreshHeader($(this))
            })
            if (hasSortable) $poolList.sortable('refresh')
            $builder.data(counterKey, parseInt(itemId, 10) + 1)
        })
    })
}

export default function initFeeTaxBuilders($)
{
    initBuilder(
        $,
        '.daytidy-fees-builder',
        '.daytidy-fees-builder-add-button',
        '.daytidy-fees-builder-fee',
        '.daytidy-fees-builder-fee-template',
        'next-fee',
        'daytidyFeesBuilder',
        refreshFeeHeader,
        '.daytidy-fees-builder-label, .daytidy-fees-builder-type, .daytidy-fees-builder-amount'
    )

    initBuilder(
        $,
        '.daytidy-taxes-builder',
        '.daytidy-taxes-builder-add-button',
        '.daytidy-taxes-builder-tax',
        '.daytidy-taxes-builder-tax-template',
        'next-tax',
        'daytidyTaxesBuilder',
        refreshTaxHeader,
        '.daytidy-taxes-builder-label, .daytidy-taxes-builder-rate'
    )
}
