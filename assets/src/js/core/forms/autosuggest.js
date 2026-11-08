import { getLayer } from '../ui/layers'

const iconClass = () => document.body.classList.contains('wp-admin') ? 'daytidy-admin-icon' : 'daytidy-fe-icon'

const ensureAutosuggestId = ($wrapper) =>
{
    let id = $wrapper.attr('data-daytidy-autosuggest-id')

    if (!id)
    {
        id = `daytidy-autosuggest-${Date.now()}-${Math.random().toString(36).slice(2)}`
        $wrapper.attr('data-daytidy-autosuggest-id', id)
    }

    return id
}

const autosuggestResults = ($wrapper) =>
{
    const id = ensureAutosuggestId($wrapper)
    let $results = $wrapper.find('> .daytidy-autosuggest-search > .daytidy-autosuggest-results')

    if (!$results.length)
    {
        $results = jQuery(`body > .daytidy-autosuggest-results[data-daytidy-autosuggest-owner="${id}"]`)
    }

    return $results
}

const autosuggestWrapperFromResults = ($results) =>
{
    const id = $results.attr('data-daytidy-autosuggest-owner')

    if (id)
    {
        return jQuery(`.daytidy-autosuggest[data-daytidy-autosuggest-id="${id}"]`).first()
    }

    return $results.closest('.daytidy-autosuggest')
}

const clamp = (value, min, max) => Math.min(Math.max(value, min), max)

const shouldFloatAutosuggestResults = ($wrapper) =>
{
    if ($wrapper.closest('[data-wui-modal]').length) return true

    return $wrapper.parents().toArray().some((element) =>
    {
        if (element === document.body || element === document.documentElement) return false

        const {overflowX, overflowY} = window.getComputedStyle(element)
        return [overflowX, overflowY].some((overflow) => ['hidden', 'clip', 'auto', 'scroll'].includes(overflow))
    })
}

const isRtl = ($element) =>
{
    const element = $element[0]
    if (!element) return false

    return window.getComputedStyle(element).direction === 'rtl'
}

const hideAutosuggestResults = ($wrapper) =>
{
    const $results = autosuggestResults($wrapper)
    if (!$results.length) return

    const home = $results.data('daytidyAutosuggestHome')

    $results
        .removeClass('daytidy-autosuggest-results-open daytidy-autosuggest-results-floating')
        .removeAttr('data-placement')
        .removeAttr('data-daytidy-autosuggest-owner')
        .removeAttr('style')
        .empty()

    if (home && !$results.parent().is(home))
    {
        $results.appendTo(home)
    }

    $results.removeData('daytidyAutosuggestHome')
}

const prepareAutosuggestResults = ($wrapper) =>
{
    const $results = autosuggestResults($wrapper)
    if (!$results.length) return $results

    if (!shouldFloatAutosuggestResults($wrapper)) return $results

    const id = ensureAutosuggestId($wrapper)
    const $search = $wrapper.find('> .daytidy-autosuggest-search').first()

    if (!$results.parent().is('body'))
    {
        $results.data('daytidyAutosuggestHome', $search[0])
        $results.appendTo('body')
    }

    $results
        .attr('data-daytidy-autosuggest-owner', id)
        .addClass('daytidy-autosuggest-results-floating')

    return $results
}

const positionAutosuggestResults = ($wrapper) =>
{
    if (!shouldFloatAutosuggestResults($wrapper)) return

    const $modal = $wrapper.closest('[data-wui-modal]')

    const $input = $wrapper.find('.daytidy-autosuggest-input').first()
    const $results = prepareAutosuggestResults($wrapper)
    if (!$input.length || !$results.length) return

    const rect = $input[0].getBoundingClientRect()
    const fallbackZIndex = getLayer('modal', 100000)
    const popoverZIndex = getLayer('popover', fallbackZIndex + 20)
    const modalZIndex = $modal.length ? (parseInt($modal.css('z-index'), 10) || fallbackZIndex) : 0
    const viewportPadding = 8
    const viewportWidth = window.innerWidth
    const viewportHeight = window.innerHeight
    const availableBelow = viewportHeight - rect.bottom - viewportPadding
    const availableAbove = rect.top - viewportPadding
    const minHeight = 120
    const maxResultsHeight = 220
    const placeBelow = availableBelow >= minHeight || availableBelow >= availableAbove
    const availableHeight = placeBelow ? availableBelow : availableAbove
    const maxHeight = Math.min(maxResultsHeight, Math.max(minHeight, availableHeight))
    const width = Math.min(rect.width, viewportWidth - (viewportPadding * 2))
    const preferredLeft = isRtl($wrapper) ? rect.right - width : rect.left
    const left = clamp(preferredLeft, viewportPadding, viewportWidth - width - viewportPadding)
    const top = placeBelow
        ? rect.bottom
        : clamp(rect.top - maxHeight, viewportPadding, viewportHeight - maxHeight - viewportPadding)

    $results
        .attr('data-placement', placeBelow ? 'bottom' : 'top')
        .css({
            position: 'fixed',
            top: `${top}px`,
            left: `${left}px`,
            right: 'auto',
            width: `${width}px`,
            maxHeight: `${maxHeight}px`,
            zIndex: Math.max(popoverZIndex, modalZIndex + 20)
        })
}

