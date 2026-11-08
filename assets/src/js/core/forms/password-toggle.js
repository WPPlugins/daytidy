export default function initPasswordToggle($)
{
    $(document).off('click.daytidyPasswordToggle', '.daytidy-show-hide-password-button').on('click.daytidyPasswordToggle', '.daytidy-show-hide-password-button', function()
    {
        const $button = $(this)
        const $input = $button.siblings('input')
        const current = $input.attr('type')

        if (current === 'password')
        {
            $input.attr('type', 'text')
            $button.html($button.data('text-hide'))
        }
        else
        {
            $input.attr('type', 'password')
            $button.html($button.data('text-show'))
        }
    })
}
