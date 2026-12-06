export default function initSingleOfferingSettings($, context = {})
{
    const root = context.root || document
    const namespace = '.daytidySingleOffering'
    const generatedModes = ['generated', 'inherit']
    const targetModes = ['custom_target', 'disabled']

    const parsePresets = ($form) =>
    {
        const decode = (value) =>
        {
            const textarea = document.createElement('textarea')
            textarea.innerHTML = value

            return textarea.value
        }

        let value = $form.attr('data-daytidy-single-offering-presets') || '{}'

        for (let index = 0; index < 3; index++)
        {
            try
            {
                return JSON.parse(value)
            }
            catch
            {
                const decoded = decode(value)

                if (decoded === value) break

                value = decoded
            }
        }

        return {}
    }

    const parsePresetList = (value) => (value || '')
        .toString()
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean)

    const selectedPreset = ($form, presets = null) =>
    {
        const $option = $form.find('[data-daytidy-single-offering-preset] option:selected')

        if ($option.length && $option.attr('data-daytidy-single-offering-preset-mode'))
        {
            return {
                description: $option.attr('data-daytidy-single-offering-preset-summary') || '',
                mode: $option.attr('data-daytidy-single-offering-preset-mode') || '',
                target_type: $option.attr('data-daytidy-single-offering-preset-target-type') || '',
                enabled: parsePresetList($option.attr('data-daytidy-single-offering-preset-enabled')),
                order: parsePresetList($option.attr('data-daytidy-single-offering-preset-order'))
            }
        }

        const key = $form.find('[data-daytidy-single-offering-preset]').val()
        const presetData = presets || parsePresets($form)

        return presetData[key] || null
    }

    const toggleElement = ($element, active) =>
    {
        $element
            .toggleClass('daytidy-is-hidden', !active)
            .attr('aria-hidden', active ? 'false' : 'true')
    }

    const modeScope = ($element) =>
    {
        const $scope = $element.closest('[data-daytidy-single-offering-mode-scope]')

        return $scope.length ? $scope : $element.closest('form, [data-daytidy-single-offering-target-scope]')
    }

    const currentMode = ($scope) =>
    {
        const $mode = $scope.find('[data-daytidy-single-offering-mode]').first()

        return $mode.length ? ($mode.val() || 'generated').toString() : 'generated'
    }

    const toggleModePanels = ($scope) =>
    {
        if (!$scope.length) return

        const mode = currentMode($scope)
        const showGenerated = generatedModes.includes(mode)
        const showTarget = targetModes.includes(mode)

        $scope.find('[data-daytidy-single-offering-mode-panel]').each(function()
        {
            const $panel = $(this)
            const panel = $panel.attr('data-daytidy-single-offering-mode-panel')
            const active = panel === 'theme' ? mode === 'theme' : (panel === 'generated' ? showGenerated : showTarget)

            toggleElement($panel, active)
        })
    }

    const toggleTargetPanels = ($scope) =>
    {
        if (!$scope.length) return

        const targetAllowed = targetModes.includes(currentMode($scope))
        const type = $scope.find('[data-daytidy-single-offering-target-type]').val() || 'none'

        $scope.find('[data-daytidy-single-offering-target-panel]').each(function()
        {
            const $panel = $(this)
            const active = targetAllowed && $panel.attr('data-daytidy-single-offering-target-panel') === type

            toggleElement($panel, active)
        })
    }

    const updatePresetDescription = ($form, presets) =>
    {
        if (!$form.length) return

        const preset = selectedPreset($form, presets)
        const description = preset && preset.description ? preset.description : ''

        $form.find('[data-daytidy-single-offering-preset-description]').text(description)
    }

    const elementEnabledInput = ($row) =>
        $row.find('[data-daytidy-single-offering-element-enabled]').first()

    const setElementEnabled = ($row, enabled) =>
    {
        const isEnabled = Boolean(enabled)
        const $button = $row.find('[data-daytidy-single-offering-element-toggle]').first()
        const label = isEnabled
            ? ($button.attr('data-disable-label') || '')
            : ($button.attr('data-enable-label') || '')

        elementEnabledInput($row).val(isEnabled ? '1' : '0')

        $row.toggleClass('daytidy-is-disabled', !isEnabled)

        $button
            .attr('aria-pressed', isEnabled ? 'true' : 'false')
            .attr('aria-label', label)
            .attr('title', label)

        $button.find('.daytidy-single-offering-element-enable-icon')
            .toggleClass('daytidy-is-hidden', !isEnabled)

        $button.find('.daytidy-single-offering-element-disable-icon')
            .toggleClass('daytidy-is-hidden', isEnabled)
    }

    const toggleCustomTitleRow = ($checkbox) =>
    {
        const $options = $checkbox.closest('[data-daytidy-single-offering-element-options]')
        const $row = $options.find('[data-daytidy-single-offering-custom-title-row]').first()

        toggleElement($row, $checkbox.is(':checked'))
    }

    const toggleStyleOptions = ($style) =>
    {
        const $scope = modeScope($style)
        const defaultStyle = $style.attr('data-default-style') || ''
        const style = $style.val() || defaultStyle
        const generated = !defaultStyle || generatedModes.includes(currentMode($scope))

        toggleElement($scope.find('[data-daytidy-single-offering-style2-options]'), generated && style === 'style2')
    }

    const applyPreset = ($form, preset) =>
    {
        if (!$form.length || !preset) return

        if (preset.mode) $form.find('[data-daytidy-single-offering-mode]').val(preset.mode).trigger('change')
        if (preset.target_type) $form.find('[data-daytidy-single-offering-target-type]').val(preset.target_type).trigger('change')

        const enabled = Array.isArray(preset.enabled) ? preset.enabled : []
        const order = Array.isArray(preset.order) ? preset.order : []
        const $list = $form.find('[data-daytidy-single-offering-elements]')

        order.forEach((key) =>
        {
            const $row = $list.find(`[data-daytidy-single-offering-element-key="${key}"]`)
            if ($row.length) $list.append($row)
        })

        $list.find('[data-daytidy-single-offering-element]').each(function()
        {
            const $row = $(this)
            const key = $row.attr('data-daytidy-single-offering-element-key')
            const checked = enabled.includes(key)

            setElementEnabled($row, checked)
        })
    }

    const initializeElements = ($scope) =>
    {
        $scope.find('[data-daytidy-single-offering-presets]').each(function()
        {
            const $form = $(this)
            const presets = parsePresets($form)

            updatePresetDescription($form, presets)
        })

        $scope.find('[data-daytidy-single-offering-mode]').each(function()
        {
            toggleModePanels(modeScope($(this)))
        })

        $scope.find('[data-daytidy-single-offering-target-type]').each(function()
        {
            toggleTargetPanels($(this).closest('form, [data-daytidy-single-offering-target-scope]'))
        })

        $scope.find('[data-daytidy-single-offering-show-title]').each(function()
        {
            toggleCustomTitleRow($(this))
        })

        $scope.find('[data-daytidy-single-offering-style]').each(function()
        {
            toggleStyleOptions($(this))
        })

        $scope.find('[data-daytidy-single-offering-elements]').each(function()
        {
            const $list = $(this)

            $list.find('[data-daytidy-single-offering-element]').each(function()
            {
                const $row = $(this)

                setElementEnabled($row, elementEnabledInput($row).val() !== '0')
            })

            if (typeof $.fn.sortable === 'undefined' || $list.data('daytidySingleOfferingSortable')) return

            $list.sortable({
                handle: '.daytidy-single-offering-element-handle',
                items: '[data-daytidy-single-offering-element]'
            })

            $list.data('daytidySingleOfferingSortable', true)
        })
    }

    $(root)
        .off(`change${namespace}`, '[data-daytidy-single-offering-mode]')
        .on(`change${namespace}`, '[data-daytidy-single-offering-mode]', function()
        {
            const $scope = modeScope($(this))

            toggleModePanels($scope)
            toggleTargetPanels($scope)
            $scope.find('[data-daytidy-single-offering-style]').each(function()
            {
                toggleStyleOptions($(this))
            })
        })
        .off(`change${namespace}`, '[data-daytidy-single-offering-target-type]')
        .on(`change${namespace}`, '[data-daytidy-single-offering-target-type]', function()
        {
            toggleTargetPanels(modeScope($(this)))
        })
        .off(`change${namespace}`, '[data-daytidy-single-offering-preset]')
        .on(`change${namespace}`, '[data-daytidy-single-offering-preset]', function()
        {
            const $form = $(this).closest('[data-daytidy-single-offering-presets]')
            updatePresetDescription($form, parsePresets($form))
        })
        .off(`click${namespace}`, '[data-daytidy-single-offering-apply-preset]')
        .on(`click${namespace}`, '[data-daytidy-single-offering-apply-preset]', function(event)
        {
            event.preventDefault()

            const $form = $(this).closest('[data-daytidy-single-offering-presets]')

            applyPreset($form, selectedPreset($form))
        })
        .off(`click${namespace}`, '[data-daytidy-single-offering-element-toggle]')
        .on(`click${namespace}`, '[data-daytidy-single-offering-element-toggle]', function(event)
        {
            event.preventDefault()

            const $row = $(this).closest('[data-daytidy-single-offering-element]')

            setElementEnabled($row, elementEnabledInput($row).val() === '0')
        })
        .off(`change${namespace}`, '[data-daytidy-single-offering-show-title]')
        .on(`change${namespace}`, '[data-daytidy-single-offering-show-title]', function()
        {
            toggleCustomTitleRow($(this))
        })
        .off(`change${namespace}`, '[data-daytidy-single-offering-style]')
        .on(`change${namespace}`, '[data-daytidy-single-offering-style]', function()
        {
            toggleStyleOptions($(this))
        })

    initializeElements($(root))
}