const addAutosuggestItem = ($wrapper, id, label) =>
{
    if (!id || $wrapper.find(`.daytidy-autosuggest-item[data-id="${id}"]`).length) return

    const name = $wrapper.data('name')
    const limit = parseInt($wrapper.data('limit'), 10) || 0
    const multiple = limit !== 1

    if (limit === 1)
    {
        $wrapper.find('.daytidy-autosuggest-item').remove()
    }
    else if (limit > 0 && $wrapper.find('.daytidy-autosuggest-item').length >= limit)
    {
        return
    }

    const $item = jQuery('<span/>', {
        class: 'daytidy-autosuggest-item',
        'data-id': id
    })

    jQuery('<span/>', {class: 'daytidy-autosuggest-item-label'}).text(label).appendTo($item)
    jQuery('<button/>', {
        type: 'button',
        class: 'daytidy-autosuggest-remove',
        'aria-label': 'Remove item'
    }).html(`<span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--dash-circle-fill" aria-hidden="true"></span></span>`).appendTo($item)
    jQuery('<input/>', {
        type: 'hidden',
        name: multiple ? `${name}[]` : name,
        value: id
    }).appendTo($item)

    $wrapper.find('.daytidy-autosuggest-selected').append($item)
    $wrapper.trigger('daytidy:autosuggest:changed')
}

const renderAutosuggestResults = ($wrapper, items) =>
{
    const $results = prepareAutosuggestResults($wrapper)
    const $list = jQuery('<ul/>')

    items.forEach((item) =>
    {
        const id = parseInt(item.id, 10)
        const label = item.label || ''

        if (!id || !label || $wrapper.find(`.daytidy-autosuggest-item[data-id="${id}"]`).length) return

        const $item = jQuery('<li/>')
        jQuery('<button/>', {
            type: 'button',
            class: 'daytidy-autosuggest-result',
            'data-id': id
        }).text(label).appendTo($item)

        $list.append($item)
    })

    $results.empty()

    if (!$list.children().length)
    {
        hideAutosuggestResults($wrapper)
        return
    }

    $results.append($list)
    positionAutosuggestResults($wrapper)
    $results.addClass('daytidy-autosuggest-results-open')
}

const repositionOpenAutosuggestResults = () =>
{
    jQuery('.daytidy-autosuggest-results-open').each(function()
    {
        const $wrapper = autosuggestWrapperFromResults(jQuery(this))
        if ($wrapper.length) positionAutosuggestResults($wrapper)
    })
}

export default function initAutosuggest($, daytidy)
{
    $(document)
        .off('input.daytidyAutosuggest', '.daytidy-autosuggest-input')
        .on('input.daytidyAutosuggest', '.daytidy-autosuggest-input', function()
        {
            const $input = $(this)
            const $wrapper = $input.closest('.daytidy-autosuggest')
            const term = $input.val().toString().trim()
            const minCharacters = parseInt($wrapper.data('min-characters'), 10) || 2
            const previousTimer = $wrapper.data('suggestTimer')

            if (previousTimer) clearTimeout(previousTimer)

            if (term.length < minCharacters)
            {
                hideAutosuggestResults($wrapper)
                return
            }

            const timer = setTimeout(() =>
            {
                const previousRequest = $wrapper.data('suggestRequest')
                if (previousRequest) previousRequest.abort()

                const request = $.ajax({
                    type: 'POST',
                    url: daytidy.get('ajaxurl'),
                    data: {
                        action: $wrapper.data('action'),
                        _wpnonce: $wrapper.data('nonce'),
                        daytidy: {
                            term,
                            source: $wrapper.data('source')
                        }
                    }
                }).done((response) =>
                {
                    const items = response && response.success && response.data && response.data.items ? response.data.items : []

                    renderAutosuggestResults($wrapper, items)
                }).fail(() =>
                {
                    hideAutosuggestResults($wrapper)
                })

                $wrapper.data('suggestRequest', request)
            }, 250)

            $wrapper.data('suggestTimer', timer)
        })
        .off('click.daytidyAutosuggest', '.daytidy-autosuggest-result')
        .on('click.daytidyAutosuggest', '.daytidy-autosuggest-result', function(e)
        {
            e.preventDefault()

            const $button = $(this)
            let $wrapper = $button.closest('.daytidy-autosuggest')

            if (!$wrapper.length)
            {
                $wrapper = autosuggestWrapperFromResults($button.closest('.daytidy-autosuggest-results'))
            }

            if (!$wrapper.length) return

            addAutosuggestItem($wrapper, parseInt($button.data('id'), 10), $button.text())
            $wrapper.find('.daytidy-autosuggest-input').val('')
            hideAutosuggestResults($wrapper)
        })
        .off('click.daytidyAutosuggest', '.daytidy-autosuggest-remove')
        .on('click.daytidyAutosuggest', '.daytidy-autosuggest-remove', function(e)
        {
            e.preventDefault()

            const $wrapper = $(this).closest('.daytidy-autosuggest')

            $(this).closest('.daytidy-autosuggest-item').remove()
            $wrapper.trigger('daytidy:autosuggest:changed')
        })
        .off('focus.daytidyAutosuggest', '.daytidy-autosuggest-input')
        .on('focus.daytidyAutosuggest', '.daytidy-autosuggest-input', function()
        {
            positionAutosuggestResults($(this).closest('.daytidy-autosuggest'))
        })
        .off('click.daytidyAutosuggestDismiss')
        .on('click.daytidyAutosuggestDismiss', function(e)
        {
            if ($(e.target).closest('.daytidy-autosuggest, .daytidy-autosuggest-results').length) return

            $('.daytidy-autosuggest').each(function()
            {
                hideAutosuggestResults($(this))
            })
        })

    $(window)
        .off('scroll.daytidyAutosuggest resize.daytidyAutosuggest')
        .on('scroll.daytidyAutosuggest resize.daytidyAutosuggest', repositionOpenAutosuggestResults)

    document.removeEventListener('scroll', repositionOpenAutosuggestResults, true)
    document.addEventListener('scroll', repositionOpenAutosuggestResults, true)
}
