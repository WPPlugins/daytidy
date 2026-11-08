export default function initNumberSpinner($)
{
    $(document)
        .off('click.daytidyNumberSpinner', '.daytidy-number-spinner > .daytidy-ns-btn > .daytidy-number-spinner-button')
        .on('click.daytidyNumberSpinner', '.daytidy-number-spinner > .daytidy-ns-btn > .daytidy-number-spinner-button', function()
        {
            const $btn = $(this)
            const $input = $btn.closest('.daytidy-number-spinner').find('input')
            const current = parseInt($input.val().trim())
            const step = parseInt($input.data('step'))
            const min = parseInt($input.data('min'))
            const max = parseInt($input.data('max'))
            let value = $btn.attr('data-dir') === 'up' ? current + step : current - step

            if (value > max) value = max
            if (value < min) value = min

            $input.val(value)
            if (value !== current) $input.trigger('change')
        })
        .off('keypress.daytidyNumberSpinner', '.daytidy-number-spinner > input')
        .on('keypress.daytidyNumberSpinner', '.daytidy-number-spinner > input', function(e)
        {
            const char = e.which ? e.which : e.keyCode

            if (char === 13) e.preventDefault()

            return !(char > 31 && (char < 48 || char > 57))
        })
}
