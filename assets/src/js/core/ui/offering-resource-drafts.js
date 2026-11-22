import { notice } from './notices'

const resourceInput = (row, suffix) => row.querySelector(`[name$="[${suffix}]"]`)

const hasDuplicateName = (modal, editor) =>
{
    const name = resourceInput(modal, 'name').value.trim().toLocaleLowerCase()
    for (const row of editor.querySelectorAll('.daytidy-offering-resource-row:not(.daytidy-resource-draft)'))
    {
        if (row === modal || row.querySelector('[name$="[_delete]"]:checked')) continue
        if (resourceInput(row, 'name')?.value.trim().toLocaleLowerCase() === name) return true
    }

    for (const draft of document.querySelectorAll('.daytidy-offering-resource-modal[data-daytidy-resource-draft-owner]'))
    {
        if (draft === modal || draft.dataset.daytidyResourceDraftOwner !== editor.dataset.daytidyResourceModalId) continue
        if (resourceInput(draft, 'name')?.value.trim().toLocaleLowerCase() === name) return true
    }

    return false
}

const showValidationError = (modal, input, message) =>
{
    modal.querySelector('.daytidy-resource-validation').innerHTML = notice(message, 'danger')
    input.setAttribute('aria-invalid', 'true')
    for (let step = input.closest('details'); step; step = step.parentElement.closest('details')) step.open = true
    input.focus()
}

const validateResource = (modal, editor) =>
{
    modal.querySelector('.daytidy-resource-validation').replaceChildren()
    modal.querySelectorAll('[aria-invalid="true"]').forEach(input => input.removeAttribute('aria-invalid'))

    const name = resourceInput(modal, 'name')
    const type = resourceInput(modal, 'type')
    const capacity = resourceInput(modal, 'capacity')
    name.value = name.value.trim()
    if (!name.value || !type.value || !capacity.value || Number(capacity.value) < 1)
    {
        showValidationError(modal, !name.value ? name : (!type.value ? type : capacity), editor.dataset.daytidyResourceRequiredError)
        return false
    }

    if (hasDuplicateName(modal, editor))
    {
        showValidationError(modal, name, editor.dataset.daytidyResourceDuplicateError)
        return false
    }

    for (const table of modal.querySelectorAll('.daytidy-resource-schedule-table'))
    {
        for (const row of table.querySelectorAll('tbody tr'))
        {
            const start = resourceInput(row, 'starts_at')
            const end = resourceInput(row, 'ends_at')
            if (!start || !end) continue
            const isException = table.classList.contains('daytidy-resource-exceptions-table')
            const active = row.querySelector('input[type="checkbox"][name$="[active]"]')
            const hasOtherValues = Boolean(resourceInput(row, 'capacity')?.value.trim())
                || (active && !active.checked)
                || (isException && (Boolean(resourceInput(row, 'reason')?.value.trim())
                    || resourceInput(row, 'type')?.value !== table.dataset.daytidyResourceDefaultType))
            if (!start.value && !end.value && !hasOtherValues) continue
            if (start.value && end.value) continue
            showValidationError(modal, start.value ? end : start, editor.dataset.daytidyResourceHoursError)
            return false
        }
    }

    return true
}

const resetNewResource = (modal) =>
{
    modal.querySelector('.daytidy-resource-validation').replaceChildren()
    modal.querySelectorAll('[aria-invalid="true"]').forEach(input => input.removeAttribute('aria-invalid'))
    modal.querySelectorAll('.daytidy-autosuggest-selected .daytidy-autosuggest-item').forEach(item => item.remove())
    const imageRemove = modal.querySelector('.daytidy-remove-image-button:not(.daytidy-is-hidden)')
    if (imageRemove) imageRemove.click()
    for (const input of modal.querySelectorAll('input, select, textarea'))
    {
        if (!input.name?.startsWith('daytidy[resource_groups][resources]')) continue
        if (input.type === 'checkbox' || input.type === 'radio') input.checked = input.defaultChecked
        else if (input.tagName === 'SELECT')
        {
            for (const option of input.options) option.selected = option.defaultSelected
        }
        else input.value = input.defaultValue
    }
}

const snapshotPanel = modal =>
{
    const panel = modal.querySelector('.wui-modal__panel').cloneNode(true)
    const controls = modal.querySelectorAll('input, select, textarea')
    const copies = panel.querySelectorAll('input, select, textarea')
    controls.forEach((input, index) =>
    {
        const copy = copies[index]
        if (input.type === 'checkbox' || input.type === 'radio') copy.checked = input.checked
        else if (input.tagName === 'SELECT')
        {
            Array.from(input.options).forEach((option, optionIndex) => { copy.options[optionIndex].selected = option.selected })
        }
        else if (input.type !== 'file') copy.value = input.value
    })
    return panel
}

export const removeSavedResourceDrafts = form =>
{
    form.querySelectorAll('[data-daytidy-resource-draft]:not(.daytidy-is-hidden)').forEach(card =>
    {
        document.getElementById(card.dataset.daytidyResourceDraft)?.remove()
        card.remove()
    })
}

