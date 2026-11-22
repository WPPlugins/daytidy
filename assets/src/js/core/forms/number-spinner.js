export default function initNumberSpinner($)
{
    $(document)
        .off('click.daytidyNumberSpinner', '.daytidy-number-spinner > .daytidy-ns-btn > .daytidy-number-spinner-button')
        .on('click.daytidyNumberSpinner', '.daytidy-number-spinner > .daytidy-ns-btn > .daytidy-number-spinner-button', function()
        {
            const $btn = $(this)
            const $spinner = $btn.closest('.daytidy-number-spinner')
            const $input = $spinner.find('input')
            const current = parseInt($input.val().trim())
            const step = parseInt($input.data('step'))
            const min = parseInt($input.data('min'))
            const max = parseInt($input.data('max'))
            let value = $btn.attr('data-dir') === 'up' ? current + step : current - step

            if ($input.is('[type="hidden"]'))
            {
                const minimumSelected = parseInt($input.attr('data-min-selected')) || min
                if (value > min && value < minimumSelected)
                    value = $btn.attr('data-dir') === 'up' ? minimumSelected : min
            }
            if (value > max) value = max
            if (value < min) value = min

            $input.val(value)
            if ($input.is('[type="hidden"]'))
            {
                $spinner.find('[data-daytidy-spinner-value]').text(value)
                $spinner.find('[data-dir="dwn"]').prop('disabled', value <= min)
                $spinner.find('[data-dir="up"]').prop('disabled', value >= max)
            }
            if (value !== current)
            {
                if ($input.is('[type="hidden"]')) $input[0].dispatchEvent(new Event('change', { bubbles: true }))
                else $input.trigger('change')
            }
        })
        .off('keypress.daytidyNumberSpinner', '.daytidy-number-spinner > input')
        .on('keypress.daytidyNumberSpinner', '.daytidy-number-spinner > input', function(e)
        {
            const char = e.which ? e.which : e.keyCode

            if (char === 13) e.preventDefault()

            return !(char > 31 && (char < 48 || char > 57))
        })
}
