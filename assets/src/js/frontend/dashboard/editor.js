import DayTidy from '../../core/daytidy';
const { isBusy, setBusy } = window.WebiliaUI.busy
import { notice } from '../../core/ui/notices'
import { setButtonLoading } from '../../core/ui/toggle'

// DayTidy Dashboard Editor Plugin
(function($)
{
    let daytidy = new DayTidy();

    $.fn.daytidyDashboardOfferingEditor = function(options)
    {
        // Default Options
        let settings = $.extend(
        {
            // These are the defaults.
            ajax_url: 0
        }, options);

        const $dashboard = $(this);
        if ($dashboard.data('daytidyEditorReady')) return;
        $dashboard.data('daytidyEditorReady', true);
        const $form = $dashboard.find('.daytidy-dashboard-editor').first();
        // Native validation must reveal controls inside closed editor sections.
        $form[0].addEventListener('invalid', function(event)
        {
            let section = event.target.closest('.daytidy-fe-dashboard-editor-accordion');
            while (section)
            {
                section.open = true;
                $(section).data('daytidyAccordionOpen', true);
                $(section).children('summary').attr('aria-expanded', 'true');
                section = section.parentElement.closest('.daytidy-fe-dashboard-editor-accordion');
            }
        }, true);
        let $featured_image_input = $dashboard.find("#daytidy-featured-image");
        let $featured_image_upload = $dashboard.find("#daytidy-featured-image-file");
        let $gallery_upload = $dashboard.find("#daytidy-listing-gallery-uploader");
        let $featured_image_preview = $dashboard.find("#daytidy-dashboard-featured-image-preview");
        let $featured_image_remove = $dashboard.find("#daytidy-featured-image-remove-button");
        let ajax = false;

        setListeners();

        function setListeners()
        {
            $form.off('submit.daytidyDashboardEditor').on('submit.daytidyDashboardEditor', function(evt)
            {
                evt.preventDefault();
                save(evt.originalEvent?.submitter || $form.find('button[type="submit"]').get(0));
            });

            $featured_image_upload.off('change.daytidyDashboardEditor').on('change.daytidyDashboardEditor', function()
            {
                featured_image_upload();
            });

            $featured_image_remove.off('click.daytidyDashboardEditor').on('click.daytidyDashboardEditor', function()
            {
                featured_image_remove();
            });

            $gallery_upload.off('change.daytidyDashboardEditor').on('change.daytidyDashboardEditor', function()
            {
                gallery_upload();
            });

            $dashboard
                .off('click.daytidyDashboardGalleryRemove', '.daytidy-remove-gallery-single-button')
                .on('click.daytidyDashboardGalleryRemove', '.daytidy-remove-gallery-single-button', function(evt)
                {
                    evt.preventDefault();
                    $(this).closest('li').remove();
                    toggleGalleryRemoveButton();
                });
        }

        function save(button)
        {
            if (isBusy($form[0])) return

            // Message
            let $message = $dashboard.find("#daytidy-dashboard-editor-message");

            // Hide the Message
            $message.html('');

            // Fix WordPress editor issue
            $dashboard.find("#daytidy_content-html").click();
            $dashboard.find("#daytidy_content-tmce").click();

            // Abort previous request
            if(ajax) ajax.abort();

            const data = $form.serialize();
            const hasResourceChanges = $form.find(
                '[data-daytidy-resource-draft]:not(.daytidy-is-hidden), .daytidy-fe-resource-delete-control input:checked'
            ).length > 0;
            setButtonLoading(button, true);
            setBusy($form[0], true, { controls: [...$form[0].elements] });

            ajax = $.ajax(
            {
                type: "POST",
                url: daytidy.get('ajaxurl'),
                data: data,
                dataType: "JSON"
            }).done(function(response)
            {
                if (response.data?.daytidy_configuration_revision)
                {
                    $form.find('[name="daytidy[daytidy_configuration_revision]"]').val(response.data.daytidy_configuration_revision);
                }

                if(response.success === 1)
                {
                    // Show the message
                    $message.html(notice(response.message, 'success', { rich: true }));

                    // Set the offering id
                    $dashboard.find("#daytidy-dashboard-id").val(response.data.id);

                    if (hasResourceChanges)
                    {
                        // Load the saved rows with their real IDs before another edit or delete.
                        const url = new URL(window.location.href);
                        if (url.searchParams.get('mode') === 'editor' && url.searchParams.get('id') === String(response.data.id))
                        {
                            window.location.reload();
                        }
                        else
                        {
                            url.searchParams.set('mode', 'editor');
                            url.searchParams.set('id', response.data.id);
                            window.location.assign(url.toString());
                        }
                    }

                }
                else
                {
                    if (response.data?.id) $dashboard.find('#daytidy-dashboard-id').val(response.data.id);
                    // Show the message
                    $message.html(notice(response.message, 'danger', { rich: true }));
                }
            }).fail(function(jqXHR, textStatus, errorThrown)
            {
                if (textStatus !== 'abort') $message.html(notice(errorThrown, 'danger'));
            }).always(function()
            {
                setBusy($form[0], false);
                setButtonLoading(button, false);

                ajax = false;
            });
        }

        function featured_image_upload()
        {
            // Wrapper
            let $wrapper = $dashboard.find('.daytidy-dashboard-featured-image');
            let file = $featured_image_upload.prop('files')[0];

            if (!file || isBusy($wrapper[0])) return

            setBusy($wrapper[0], true, { controls: $wrapper.find(':input').get() });

            let fd = new FormData();
            fd.append('action', 'daytidy_dashboard_listing_upload_featured_image');
            fd.append('_wpnonce', settings.nonce);
            fd.append('file', file);

            $.ajax(
            {
                url: daytidy.get('ajaxurl'),
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false,
                contentType: false
            })
            .done(function(response)
            {
                if (!response.success) return

                $featured_image_input.val(response.data.attachment_id);
                $featured_image_upload.val('');
                $featured_image_preview.html('<img src="'+response.data.url+'" alt="'+response.data.url+'">');
                $featured_image_remove.removeClass('daytidy-is-hidden');
            })
            .always(function()
            {
                setBusy($wrapper[0], false);
            });
        }

        function featured_image_remove()
        {
            $featured_image_input.val('');
            $featured_image_preview.html('');
            $featured_image_remove.addClass('daytidy-is-hidden');
        }

        function gallery_upload()
        {
            // Alert
            let $alert = $dashboard.find('#daytidy_listing_gallery_uploader_message');

            // Wrapper
            let $wrapper = $dashboard.find('.daytidy-listing-gallery-container');
            let ins = $gallery_upload.prop('files').length;

            if (!ins || isBusy($wrapper[0])) return

            setBusy($wrapper[0], true, { controls: $wrapper.find(':input').get() });

            let fd = new FormData();
            fd.append('action', 'daytidy_dashboard_listing_upload_gallery');
            fd.append('_wpnonce', settings.nonce);

            // Append Images
            for(let x = 0; x < ins; x++) fd.append('files[]', $gallery_upload.prop('files')[x]);

            // Empty Alert
            $alert.html('');

            $.ajax(
            {
                url: daytidy.get('ajaxurl'),
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false,
                contentType: false
            })
            .done(function(response)
            {
                let $target = $dashboard.find($gallery_upload.data('for'));
                let name = $gallery_upload.data('name');

                if(response.success)
                {
                    response.data.map(function(attachment)
                    {
                        $target.append('<li data-id="'+attachment.id+'"><input type="hidden" name="'+name+'" value="'+attachment.id+'"><img src="'+attachment.url+'" alt="'+attachment.url+'" /><div class="daytidy-gallery-actions"><button type="button" class="wui-button wui-button--icon daytidy-remove-gallery-single-button" aria-label="Remove"><span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-fe-icon wui-icon--delete"></span></span></button> <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-fe-icon wui-icon--move daytidy-icon daytidy-handler"></span></span></div></li>');
                    });

                    $alert.html(notice(response.message, 'success', { rich: true }));
                }
                else
                {
                    // Show Alert
                    $alert.html(notice(response.message, 'danger', { rich: true }));
                }

                toggleGalleryRemoveButton();

                // Empty Alert
                if (response.success) setTimeout(() => $alert.empty(), 5000);
            }).fail(function(jqXHR, textStatus, errorThrown)
            {
                $alert.html(notice(errorThrown, 'danger'));
            }).always(function()
            {
                setBusy($wrapper[0], false);
            });
        }

        function toggleGalleryRemoveButton()
        {
            const $target = $dashboard.find($gallery_upload.data('for'));
            $dashboard.find('.daytidy-remove-gallery-button').toggleClass('daytidy-is-hidden', $target.find('li').length === 0);
        }
    }
}(jQuery));