export default function initOfferingResourceDrafts($, root = document)
{
    $(root).find('.daytidy-metabox-offering-resources').addBack('.daytidy-metabox-offering-resources').each(function()
    {
        const editor = this
        if (editor.dataset.daytidyResourceDraftsReady) return
        editor.dataset.daytidyResourceDraftsReady = '1'

        $(editor).on('change.daytidyOfferingResourceDrafts', '.daytidy-offering-resource-delete-control input[type="checkbox"]', function()
        {
            const control = this.closest('.daytidy-offering-resource-delete-control')
            const tooltip = this.checked ? control.dataset.daytidyPendingDeleteTooltip : control.dataset.daytidyDeleteTooltip
            control.title = tooltip
            this.title = tooltip
            this.setAttribute('aria-label', this.checked ? control.dataset.daytidyUndoDeleteLabel : control.dataset.daytidyDeleteTooltip)
        })

        // The modal validates new resources when staged. Saved rows are edited
        // directly in the form, so validate them before either save handler runs.
        editor.closest('form')?.addEventListener('submit', event =>
        {
            for (const row of editor.querySelectorAll('.daytidy-offering-resource-row'))
            {
                if (!(Number(resourceInput(row, 'id')?.value) > 0) ||
                    resourceInput(row, 'name')?.disabled ||
                    row.querySelector('[name$="[_delete]"]:checked')) continue
                if (validateResource(row, editor)) continue

                event.preventDefault()
                event.stopImmediatePropagation()
                return
            }
        }, true)

        const baseId = editor.dataset.daytidyResourceModalId
        const baseModal = document.getElementById(baseId)
        const draftTemplate = editor.querySelector('[data-daytidy-resource-draft-template]')
        const list = editor.querySelector('.daytidy-offering-resource-list')
        if (!baseModal || !draftTemplate || !list) return

        const initialIndex = Number(editor.dataset.daytidyResourceNextIndex)
        let nextIndex = initialIndex
        const modalTemplate = baseModal.outerHTML
        const draftSnapshots = new WeakMap()

        const belongsToEditor = modal => editor.isConnected && (modal?.id === baseId || modal?.dataset.daytidyResourceDraftOwner === baseId)

        $(document).on('keydown.daytidyOfferingResourceDrafts', '.daytidy-offering-resource-modal', function(event)
        {
            if (!belongsToEditor(this) || event.key !== 'Enter' || event.isDefaultPrevented() || event.originalEvent?.isComposing) return
            if (!event.target.matches('input:not([type="file"], [type="checkbox"], [type="radio"], [type="submit"], [type="button"], [type="reset"])')) return

            event.preventDefault()
            if (!event.repeat && !event.target.matches('.daytidy-autosuggest-input')) this.querySelector('[data-daytidy-stage-resource]')?.click()
        })

        $(document).on('click.daytidyOfferingResourceDrafts', '.daytidy-offering-resource-modal [data-daytidy-stage-resource]', function()
        {
            const modal = this.closest('.daytidy-offering-resource-modal')
            if (!belongsToEditor(modal) || !validateResource(modal, editor)) return

            const name = resourceInput(modal, 'name').value
            if (modal.id === baseId)
            {
                const index = nextIndex++
                const draftId = `${baseId}-draft-${index}`
                modal.id = draftId
                modal.dataset.daytidyResourceDraftOwner = baseId
                modal.querySelector('.wui-modal__panel').setAttribute('aria-labelledby', `${draftId}-title`)
                modal.querySelector('.wui-modal__header h2').id = `${draftId}-title`
                modal.querySelector('.wui-modal__header h2').textContent = editor.dataset.daytidyResourceEditTitle
                modal.querySelector('[data-daytidy-stage-resource]').textContent = editor.dataset.daytidyResourceUpdateLabel

                const card = draftTemplate.cloneNode(true)
                card.removeAttribute('data-daytidy-resource-draft-template')
                card.removeAttribute('aria-hidden')
                card.classList.remove('daytidy-is-hidden')
                card.dataset.daytidyResourceDraft = draftId
                card.querySelector('[data-daytidy-resource-draft-name]').textContent = name
                card.querySelector('[data-wui-modal-open]').dataset.wuiModalOpen = draftId
                list.insertBefore(card, draftTemplate)

                const newIndex = nextIndex
                const freshMarkup = modalTemplate
                    .replaceAll(`daytidy[resource_groups][resources][${initialIndex}]`, `daytidy[resource_groups][resources][${newIndex}]`)
                    .replaceAll(`daytidy-offering-resource-${initialIndex}-`, `daytidy-offering-resource-${newIndex}-`)
                document.body.insertAdjacentHTML('beforeend', freshMarkup)
            }
            else
            {
                const card = list.querySelector(`[data-daytidy-resource-draft="${modal.id}"]`)
                if (card) card.querySelector('[data-daytidy-resource-draft-name]').textContent = name
                modal.dataset.daytidyResourceCommitted = '1'
            }

            window.WebiliaUI.modal.close(modal)
        })

        $(editor).on('click.daytidyOfferingResourceDrafts', '[data-daytidy-remove-resource-draft]', function()
        {
            const card = this.closest('[data-daytidy-resource-draft]')
            document.getElementById(card.dataset.daytidyResourceDraft)?.remove()
            card.remove()
        })

        $(document).on('wui:modal:closed.daytidyOfferingResourceDrafts', '.daytidy-offering-resource-modal', function()
        {
            if (!belongsToEditor(this)) return
            if (this.id === baseId) resetNewResource(this)
            else if (this.dataset.daytidyResourceDraftOwner === baseId)
            {
                if (!this.dataset.daytidyResourceCommitted && draftSnapshots.has(this))
                {
                    this.querySelector('.wui-modal__panel').replaceWith(draftSnapshots.get(this))
                }
                delete this.dataset.daytidyResourceCommitted
                draftSnapshots.delete(this)
            }
        })

        $(document).on('wui:modal:opened.daytidyOfferingResourceDrafts', '.daytidy-offering-resource-modal', function()
        {
            if (!belongsToEditor(this)) return
            if (this.dataset.daytidyResourceDraftOwner === baseId) draftSnapshots.set(this, snapshotPanel(this))
        })
    })
}
