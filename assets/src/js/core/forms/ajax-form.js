import { notice } from '../ui/notices'
import { errorToast, successToast } from '../ui/toasts'
import { setButtonLoading } from '../ui/toggle'

export default function initSimpleForms($, daytidy)
{
    $(document).off('submit.daytidySimpleForm', '.daytidy-simple-form').on('submit.daytidySimpleForm', '.daytidy-simple-form', function(e)
    {
        e.preventDefault()
        const form = this
        const busy = window.WebiliaUI.busy
        if (busy.isBusy(form)) return
        const $form = $(form)
        const $message = $($form.data('message'))
        // Native form.elements/serialize include externally owned mounted fields.
        const settings = $form.serialize()
        const action = $form.data('action')
        const button = document.body.classList.contains('wp-admin') ? null : e.originalEvent?.submitter || $form.find('[type="submit"]').get(0)
        $message.empty()
        setButtonLoading(button, true)
        busy.setBusy(form, true, { controls: [...form.elements] })

        $.ajax({
            type: 'POST',
            url: daytidy.get('ajaxurl'),
            data: `action=${action}&${settings}`
        }).done((response) =>
        {
            if (response.success && form.dataset.successToast === 'true') successToast(response.message)
            else if (!response.success && form.dataset.errorToast === 'true') errorToast(response.message)
            else $message.html(notice(response.message, response.success ? 'success' : 'danger', { rich: true }))
            if (response.data?.reload) setTimeout(() => location.reload(), 2000)
        }).fail((jqXHR, textStatus, errorThrown) =>
        {
            if (textStatus !== 'abort')
            {
                const message = errorThrown || 'Unable to save changes.'
                if (form.dataset.errorToast === 'true') errorToast(message)
                else $message.html(notice(message, 'danger'))
            }
        }).always(() =>
        {
            busy.setBusy(form, false)
            setButtonLoading(button, false)
        })
    })
}
