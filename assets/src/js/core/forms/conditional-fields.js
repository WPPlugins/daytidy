export default function initConditionalFields($, { root = document } = {})
{
    $(root).find('.daytidy-generated-form').addBack('.daytidy-generated-form').each(function()
    {
        const $generatedForm = $(this)

        if ($generatedForm.data('daytidy-conditional-fields-initialized'))
        {
            return
        }

        $generatedForm.data('daytidy-conditional-fields-initialized', true)

        const $fields = () => $generatedForm.find($('.daytidy-generated-form-field'))

        cacheRequiredAttributes()
        evaluate()
        $generatedForm.data('daytidy-validate-visible-required-callback', validateVisibleRequired)

        $generatedForm.off('change.daytidyConditionalFields input.daytidyConditionalFields').on('change.daytidyConditionalFields input.daytidyConditionalFields', 'input, select, textarea', evaluate)

        if (parseInt($generatedForm.data('daytidy-validate-visible-required')) === 1)
        {
            bindParentSubmit()
        }

        function cacheRequiredAttributes()
        {
            $fields().find('input, select, textarea').each(function()
            {
                const $control = $(this)

                $control.data('daytidy-required', $control.prop('required') ? 1 : 0)
            })
        }

        function evaluate()
        {
            const fields = $fields().toArray()

            for (let iteration = 0; iteration < fields.length + 1; iteration++)
            {
                let changed = false

                fields.forEach((field) =>
                {
                    const $field = $(field)
                    const conditionField = valueOrEmpty($field.data('daytidy-condition-field'))
                    const conditionValue = valueOrEmpty($field.data('daytidy-condition-value'))
                    const shouldShow = !conditionField || matches(conditionField, conditionValue)

                    if (setVisibility($field, shouldShow))
                    {
                        changed = true
                    }
                })

                if (!changed)
                {
                    break
                }
            }
        }

        function matches(conditionField, conditionValue)
        {
            const $controller = findField(conditionField)

            if (!$controller.length || isHidden($controller))
            {
                return false
            }

            const controllerType = valueOrEmpty($controller.data('daytidy-field-type'))
            const value = fieldValue($controller)

            if (controllerType === 'checkbox')
            {
                return Array.isArray(value) && value.includes(conditionValue)
            }

            if (controllerType === 'agreement')
            {
                return isAccepted(value)
            }

            return valueOrEmpty(value) === conditionValue
        }

        function fieldValue($field)
        {
            const type = valueOrEmpty($field.data('daytidy-field-type'))

            if (type === 'checkbox')
            {
                return $field.find('input[type="checkbox"]:checked').map(function()
                {
                    return `${$(this).val()}`
                }).get()
            }

            if (type === 'agreement')
            {
                return $field.find('input[type="checkbox"]').is(':checked') ? '1' : ''
            }

            if (type === 'radio')
            {
                return valueOrEmpty($field.find('input[type="radio"]:checked').val())
            }

            const $control = $field.find('select, input, textarea').not('[type="hidden"]').first()

            return valueOrEmpty($control.val())
        }

        function setVisibility($field, shouldShow)
        {
            const wasHidden = isHidden($field)

            $field.toggleClass('daytidy-is-hidden', !shouldShow)
            $field.attr('aria-hidden', shouldShow ? 'false' : 'true')

            $field.find('input, select, textarea').each(function()
            {
                const $control = $(this)

                $control.prop('disabled', !shouldShow)
                $control.prop('required', shouldShow && parseInt($control.data('daytidy-required')) === 1)
            })

            return wasHidden !== !shouldShow
        }

        function validateVisibleRequired()
        {
            let firstInvalid = null

            $generatedForm.find($('.daytidy-client-error')).remove()
            $fields().removeClass('daytidy-has-errors')

            $fields().each(function()
            {
                const $field = $(this)

                if (isHidden($field) || parseInt($field.data('daytidy-field-required')) !== 1)
                {
                    return
                }

                if (fieldIsFilled($field))
                {
                    return
                }

                $field.addClass('daytidy-has-errors')
                $field.find($('.daytidy-generated-form-field-input')).append(
                    $('<div />', {
                        class: 'daytidy-input-error daytidy-client-error',
                        text: 'This field is required.'
                    })
                )

                if (!firstInvalid)
                {
                    firstInvalid = $field
                }
            })

            if (!firstInvalid)
            {
                return true
            }

            revealField(firstInvalid)
            focusField(firstInvalid)

            return false
        }

        function bindParentSubmit()
        {
            const $form = $generatedForm.closest('form')

            if (!$form.length || $form.data('daytidy-conditional-fields-submit-initialized'))
            {
                return
            }

            $form.data('daytidy-conditional-fields-submit-initialized', true)
            $form.off('click.daytidyConditionalFields', ':submit').on('click.daytidyConditionalFields', ':submit', function(evt)
            {
                if (validateGeneratedForms($form))
                {
                    return
                }

                evt.preventDefault()
                evt.stopImmediatePropagation()
            })

            $form.off('submit.daytidyConditionalFields').on('submit.daytidyConditionalFields', function(evt)
            {
                if (validateGeneratedForms($(this)))
                {
                    return
                }

                evt.preventDefault()
                evt.stopImmediatePropagation()
            })

            $form.get(0).addEventListener('invalid', function(evt)
            {
                const $field = $(evt.target).closest('.daytidy-generated-form-field')

                if (!$field.length || !$field.closest('.daytidy-generated-form[data-daytidy-validate-visible-required="1"]').length)
                {
                    return
                }

                revealField($field)
            }, true)
        }

        function validateGeneratedForms($form)
        {
            let valid = true

            $form.find('.daytidy-generated-form[data-daytidy-validate-visible-required="1"]').each(function()
            {
                const validator = $(this).data('daytidy-validate-visible-required-callback')

                if (typeof validator === 'function' && !validator())
                {
                    valid = false
                    return false
                }
            })

            return valid
        }

        function fieldIsFilled($field)
        {
            const value = fieldValue($field)

            if (Array.isArray(value))
            {
                return value.length > 0
            }

            return valueOrEmpty(value).trim() !== ''
        }

        function revealField($field)
        {
            const $tab = $field.closest('.daytidy-vertical-tab-contents')

            if ($tab.length && $tab.attr('id'))
            {
                $(`.daytidy-vertical-tabs a[href="#${$tab.attr('id')}"]`).trigger('click')
            }

            const $details = $field.closest('details')

            if ($details.length)
            {
                $details.prop('open', true)
            }
        }

        function focusField($field)
        {
            $field[0].scrollIntoView({ behavior: 'smooth', block: 'center' })
            $field.find('input, select, textarea').not(':disabled').first().trigger('focus')
        }

        function findField(fieldId)
        {
            return $generatedForm.find(`[data-daytidy-field-id="${fieldId}"]`).first()
        }

        function isHidden($field)
        {
            return $field.hasClass('daytidy-is-hidden') || $field.attr('aria-hidden') === 'true'
        }

        function isAccepted(value)
        {
            return value === '1' || value === 1 || value === true || value === 'yes' || value === 'on'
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
