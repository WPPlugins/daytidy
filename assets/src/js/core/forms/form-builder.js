export default function initFormBuilder($, { root = document } = {})
{
    const conditionTypes = ['select', 'checkbox', 'radio', 'agreement']

    $(root).find('.daytidy-form-builder').addBack('.daytidy-form-builder').each(function()
    {
        const $builder = $(this)
        const name = $builder.data('name')
        const $addButton = $builder.find($('.daytidy-form-builder-add-button'))
        const $dropdown = $builder.find($('.daytidy-form-builder-field-dropdown'))
        const $poolList = $builder.find($('.daytidy-pool'))
        const template = $builder.find('.daytidy-form-builder-field-template').first().html()
        const transition = window.getComputedStyle($builder[0]).getPropertyValue('--daytidy-transition-base')
        const accordionDuration = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
            ? 0
            : Math.max(0, ...(transition.match(/[\d.]+(?:ms|s)/g) || []).map((value) => value.endsWith('ms') ? parseFloat(value) : parseFloat(value) * 1000))

        bindFormBuilder()
        refreshConditions()

        $addButton.off('click.daytidyFormBuilder').on('click.daytidyFormBuilder', () =>
        {
            const type = $dropdown.val()
            const fieldId = $builder.data('next-field')
            const html = template
                .replace(/:n:/g, name)
                .replace(/:d:/g, parseInt(fieldId))
                .replace(/:t:/g, type)

            $poolList.append(html)
            bindFormBuilder()
            $builder.data('next-field', parseInt(fieldId) + 1)
            refreshConditions()
        })

        function bindFormBuilder()
        {
            $builder.find($('.daytidy-form-builder-toggle-options')).off('click.daytidyFormBuilder').on('click.daytidyFormBuilder', function()
            {
                const $field = $(this).closest('.daytidy-form-builder-field')
                const $options = $field.children('.daytidy-pool-options')
                const $triggers = $field.find('.daytidy-form-builder-toggle-options')
                const shouldOpen = $(this).attr('aria-expanded') !== 'true'

                $options.stop(true, false)
                $triggers.attr('aria-expanded', shouldOpen ? 'true' : 'false')

                if (shouldOpen)
                {
                    if ($options.hasClass('daytidy-is-hidden'))
                    {
                        $options.removeClass('daytidy-is-hidden').hide()
                    }

                    $options.attr('aria-hidden', 'false').slideDown(accordionDuration, function()
                    {
                        $(this).removeAttr('style')
                    })
                }
                else
                {
                    $options.slideUp(accordionDuration, function()
                    {
                        $(this).addClass('daytidy-is-hidden').attr('aria-hidden', 'true').removeAttr('style')
                    })
                }
            })

            $builder.find($('.daytidy-form-builder-field-trash')).off('click.daytidyFormBuilder').on('click.daytidyFormBuilder', function()
            {
                $(this).closest('.daytidy-form-builder-field').remove()
                refreshConditions()
            })

            $builder.find($('.daytidy-form-builder-option-button')).off('click.daytidyFormBuilder').on('click.daytidyFormBuilder', function()
            {
                const $optionList = $(this).closest('.daytidy-form-builder-field').find($('.daytidy-form-builder-field-options-list'))
                const optionTemplate = $builder.find('.daytidy-form-builder-option-template').first().html()
                const nextOption = parseInt($optionList.data('next-option'))
                const html = optionTemplate
                    .replace(/:o:/g, nextOption)
                    .replace(/:d:/g, parseInt($optionList.data('field-id')))

                $optionList.append(html)
                bindFormBuilder()
                $optionList.data('next-option', nextOption + 1)
                refreshConditions()
            })

            if (typeof $.fn.sortable !== 'undefined')
            {
                $poolList.sortable({
                    handle: '.daytidy-sortable-handle',
                    update: refreshConditions
                })

                $builder.find($('.daytidy-form-builder-field-options-list')).sortable({
                    handle: '.daytidy-option-sortable-handle',
                    update: refreshConditions
                })
            }

            $builder.find($('.daytidy-option-trash')).off('click.daytidyFormBuilder').on('click.daytidyFormBuilder', function()
            {
                $(this).closest('.daytidy-form-builder-option').remove()
                refreshConditions()
            })

            $builder.find($('.daytidy-form-builder-condition-field')).off('change.daytidyFormBuilder').on('change.daytidyFormBuilder', function()
            {
                const $condition = $(this).closest('.daytidy-form-builder-condition')

                $condition.data('condition-field', valueOrEmpty($(this).val()))
                $condition.data('condition-value', '')
                refreshConditions()
            })

            $builder.find($('.daytidy-form-builder-condition-value')).off('change.daytidyFormBuilder').on('change.daytidyFormBuilder', function()
            {
                $(this).closest('.daytidy-form-builder-condition').data('condition-value', valueOrEmpty($(this).val()))
                refreshConditions()
            })

            $builder.find($('.daytidy-form-builder-field input[name$="[label]"], .daytidy-form-builder-option-value')).off('input.daytidyFormBuilder').on('input.daytidyFormBuilder', refreshConditions)
            $builder.find($('.daytidy-form-builder-field input[type="checkbox"][name$="[required]"]')).off('change.daytidyFormBuilder').on('change.daytidyFormBuilder', refreshFieldHeaders)
        }

        function refreshConditions()
        {
            fields().each(function()
            {
                const $field = $(this)
                const $condition = $field.find($('.daytidy-form-builder-condition')).first()

                if (!$condition.length)
                {
                    return
                }

                const $conditionField = $condition.find($('.daytidy-form-builder-condition-field'))
                const $conditionValue = $condition.find($('.daytidy-form-builder-condition-value'))
                const selectedField = firstFilledValue($conditionField.val(), $condition.data('condition-field'))
                const selectedValue = firstFilledValue($conditionValue.val(), $condition.data('condition-value'))
                const controllerFields = getControllerFields($field)
                let fieldIsAvailable = false

                $conditionField.empty()
                $conditionField.append($('<option />', {
                    value: '',
                    text: $conditionField.data('empty-label') || 'Always display'
                }))

                controllerFields.forEach((controller) =>
                {
                    $conditionField.append($('<option />', {
                        value: controller.id,
                        text: controller.label
                    }))

                    if (controller.id === selectedField)
                    {
                        fieldIsAvailable = true
                    }
                })

                const conditionField = fieldIsAvailable ? selectedField : ''

                $conditionField.val(conditionField)
                $condition.data('condition-field', conditionField)
                $conditionValue.toggleClass('daytidy-is-hidden', conditionField === '')

                const conditionValue = refreshConditionValues($condition, $conditionValue, conditionField, selectedValue)
                const isConditional = conditionField !== '' && conditionValue !== ''
                const feedback = !controllerFields.length
                    ? 'data-unavailable-message'
                    : conditionField && $conditionValue.find('option').length < 2
                        ? 'data-no-options-message'
                        : isConditional
                            ? 'data-active-message'
                            : 'data-available-message'

                $condition.find('.daytidy-form-builder-condition-feedback .wui-notice__message').text($condition.attr(feedback))

                $field.toggleClass('daytidy-form-builder-field-conditional', isConditional)
                $field.find($('.daytidy-form-builder-condition-indicator')).toggleClass('daytidy-is-hidden', !isConditional)
            })

            refreshFieldHeaders()
        }

        function refreshFieldHeaders()
        {
            fields().each(function()
            {
                const $field = $(this)

                $field.find($('.daytidy-form-builder-field-label-text')).text(getFieldLabel($field))
                $field.find($('.daytidy-form-builder-required-indicator')).toggleClass('daytidy-is-hidden', !fieldIsRequired($field))
            })
        }

        function refreshConditionValues($condition, $conditionValue, conditionField, selectedValue)
        {
            const controller = getControllerFields().find((field) => field.id === conditionField)
            const options = controller ? getFieldOptions(controller.$field) : []
            let valueIsAvailable = false

            $conditionValue.empty()
            $conditionValue.append($('<option />', {
                value: '',
                text: $conditionValue.data('empty-label') || 'Select value'
            }))

            options.forEach((option) =>
            {
                $conditionValue.append($('<option />', {
                    value: option.value,
                    text: option.label
                }))

                if (option.value === selectedValue)
                {
                    valueIsAvailable = true
                }
            })

            const conditionValue = valueIsAvailable ? selectedValue : ''

            $conditionValue.val(conditionValue)
            $conditionValue.prop('disabled', !conditionField || !options.length)
            $condition.data('condition-value', conditionValue)

            return conditionValue
        }

        function getControllerFields($currentField = null)
        {
            const currentFieldId = $currentField ? getFieldId($currentField) : ''
            const controllerFields = []

            fields().each(function()
            {
                const $field = $(this)
                const fieldId = getFieldId($field)
                const fieldType = getFieldType($field)

                if (!fieldId || fieldId === currentFieldId || !conditionTypes.includes(fieldType))
                {
                    return
                }

                controllerFields.push({
                    id: fieldId,
                    label: getFieldLabel($field),
                    $field
                })
            })

            return controllerFields
        }

        function getFieldOptions($field)
        {
            const fieldType = getFieldType($field)

            if (fieldType === 'agreement')
            {
                return [{ value: '1', label: 'Accepted' }]
            }

            return $field.find($('.daytidy-form-builder-option')).map(function()
            {
                const $option = $(this).find($('.daytidy-form-builder-option-value')).first()
                const value = getOptionId($option)
                const label = valueOrEmpty($option.val()).trim()

                if (!value || !label)
                {
                    return null
                }

                return { value, label }
            }).get()
        }

        function getOptionId($option)
        {
            const matches = `${$option.attr('name') || ''}`.match(/\[options\]\[([^\]]+)\]/)

            return matches ? matches[1] : ''
        }

        function getFieldLabel($field)
        {
            const label = valueOrEmpty($field.find('input[name$="[label]"]').first().val()).trim()

            if (label)
            {
                return label
            }

            return getFieldType($field)
        }

        function getFieldType($field)
        {
            return valueOrEmpty($field.find('input[type="hidden"][name$="[type]"]').first().val()).trim()
        }

        function fieldIsRequired($field)
        {
            return $field.find('input[type="checkbox"][name$="[required]"]').first().is(':checked')
        }

        function getFieldId($field)
        {
            return valueOrEmpty($field.data('field-id')).trim()
        }

        function fields()
        {
            return $poolList.children('.daytidy-form-builder-field')
        }

        function firstFilledValue(...values)
        {
            for (const value of values)
            {
                const normalized = valueOrEmpty(value)

                if (normalized !== '')
                {
                    return normalized
                }
            }

            return ''
        }

        function valueOrEmpty(value)
        {
            if (value === null || typeof value === 'undefined')
            {
                return ''
            }

            return `${value}`
        }
    })
}
