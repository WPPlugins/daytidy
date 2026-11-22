import { notice } from '../ui/notices'

const iconClass = () => document.body.classList.contains('wp-admin') ? 'daytidy-admin-icon' : 'daytidy-fe-icon'
export default function initTaxonomyPool($, daytidy, { root = document } = {})
{
    $(root).find('.daytidy-taxonomy-pool').addBack('.daytidy-taxonomy-pool').each(function()
    {
        const $pool = $(this)
        const $addButton = $pool.find('.daytidy-taxonomy-pool-add-new-button')
        const $submitButton = $pool.find('.daytidy-taxonomy-pool-add-new-submit-button')
        const $cancelButton = $pool.find('.daytidy-taxonomy-pool-add-new-cancel-button')
        const $addWrapper = $pool.find('.daytidy-taxonomy-pool-add-new-wrapper')
        const $dropdownWrapper = $pool.find('.daytidy-taxonomy-pool-dropdown-wrapper')
        const $selectWrapper = $pool.find('.daytidy-taxonomy-pool-select-wrapper')
        const $emptyState = $pool.find('.daytidy-taxonomy-pool-empty-state-wrapper')
        const $addInputs = $addWrapper.find(':input')
        const $editableAddInputs = $addInputs.not('[type="hidden"]')
        const $nameField = $addWrapper.find('[name=daytidy_name]')
        const $message = $pool.find($pool.data('message'))
        const $successMessage = $pool.find($pool.data('success-message'))
        const $selectButton = $pool.find('.daytidy-taxonomy-pool-select-button')
        const $poolList = $pool.find('.daytidy-taxonomy-pool-list')
        const emptySelectedMessage = $pool.data('emptySelectedMessage')
        const isExpandablePool = true

        $addButton.off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', () =>
        {
            if (isExpandablePool)
            {
                const shouldOpen = !$addWrapper.hasClass('daytidy-taxonomy-pool-presenter-form-open')

                $addWrapper
                    .removeClass('daytidy-is-hidden')
                    .toggleClass('daytidy-taxonomy-pool-presenter-form-open', shouldOpen)
                $pool.toggleClass('daytidy-taxonomy-pool-presenter-form-open', shouldOpen)
                if ($pool.hasClass('daytidy-taxonomy-pool-presenter-form-open')) $nameField.focus()
                return
            }

            $addButton.toggleClass('daytidy-is-hidden')
            $addWrapper.toggleClass('daytidy-is-hidden')

            if (!$addWrapper.hasClass('daytidy-is-hidden')) $nameField.focus()
        })

        $cancelButton.off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', () =>
        {
            $editableAddInputs.val(null)
            $addWrapper.find('.daytidy-remove-image-button').trigger('click')

            if (isExpandablePool)
            {
                $pool.removeClass('daytidy-taxonomy-pool-presenter-form-open')
                $addWrapper
                    .removeClass('daytidy-taxonomy-pool-presenter-form-open')
                    .addClass('daytidy-is-hidden')
            }
            else
            {
                $addButton.toggleClass('daytidy-is-hidden')
                $addWrapper.toggleClass('daytidy-is-hidden')
            }
            $message.html(null)
        })

        $addInputs.off('keypress.daytidyTaxonomyPool').on('keypress.daytidyTaxonomyPool', function(e)
        {
            const char = e.which ? e.which : e.keyCode

            if (char !== 13) return

            e.preventDefault()
            $submitButton.trigger('click')
        })

        $submitButton.off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', () =>
        {
            if ($nameField.val().trim() === '')
            {
                $nameField.focus()
                return false
            }

            const label = $submitButton.html()
            const action = $pool.data('action')
            const data = $addInputs.serialize()

            $message.html(null)
            $submitButton.addClass('loading').html('...')

            $.ajax({
                type: 'POST',
                url: daytidy.get('ajaxurl'),
                data: `action=${action}&${data}`
            }).done((response) =>
            {
                $submitButton.removeClass('loading').html(label)

                if (response.success)
                {
                    $successMessage.html(notice(response.message, 'success', { rich: true }))
                    $cancelButton.trigger('click')
                    if (emptySelectedMessage) $emptyState.find('.daytidy-empty-state').text(emptySelectedMessage)

                    if (!response.data || !response.data.dropdown) return

                    $dropdownWrapper.find('.daytidy-decorated-select select').replaceWith(response.data.dropdown)
                    $dropdownWrapper.removeClass('daytidy-is-hidden')
                    $selectWrapper.removeClass('daytidy-is-hidden')

                    const termId = String(response.data.term_id || '')
                    const $dropdown = $dropdownWrapper.find('select')
                    if (/^[1-9]\d*$/.test(termId) && $dropdown.find('option').filter(function() { return this.value === termId }).length)
                    {
                        $dropdown.val(termId).trigger('change')
                        $selectButton.trigger('click')

                        const hasPrimary = $poolList.find('input[name$="[primary]"]').toArray().some(input => input.value === '1')
                        if (!hasPrimary) $poolList.children(`li[data-id="${termId}"]`).find('.daytidy-taxonomy-pool-primary').trigger('click')
                    }

                    if (isExpandablePool)
                    {
                        const hasSelectedTerms = $poolList.children('li').length > 0
                        $pool.removeClass('daytidy-taxonomy-pool-empty')
                        $pool.toggleClass('daytidy-taxonomy-pool-no-selection', !hasSelectedTerms)
                        $emptyState.toggleClass('daytidy-is-hidden', hasSelectedTerms)
                    }
                    else
                    {
                        $emptyState.addClass('daytidy-is-hidden')
                    }
                }
                else
                {
                    $message.html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
                }
            }).fail((jqXHR, textStatus, errorThrown) =>
            {
                $submitButton.removeClass('loading').html(label)
                $message.html(notice(errorThrown, 'danger'))
            })
        })

        $selectButton.off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', () =>
        {
            const $dropdown = $dropdownWrapper.find('select')
            const termId = $dropdown.val()
            const term = $('<span>').text($dropdown.find('option:selected').text().trim()).html()
            const name = $pool.data('field-name')
            const primaryText = $pool.data('text-primary')

            if ($poolList.find(`li[data-id=${termId}]`).length) return

            $poolList.append(`<li data-id="${termId}" class="daytidy-hover-able">
                <div class="daytidy-row">
                    <div class="daytidy-col-9">
                        <span class="daytidy-sortable-handle"><span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--move"></span></span></span>
                        ${term}
                    </div>
                    <div class="daytidy-col-3 daytidy-text-end daytidy-need-hover">
                        <input type="hidden" name="${name}[${termId}][id]" value="${termId}">
                        <input type="hidden" name="${name}[${termId}][primary]" value="0">
                        <button type="button" data-id="${termId}" class="wui-button--tertiary daytidy-button--tertiary wui-button daytidy-button wui-button--icon daytidy-button--icon daytidy-pool-primary daytidy-taxonomy-pool-primary" title="${primaryText}" aria-label="${primaryText}"><span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--checkmark-circle" aria-hidden="true"></span></span></button>
                        <button type="button" data-id="${termId}" class="wui-button--tertiary daytidy-button--tertiary wui-button daytidy-button wui-button--icon daytidy-button--icon daytidy-pool-trash daytidy-taxonomy-pool-trash" title="Remove" aria-label="Remove"><span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--delete" aria-hidden="true"></span></span></button>
                    </div>
                </div>
            </li>`)

            if (isExpandablePool)
            {
                $emptyState.addClass('daytidy-is-hidden')
                $pool.removeClass('daytidy-taxonomy-pool-no-selection')
            }

            bindPoolItems()
        })

        bindPoolItems()

        function bindPoolItems()
        {
            $poolList.find('.daytidy-taxonomy-pool-primary').off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', function()
            {
                const id = $(this).data('id')
                const $currentItem = $poolList.find(`li[data-id=${id}]`)

                $poolList.find('li').each(function()
                {
                    $(this).removeClass('daytidy-taxonomy-pool-item-primary')
                    $(this).find('input[name$="[primary]"]').val(0)
                    $(this).find('.daytidy-taxonomy-pool-primary').html(`<span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--checkmark-circle" aria-hidden="true"></span></span>`)
                })

                $currentItem.addClass('daytidy-taxonomy-pool-item-primary')
                $currentItem.find('input[name$="[primary]"]').val(1)
                $currentItem.find('.daytidy-taxonomy-pool-primary').html(`<span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--checkmark-circle" aria-hidden="true"></span></span>`)
            })

            $poolList.find('.daytidy-taxonomy-pool-trash').off('click.daytidyTaxonomyPool').on('click.daytidyTaxonomyPool', function()
            {
                const id = $(this).data('id')

                $poolList.find(`li[data-id=${id}]`).remove()

                if (isExpandablePool && !$poolList.children().length)
                {
                    $emptyState.removeClass('daytidy-is-hidden')
                    $pool.addClass('daytidy-taxonomy-pool-no-selection')
                }
            })

            if (typeof $.fn.sortable !== 'undefined')
            {
                $poolList.sortable({
                    handle: '.daytidy-sortable-handle'
                })
            }
        }
    })
}
