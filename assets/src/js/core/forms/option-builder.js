export default function initOptionBuilder($, { root = document } = {})
{
    const noResourceMode = 'none'

    const numberValue = ($field) => parseInt($field.val(), 10) || 0

    const formatDuration = (days, hours, minutes) =>
    {
        const parts = []

        if (days) parts.push(`${days}d`)
        if (hours) parts.push(`${hours}h`)
        if (minutes) parts.push(`${minutes}m`)

        return parts.length ? `Custom duration: ${parts.join(' ')}` : 'Inherits offering duration'
    }

    const formatBuffers = (before, after) =>
    {
        const parts = []

        if (before) parts.push(`${before}m before`)
        if (after) parts.push(`${after}m after`)

        return parts.length ? `Buffers: ${parts.join(', ')}` : ''
    }

    const summaryTarget = ($settings) =>
    {
        const $modal = $settings.closest('.daytidy-option-scheduling-modal')
        const id = $modal.attr('id')

        if (!id) return $()

        return $(`[data-daytidy-option-scheduling-summary][data-daytidy-option-scheduling-modal="#${id}"]`)
    }

    const refreshSchedulingSettings = ($settings) =>
    {
        if (!$settings.length) return

        const $mode = $settings.find('.daytidy-option-resource-selection-mode').first()
        const mode = String($mode.val() || noResourceMode)
        const usesResources = mode !== noResourceMode
        const $dependent = $settings.find('[data-daytidy-resource-assignment-dependent]')

        $dependent
            .toggleClass('daytidy-is-hidden', !usesResources)
            .prop('hidden', !usesResources)
            .attr('aria-hidden', usesResources ? 'false' : 'true')
            .find(':input')
            .prop('disabled', !usesResources)

        const days = numberValue($settings.find('.daytidy-option-duration-days').first())
        const hours = numberValue($settings.find('.daytidy-option-duration-hours').first())
        const minutes = numberValue($settings.find('.daytidy-option-duration-minutes').first())
        const before = numberValue($settings.find('.daytidy-option-buffer-before').first())
        const after = numberValue($settings.find('.daytidy-option-buffer-after').first())
        const summary = [formatDuration(days, hours, minutes)]
        const buffers = formatBuffers(before, after)

        if (buffers) summary.push(buffers)
        summary.push($mode.find(':selected').text() || 'No resource required')

        if (usesResources)
        {
            const checkedResources = $settings.find('.daytidy-option-resource-checkboxes input[type="checkbox"]:checked').length
            const capacityLabel = $settings.find('.daytidy-option-capacity-behavior option:selected').text()

            summary.push(checkedResources ? `${checkedResources} eligible resources` : 'Any active resource')
            if (capacityLabel) summary.push(capacityLabel)
        }

        summaryTarget($settings).text(summary.join(' · '))
    }

    const refreshAllSchedulingSettings = () =>
    {
        $(root).find('.daytidy-option-scheduling-settings').addBack('.daytidy-option-scheduling-settings').each(function()
        {
            refreshSchedulingSettings($(this))
        })
    }

    $(root).find('.daytidy-metabox-options').addBack('.daytidy-metabox-options').each(function()
    {
        const $metabox = $(this)
        const $addButton = $metabox.find('.daytidy-options-add-option-button')
        const $optionsWrapper = $metabox.find('.daytidy-options-wrapper')
        const templateOption = $metabox.find('.daytidy-option-template').html()
        let option = $metabox.data('next-option')

        $addButton.off('click.daytidyOptions').on('click.daytidyOptions', () =>
        {
            const html = templateOption
                .replace(/:o:/g, parseInt(option))
                .replace(/daytidy_option_template/g, parseInt(option))

            $optionsWrapper.append(html)
            $(document).trigger('daytidy:offering-type:refresh')
            refreshAllSchedulingSettings()
            $(`#daytidy_offering_options_${option}_title`).focus()
            option++
        })

        $optionsWrapper
            .off('click.daytidyOptions', '.daytidy-option-remove')
            .on('click.daytidyOptions', '.daytidy-option-remove', function()
            {
                const optionId = $(this).data('option-id')

                $optionsWrapper.find(`.daytidy-option[data-option-id=${optionId}]`).remove()
            })
    })

    $(document)
        .off('change.daytidyOptionScheduling input.daytidyOptionScheduling', '.daytidy-option-scheduling-settings :input')
        .on('change.daytidyOptionScheduling input.daytidyOptionScheduling', '.daytidy-option-scheduling-settings :input', function()
        {
            refreshSchedulingSettings($(this).closest('.daytidy-option-scheduling-settings'))
        })
        .off('wui:modal:opened.daytidyOptionScheduling', '.daytidy-option-scheduling-modal')
        .on('wui:modal:opened.daytidyOptionScheduling', '.daytidy-option-scheduling-modal', function()
        {
            refreshSchedulingSettings($(this).find('.daytidy-option-scheduling-settings').first())
        })
        .off('daytidy:offering-type:refresh.daytidyOptionScheduling')
        .on('daytidy:offering-type:refresh.daytidyOptionScheduling', refreshAllSchedulingSettings)

    refreshAllSchedulingSettings()
}
