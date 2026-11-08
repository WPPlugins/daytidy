export default function initSubTabs($)
{
    $(document).off('click.daytidySubTabs', '.daytidy-sub-tabs li').on('click.daytidySubTabs', '.daytidy-sub-tabs li', function()
    {
        const $current = $(this)
        const $tabs = $current.closest('.daytidy-sub-tabs')
        const tab = $current.data('tab')
        const $wrapper = $tabs.closest('.daytidy-settings-wrap, .daytidy-payment-form-wrap, .daytidy-wrap, .daytidy-booking-module')
        const $scope = $wrapper.length ? $wrapper : $(document)
        const $content = $scope.find(`.daytidy-sub-tabs-content[data-tab=${tab}]`)

        $tabs.find('li')
            .removeClass('daytidy-is-active')
            .attr('aria-selected', 'false')

        $current
            .addClass('daytidy-is-active')
            .attr('aria-selected', 'true')

        $scope.find('.daytidy-sub-tabs-content')
            .removeClass('daytidy-is-active')
            .attr('aria-hidden', 'true')

        $content
            .addClass('daytidy-is-active')
            .attr('aria-hidden', 'false')
    })
}
