const selector = '[data-daytidy-offering-type-select]'

const parseLabels = ($select, attribute = 'data-daytidy-offering-type-labels') =>
{
    try
    {
        return JSON.parse($select.attr(attribute) || '{}')
    }
    catch
    {
        return {}
    }
}

const scopeFor = ($, $select) =>
{
    const $form = $select.closest('form')

    return $form.length ? $form : $('body')
}

const valueFor = (labels, key, transform = '') =>
{
    let value = labels[key] || ''

    if (transform === 'lower') value = value.toLowerCase()

    return value
}

const applyTemplate = (template, value, $target) =>
{
    return String(template || '{label}')
        .split('{label}')
        .join(value)
        .split('{count}')
        .join($target.attr('data-daytidy-offering-label-count') || '')
}

const refreshTextLabels = ($scope, labels) =>
{
    $scope.find('[data-daytidy-offering-label]').each(function()
    {
        const $target = jQuery(this)
        const key = $target.attr('data-daytidy-offering-label')
        const transform = $target.attr('data-daytidy-offering-label-transform') || ''
        const value = valueFor(labels, key, transform)

        if (!value) return

        $target.text(applyTemplate($target.attr('data-daytidy-offering-label-template'), value, $target))
    })
}

const refreshAttributeLabels = ($scope, labels) =>
{
    $scope.find('[data-daytidy-offering-label-attr]').each(function()
    {
        const $target = jQuery(this)
        const attribute = $target.attr('data-daytidy-offering-label-attr')
        const key = $target.attr('data-daytidy-offering-label-attr-key')
        const value = valueFor(labels, key)

        if (!attribute || !value) return

        $target.attr(
            attribute,
            applyTemplate($target.attr('data-daytidy-offering-label-attr-template'), value, $target)
        )
    })
}

const refreshBookingMethodLabels = ($scope, type) =>
{
    $scope.find('[data-daytidy-booking-method-labels]').each(function()
    {
        const $select = jQuery(this)
        const methods = parseLabels($select, 'data-daytidy-booking-method-labels')[type] || {}

        $select.find('option').each(function()
        {
            if (typeof methods[this.value] === 'string') jQuery(this).text(methods[this.value])
        })
    })
}

const refreshVisibility = ($scope, type) =>
{
    const $targets = $scope.find('[data-daytidy-offering-type-visible]')

    $targets.each(function()
    {
        const $target = jQuery(this)
        const types = String($target.attr('data-daytidy-offering-type-visible') || '')
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean)
        const visible = !types.length || types.includes(type)

        $target
            .toggleClass('daytidy-is-hidden', !visible)
            .prop('hidden', !visible)
            .attr('aria-hidden', visible ? 'false' : 'true')
    })

    const modalVisibility = new Map()
    $targets.find('[data-wui-modal-open]').each(function()
    {
        const modalId = jQuery(this).attr('data-wui-modal-open')
        if (!modalId) return

        const visible = !jQuery(this).parents('[data-daytidy-offering-type-visible][hidden]').length
        modalVisibility.set(modalId, (modalVisibility.get(modalId) || false) || visible)
    })

    let $controls = $targets.find(':input')
    modalVisibility.forEach((visible, modalId) =>
    {
        const modal = document.getElementById(modalId)
        if (modal) $controls = $controls.add(jQuery(modal).find(':input'))
    })

    $controls.each(function()
    {
        const $control = jQuery(this)
        const $modal = $control.closest('[data-wui-modal]')
        const hiddenByType = $control.parents('[data-daytidy-offering-type-visible][hidden]').length > 0
            || ($modal.length && modalVisibility.get($modal.attr('id')) === false)

        if (hiddenByType)
        {
            if (!$control.data('daytidyOfferingTypeHidden'))
            {
                $control.data('daytidyOfferingTypeWasDisabled', $control.prop('disabled'))
                $control.data('daytidyOfferingTypeHidden', true)
            }

            $control.prop('disabled', true)
        }
        else if ($control.data('daytidyOfferingTypeHidden'))
        {
            $control.prop('disabled', $control.data('daytidyOfferingTypeWasDisabled'))
            $control.removeData('daytidyOfferingTypeWasDisabled daytidyOfferingTypeHidden')
        }
    })
}

const isHidden = ($element) =>
{
    return !$element.length || $element.prop('hidden') || $element.hasClass('daytidy-is-hidden')
}

const refreshVerticalTabs = ($scope) =>
{
    $scope.find('.daytidy-vertical-tabs').each(function()
    {
        const $tabs = jQuery(this)
        const $contents = $tabs.siblings('.daytidy-vertical-tab-contents-wrapper')
        const $activeLink = $tabs.find('a.daytidy-is-active').first()
        const activeTarget = $activeLink.attr('href') || ''
        const $activeTab = $activeLink.closest('li')
        const $activeContent = activeTarget ? $contents.find(activeTarget) : jQuery()

        if (!isHidden($activeTab) && !isHidden($activeContent)) return

        const $nextLink = $tabs.find('li').filter(function()
        {
            return !isHidden(jQuery(this))
        }).find('a').first()

        if ($nextLink.length) $nextLink.trigger('click')
    })
}

const refreshSelect = ($, $select) =>
{
    const type = $select.val()
    const labelSets = parseLabels($select)
    const labels = labelSets[type] || {}
    const $scope = scopeFor($, $select)

    $scope.attr('data-daytidy-offering-type', type)
    $scope.find('[data-daytidy-offering-type-context]').attr('data-daytidy-offering-type', type)

    refreshTextLabels($scope, labels)
    refreshAttributeLabels($scope, labels)
    refreshBookingMethodLabels($scope, type)
    refreshVisibility($scope, type)
    refreshVerticalTabs($scope)
}

export default function initOfferingTypeLabels($, { root = document } = {})
{
    const refreshWithin = (scope) =>
    {
        $(scope).find(selector).addBack(selector).each(function()
        {
            refreshSelect($, $(this))
        })
    }

    $(document)
        .off('change.daytidyOfferingTypes', selector)
        .on('change.daytidyOfferingTypes', selector, function()
        {
            refreshSelect($, $(this))
        })
        .off('daytidy:offering-type:refresh.daytidyOfferingTypes')
        .on('daytidy:offering-type:refresh.daytidyOfferingTypes', () => refreshWithin(document))

    refreshWithin(root)
}
