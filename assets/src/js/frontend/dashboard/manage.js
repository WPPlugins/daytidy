import DayTidy from '../../core/daytidy';
const { isBusy, setBusy } = window.WebiliaUI.busy
import { notice } from '../../core/ui/notices'

// DayTidy Dashboard Plugin
(function($)
{
    let daytidy = new DayTidy();

    $.fn.daytidyDashboardOfferingManage = function(options)
    {
        // Default Options
        let settings = $.extend(
        {
            // These are the defaults.
            ajaxurl: 0
        }, options);

        let $dashboard = $(this);
        if ($dashboard.data('daytidyManageReady')) return;
        $dashboard.data('daytidyManageReady', true);
        const showMessage = (message) =>
        {
            let $message = $dashboard.find('[data-daytidy-dashboard-message]');
            if (!$message.length) $message = $('<div data-daytidy-dashboard-message>').prependTo($dashboard);
            $message.html(notice(message || 'Unable to delete the offering.', 'danger', { rich: true }));
        };
        setListeners();

        function setListeners()
        {
            $dashboard
                .off('click.daytidyDashboardManage', '.daytidy-dashboard-delete')
                .on('click.daytidyDashboardManage', '.daytidy-dashboard-delete', function()
            {
                remove($(this));
            });
        }

        function remove($btn)
        {
            if (isBusy($dashboard[0])) return

            let confirm = $btn.data('confirm');
            if(confirm === 0)
            {
                $btn.data('confirm', 1);
                $btn.addClass('daytidy-need-confirm');

                setTimeout(function()
                {
                    $btn.data('confirm', 0);
                    $btn.removeClass('daytidy-need-confirm');
                }, 5000);

                return;
            }

            let id = $btn.data('id');
            setBusy($dashboard[0], true, {
                controls: $dashboard.find('.daytidy-dashboard-delete').get()
            });

            $.ajax(
            {
                url: daytidy.get('ajaxurl'),
                data: "action=daytidy-dashboard-offering-delete&id="+id+"&_wpnonce="+settings.nonce,
                dataType: "json",
                type: "post"
            }).done(function(response)
            {
                if(response.success === 1)
                {
                    $dashboard.find('[id="daytidy-dashboard-item-'+id+'"]').remove();
                    $dashboard.find('[data-daytidy-dashboard-message]').empty();
                }
                else showMessage(response.message);
            }).fail(function(request)
            {
                showMessage(request.statusText);
            }).always(function()
            {
                setBusy($dashboard[0], false, {
                    controls: $dashboard.find('.daytidy-dashboard-delete').get()
                });
            });
        }
    }
}(jQuery));
