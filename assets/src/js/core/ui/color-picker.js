export default function initColorPicker($, { root = document } = {})
{
    if (typeof $.fn.wpColorPicker === 'undefined') return

    $(root).find('.daytidy-colorpicker').addBack('.daytidy-colorpicker').each(function()
    {
        const $input = $(this)

        if ($input.data('daytidyColorPickerReady')) return

        const syncSwatch = function()
        {
            const color = $input.val() || $input.attr('data-default-color') || 'transparent'
            $input.closest('.wp-picker-container').css('--daytidy-picker-selected-color', color)
        }

        $input.wpColorPicker({
            change: function(event, ui)
            {
                $input.val(ui.color.toString())
                syncSwatch()
                $input.trigger('change')
            },
            clear: function()
            {
                window.setTimeout(function()
                {
                    syncSwatch()
                    $input.trigger('change')
                }, 0)
            },
        })

        $input
            .data('daytidyColorPickerReady', true)
            .closest('.wp-picker-container')
            .addClass('daytidy-color-picker-control')

        $input.closest('.form-field').addClass('daytidy-color-picker-field')

        syncSwatch()
    })
}
