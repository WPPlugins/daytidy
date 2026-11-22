const initViewBuilder = ($) =>
{
    const updateStyleOptions = ($builder) =>
    {
        const type = $builder.find('[data-daytidy-view-type]').val()
        const $style = $builder.find('[data-daytidy-view-style]')
        const $options = $style.find('option')
        const selected = $style.val()
        const $available = $options.filter((_, option) => option.dataset.daytidyViewStyleType === type)

        $options.not($available).prop({ disabled: true, hidden: true })
        $available.prop({ disabled: false, hidden: false })

        if (!$available.filter(':selected').length)
        {
            const match = $available.get().find(option => option.value === selected)
            $style.prop('selectedIndex', (match || $available.get(0))?.index ?? -1)
        }
    }

    const updateEditorSections = ($builder) =>
    {
        const type = $builder.find('[data-daytidy-view-type]').val()
        const style = $builder.find('[data-daytidy-view-style]').val()
        const rules = $builder.data('daytidyViewSections')?.[type]
        const sections = rules?.[style] ?? rules?.default ?? []

        $builder.find('[data-daytidy-view-section]').each(function()
        {
            const visible = this.dataset.daytidyViewSection.split(' ').some(section => sections.includes(section))

            $(this).toggleClass('daytidy-is-hidden', !visible).prop('hidden', !visible)
        })
    }

    const updateTypePanels = ($builder) =>
    {
        const type = $builder.find('[data-daytidy-view-type]').val()

        $builder.find('[data-daytidy-view-panel]').each(function()
        {
            const $panel = $(this)
            const active = $panel.data('daytidyViewPanel') === type

            $panel.toggleClass('daytidy-is-hidden', !active).prop('hidden', !active)
        })

        $builder.find('[data-daytidy-view-type-card]').each(function()
        {
            const $card = $(this)
            const active = $card.data('daytidyViewTypeCard') === type

            $card.toggleClass('daytidy-is-selected', active).attr('aria-pressed', active ? 'true' : 'false')
        })
    }

    const updateDateFormat = ($builder) =>
    {
        const custom = $builder.find('[data-daytidy-date-format-mode]').val() === 'custom'
        const $settings = $builder.find('[data-daytidy-date-format-custom]')

        $settings.toggleClass('daytidy-is-hidden', !custom).prop('hidden', !custom)
    }

    const updateDateRange = ($builder) =>
    {
        $builder.find('[data-daytidy-date-range]').each(function()
        {
            const $range = $(this)
            const mode = $range.find('[data-daytidy-date-range-mode]').val()
            const fixed = mode === 'fixed'
            const relative = mode === 'relative'

            $range.find('[data-daytidy-date-range-fixed]').toggleClass('daytidy-is-hidden', !fixed).prop('hidden', !fixed)
            $range.find('[data-daytidy-date-range-relative]').toggleClass('daytidy-is-hidden', !relative).prop('hidden', !relative)
        })
    }

    const updateSessionHelp = ($builder) =>
    {
        const showHelp = $builder.find('[data-daytidy-view-session-mode]').val() === 'one'

        $builder.find('[data-daytidy-view-session-help]')
            .toggleClass('daytidy-is-hidden', !showHelp)
            .prop('hidden', !showHelp)
    }

    const updateCalendarViews = ($builder) =>
    {
        const $defaultView = $builder.find('#daytidy-view-calendar-default-view')
        const enabled = $builder
            .find('input[name$="[enabled_views][]"]:checked')
            .map(function()
            {
                return $(this).val()
            })
            .get()

        const fallback = enabled.length ? enabled[0] : 'dayGridMonth'

        $defaultView.find('option').each(function()
        {
            const $option = $(this)
            const allowed = enabled.includes($option.val())

            $option.prop('disabled', !allowed)
        })

        if ($defaultView.find('option:selected').prop('disabled'))
        {
            $defaultView.val(fallback)
        }
    }

    const refresh = ($builder) =>
    {
        updateStyleOptions($builder)
        updateTypePanels($builder)
        updateEditorSections($builder)
        updateDateFormat($builder)
        updateDateRange($builder)
        updateSessionHelp($builder)
        updateCalendarViews($builder)
    }

    $('[data-daytidy-view-builder]').each(function()
    {
        refresh($(this))
    })

    $(document)
        .off('change.daytidyViews', '[data-daytidy-view-builder] [data-daytidy-view-type]')
        .on('change.daytidyViews', '[data-daytidy-view-builder] [data-daytidy-view-type]', function()
        {
            refresh($(this).closest('[data-daytidy-view-builder]'))
        })
        .off('change.daytidyViewsStyle', '[data-daytidy-view-builder] [data-daytidy-view-style]')
        .on('change.daytidyViewsStyle', '[data-daytidy-view-builder] [data-daytidy-view-style]', function()
        {
            updateEditorSections($(this).closest('[data-daytidy-view-builder]'))
        })
        .off('click.daytidyViewsTypeCard', '[data-daytidy-view-builder] [data-daytidy-view-type-card]')
        .on('click.daytidyViewsTypeCard', '[data-daytidy-view-builder] [data-daytidy-view-type-card]', function()
        {
            const $card = $(this)
            const $builder = $card.closest('[data-daytidy-view-builder]')

            $builder.find('[data-daytidy-view-type]').val($card.data('daytidyViewTypeCard')).trigger('change')
        })
        .off('change.daytidyViewsDateFormat', '[data-daytidy-view-builder] [data-daytidy-date-format-mode]')
        .on('change.daytidyViewsDateFormat', '[data-daytidy-view-builder] [data-daytidy-date-format-mode]', function()
        {
            updateDateFormat($(this).closest('[data-daytidy-view-builder]'))
        })
        .off('change.daytidyViewsDateRange', '[data-daytidy-view-builder] [data-daytidy-date-range-mode]')
        .on('change.daytidyViewsDateRange', '[data-daytidy-view-builder] [data-daytidy-date-range-mode]', function()
        {
            updateDateRange($(this).closest('[data-daytidy-view-builder]'))
        })
        .off('change.daytidyViewsSessionMode', '[data-daytidy-view-builder] [data-daytidy-view-session-mode]')
        .on('change.daytidyViewsSessionMode', '[data-daytidy-view-builder] [data-daytidy-view-session-mode]', function()
        {
            updateSessionHelp($(this).closest('[data-daytidy-view-builder]'))
        })
        .off('change.daytidyViewsCalendarViews', '[data-daytidy-view-builder] input[name$="[enabled_views][]"]')
        .on('change.daytidyViewsCalendarViews', '[data-daytidy-view-builder] input[name$="[enabled_views][]"]', function()
        {
            updateCalendarViews($(this).closest('[data-daytidy-view-builder]'))
        })
}

export default initViewBuilder
