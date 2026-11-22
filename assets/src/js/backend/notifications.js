import { notice } from '../core/ui/notices'
import { setElementHidden } from '../core/ui/toggle'
import DayTidy from '../core/daytidy'

jQuery(document).ready(($) =>
{
    const daytidy = new DayTidy()

    const toggleEnabledOptions = ($editor) =>
    {
        const enabled = $editor.find('#daytidy-notification-enabled').is(':checked')

        setElementHidden($editor.find('.daytidy-notification-enabled-options'), !enabled)
        setElementHidden($editor.find('.daytidy-notification-disabled-notice'), enabled)
    }

    const toggleActiveOptions = ($context) =>
    {
        const active = $context.find('.daytidy-notification-active input[type=checkbox]').is(':checked')

        $context.find('.daytidy-notification-active-options').toggleClass('daytidy-is-hidden', !active)
        $context.find('.daytidy-notification-active-alert').toggleClass('daytidy-is-hidden', active)

        const tabId = $context.attr('aria-labelledby')
        const $tab = $context.closest('.daytidy-notification-editor').find('[role=tab]').filter(function()
        {
            return this.id === tabId
        })

        setElementHidden($tab.find('.daytidy-notification-tab-enabled'), !active)
    }

    const recipientModalForSettings = ($settings) =>
    {
        const target = $settings.find('[data-wui-modal-open]').first().attr('data-wui-modal-open')

        return target ? $(target) : $()
    }

    const recipientSettingsForElement = ($element) =>
    {
        const $settings = $element.closest('.daytidy-notification-recipient-settings')
        if ($settings.length) return $settings

        const $modal = $element.closest('.daytidy-notification-recipient-modal')
        const id = $modal.attr('id')

        if (!id) return $()

        return $(`[aria-controls="${id}"], [data-wui-modal-open="#${id}"]`).first().closest('.daytidy-notification-recipient-settings')
    }

    const recipientFieldsScope = ($settings) =>
    {
        const $modal = recipientModalForSettings($settings)

        return $settings.add($modal)
    }

    const refreshRecipientSummary = ($settings) =>
    {
        if (!$settings.length) return

        const $scope = recipientFieldsScope($settings)
        const userCount = $scope.find('.daytidy-autosuggest-item').length
        const roleCount = $scope.find('.daytidy-notification-role-checkboxes input[type=checkbox]:checked').length
        const emailValue = $scope.find('.daytidy-notification-picker-emails textarea').val()
        const emails = emailValue ? emailValue.toString().trim() : ''
        const emailCount = emails ? emails.split(/[\s,]+/).filter(Boolean).length : 0
        const parts = []

        if (userCount) parts.push(`${userCount} ${userCount === 1 ? 'user' : 'users'}`)
        if (roleCount) parts.push(`${roleCount} ${roleCount === 1 ? 'role' : 'roles'}`)
        if (emailCount) parts.push(`${emailCount} custom ${emailCount === 1 ? 'email' : 'emails'}`)

        $settings.find('> .daytidy-notification-recipient-summary').text(parts.length ? parts.join(', ') : 'No extra recipients selected.')
    }

    const attachmentFilename = (attachment) =>
    {
        if (attachment.filename) return attachment.filename
        if (attachment.url)
        {
            const parts = attachment.url.split('/')
            const filename = parts.pop()

            if (filename) return filename
        }

        return attachment.title || `Attachment #${attachment.id}`
    }

    const appendAttachment = ($wrapper, name, attachment) =>
    {
        const filename = attachmentFilename(attachment)
        const $item = $('<li/>', {
            class: 'daytidy-notification-attachment daytidy-list-row',
            'data-id': attachment.id
        })

        $('<input/>', {
            type: 'hidden',
            name: `${name}[]`,
            value: attachment.id
        }).appendTo($item)

        $('<a/>', {
            href: attachment.url || '#',
            class: 'daytidy-notification-attachment-preview daytidy-list-row-primary',
            'data-id': attachment.id
        }).text(filename).appendTo($item)

        $('<button/>', {
            type: 'button',
            class: 'wui-button--icon daytidy-button--icon wui-button--tertiary daytidy-button--tertiary wui-button daytidy-button daytidy-pool-trash daytidy-notification-attachment-remove',
            'aria-label': `Remove ${filename}`
        }).html('<span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--delete" aria-hidden="true"></span></span>').appendTo($item)

        $wrapper.find('ul').append($item)
        syncAttachmentEmptyState($wrapper)
    }

    const syncAttachmentEmptyState = ($wrapper) =>
    {
        const $list = $wrapper.find('.daytidy-notification-attachment-list')
        const hasAttachments = $list.children('.daytidy-notification-attachment').length > 0

        $list.find('.daytidy-notification-attachment-empty-message').toggleClass('daytidy-is-hidden', hasAttachments)
    }

    const openAttachmentModal = (attachmentId) =>
    {
        const frame = wp.media({
            title: 'Attachment',
            multiple: false,
            button: {
                text: 'Close'
            }
        })

        frame.on('open', () =>
        {
            const attachment = wp.media.attachment(attachmentId)
            const selection = frame.state().get('selection')

            attachment.fetch()
            selection.add(attachment)
        })

        frame.open()
    }

    $('.daytidy-notification-editor').each(function()
    {
        const $editor = $(this)

        toggleEnabledOptions($editor)
        $editor.find('.daytidy-vertical-tab-contents').each(function()
        {
            toggleActiveOptions($(this))
        })
    })

    $(document).on('change', '#daytidy-notification-enabled', function()
    {
        toggleEnabledOptions($(this).closest('.daytidy-notification-editor'))
    })

    $(document).on('change', '.daytidy-notification-active input[type=checkbox]', function()
    {
        toggleActiveOptions($(this).closest('.daytidy-vertical-tab-contents'))
    })

    $(document).on('wui:modal:closed', '.daytidy-notification-recipient-modal', function()
    {
        refreshRecipientSummary(recipientSettingsForElement($(this)))
    })

    $(document).on('change input', '.daytidy-notification-recipient-settings input, .daytidy-notification-recipient-settings textarea, .daytidy-notification-recipient-modal input, .daytidy-notification-recipient-modal textarea', function()
    {
        refreshRecipientSummary(recipientSettingsForElement($(this)))
    })

    $(document).on('daytidy:autosuggest:changed', '.daytidy-notification-recipient-settings .daytidy-autosuggest, .daytidy-notification-recipient-modal .daytidy-autosuggest', function()
    {
        refreshRecipientSummary(recipientSettingsForElement($(this)))
    })

    $(document).on('input', '.daytidy-notification-placeholder-search', function()
    {
        const term = $(this).val().toString().toLowerCase()
        const $wrapper = $(this).closest('.daytidy-notification-placeholder-wrapper')
        let visible = 0

        $wrapper.find('.daytidy-notification-placeholder-group').each(function()
        {
            const $group = $(this)
            let groupVisible = 0

            $group.find('.daytidy-notification-placeholder-item').each(function()
            {
                const $item = $(this)
                const matched = !term || $item.text().toLowerCase().includes(term)

                $item.toggleClass('daytidy-is-hidden', !matched)
                if (matched) groupVisible++
            })

            $group.toggleClass('daytidy-is-hidden', groupVisible === 0)
            visible += groupVisible
        })

        $wrapper.find('.daytidy-notification-placeholder-empty').toggleClass('daytidy-is-hidden', visible !== 0)
    })

    $(document).on('click', '.daytidy-notification-attachment-add', function(e)
    {
        e.preventDefault()

        const $button = $(this)
        const $wrapper = $button.closest('.daytidy-notification-attachments')
        const name = $wrapper.data('name')

        const frame = wp.media({
            title: 'Select attachments',
            multiple: true,
            button: {
                text: 'Use attachments'
            }
        })

        frame.on('select', () =>
        {
            frame.state().get('selection').each((attachment) =>
            {
                const data = attachment.toJSON()

                appendAttachment($wrapper, name, data)
            })
        })

        frame.open()
    })

    $(document).on('click', '.daytidy-notification-attachment-preview', function(e)
    {
        e.preventDefault()

        openAttachmentModal($(this).data('id'))
    })

    $(document).on('click', '.daytidy-notification-attachment-remove', function(e)
    {
        e.preventDefault()

        const $wrapper = $(this).closest('.daytidy-notification-attachments')

        $(this).closest('.daytidy-notification-attachment').remove()
        syncAttachmentEmptyState($wrapper)
    })

    $(document).on('click', '.daytidy-notification-test-button', function(e)
    {
        e.preventDefault()

        if (typeof window.tinyMCE !== 'undefined') window.tinyMCE.triggerSave()

        const $button = $(this)
        const $test = $button.closest('.daytidy-notification-test-send')
        const busy = window.WebiliaUI.busy
        if (busy.isBusy(this)) return
        const $context = $button.closest('.daytidy-vertical-tab-contents')
        const $editor = $button.closest('.daytidy-notification-editor')
        const $message = $test.find('.daytidy-notification-test-message')

        const $contextInputs = $context.find(':input')
        const data = $contextInputs.serializeArray()
        $context.find('.daytidy-notification-recipient-modal-open').each(function()
        {
            const $modal = $($(this).attr('data-wui-modal-open'))
            data.push(...$modal.find(':input').not($contextInputs).serializeArray())
        })
        data.push({name: 'action', value: $test.data('action')})
        data.push({name: '_wpnonce', value: $test.data('nonce')})
        data.push({name: 'daytidy[notification_id]', value: $editor.data('post-id')})
        data.push({name: 'daytidy[context]', value: $test.data('context')})
        data.push({name: 'daytidy[booking_id]', value: $test.find('.daytidy-notification-test-booking').val()})
        data.push({name: 'daytidy[email]', value: $test.find('.daytidy-notification-test-email').val()})

        $message.html(null)
        busy.setBusy(this, true, { controls: [this] })

        $.ajax({
            type: 'POST',
            url: daytidy.get('ajaxurl'),
            data
        }).done((response) =>
        {
            $message.html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
        }).fail((jqXHR, textStatus, errorThrown) =>
        {
            $message.html(notice(errorThrown, 'danger'))
        }).always(() =>
        {
            busy.setBusy($button[0], false)
        })
    })
})
