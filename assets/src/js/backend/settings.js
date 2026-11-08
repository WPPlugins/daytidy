import DayTidy from '../core/daytidy'
import { applyFilter } from '../core/list-filter'

jQuery(document).ready(($) =>
{
    let daytidy = new DayTidy();

    // Module Category
    $('#daytidy-modules-category li').on('click', function()
    {
        // Parent
        let $parent = $(this).parent();

        // Security Nonce
        let nonce = $parent.data('nonce');

        // Category
        let key = $(this).data('key');

        $.ajax({
            type: "GET",
            url: daytidy.get('ajaxurl'),
            data: "action=daytidy-save-module-category&category="+key+"&_wpnonce="+nonce
        }).done(function()
        {
        });
    });

    // Option Form
    $(document).on('wui:modal:closed', '.daytidy-module-option-form-wrapper', function()
    {
        // Clear Message of Module Option Form
        $(this).find('.daytidy-module-option-message').html('');
    });

    // Module Search
    $('#daytidy-module-search').on('input', function()
    {
        let $input = $(this);
        let $categories = $('#daytidy-modules-category');
        let $notfound = $('.daytidy-modules-not-found');
        let term = $input.val().toLowerCase();
        let $item = $('.daytidy-modules-item');

        // Hide Not Found Message
        $notfound.addClass('daytidy-is-hidden');

        // Remove Search
        if(term === '')
        {
            // Display Categories
            $categories.removeClass('daytidy-is-hidden');

            // Restore the selected category without changing the saved preference.
            const $selected = $categories.find('li.daytidy-is-selected, li.daytidy-selected').first();
            if($selected.length) applyFilter($, $categories, $selected);
            return;
        }

        // Hide Categories
        $categories.addClass('daytidy-is-hidden');

        // Hide All Modules
        $item.addClass('daytidy-is-hidden');

        // Find Items
        let $matched = $item.filter(function()
        {
            let $module = $(this);
            let name = String($module.data('name') || '').toLowerCase();
            let category = String($module.data('category') || '').toLowerCase();

            return name.includes(term) || category.includes(term);
        });

        // Display Matched Modules
        $matched.removeClass('daytidy-is-hidden');

        // Display Not Found Message
        if(!$matched.length) $notfound.removeClass('daytidy-is-hidden');
    });

    // Payment Form
    $('.daytidy-payment-method-switcher').on('click', '.daytidy-payment-method-option', function()
    {
        const $switcher = $('.daytidy-payment-method-switcher');
        const $content = $('.daytidy-payment-method-content');
        const $input = $('#daytidy_method_input');
        const $description = $('.daytidy-payment-method-description');

        const method = $(this).data('method');
        const description = $(this).data('description') || '';

        // Switch Tabs
        $switcher.find('> .daytidy-payment-method-option').removeClass('daytidy-is-active').attr('aria-pressed', 'false');
        $(this).addClass('daytidy-is-active').attr('aria-pressed', 'true');

        // Display Content
        $content.find('> div').removeClass('daytidy-is-active');
        $content.find($(`.daytidy-payment-method-${method}-content`)).addClass('daytidy-is-active');

        // Set Method
        $input.val(method);

        // Update Description
        $description.text(description);
    });
});
