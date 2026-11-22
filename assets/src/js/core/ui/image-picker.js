export default function initImagePicker($)
{
    $(document)
        .off('click.daytidyImagePicker', '.daytidy-select-image-button')
        .on('click.daytidyImagePicker', '.daytidy-select-image-button', function(e)
        {
            e.preventDefault()

            const $button = $(this)
            const $parent = $button.parent()
            const $scope = $button.closest('form, .daytidy-dashboard, .daytidy-ui')
            const frame = wp.media({})

            frame.on('select', () =>
            {
                const attachment = frame.state().get('selection').first()
                const target = $button.data('for')

                const $image = $('<img/>', {
                    src: attachment.attributes.url,
                    alt: attachment.attributes.alt || ''
                })

                $scope.find(`${target}_img`).empty().append($image).removeClass('daytidy-is-hidden')
                $scope.find(target).val(attachment.id)

                $parent.find('.daytidy-select-image-button').addClass('daytidy-is-hidden')
                $parent.find('.daytidy-remove-image-button').removeClass('daytidy-is-hidden')

                frame.close()
            })

            frame.open()
        })
        .off('click.daytidyImagePicker', '.daytidy-remove-image-button')
        .on('click.daytidyImagePicker', '.daytidy-remove-image-button', function(e)
        {
            e.preventDefault()

            const $button = $(this)
            const $parent = $button.parent()
            const $scope = $button.closest('form, .daytidy-dashboard, .daytidy-ui')
            const target = $button.data('for')

            $scope.find(`${target}_img`).html('').addClass('daytidy-is-hidden')
            $scope.find(target).val('')

            $parent.find('.daytidy-select-image-button').removeClass('daytidy-is-hidden')
            $parent.find('.daytidy-remove-image-button').addClass('daytidy-is-hidden')
        })
}
