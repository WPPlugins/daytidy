import DayTidy from './daytidy';
import initOfferingTypeLabels from './offering-type-labels'

const iconClass = () => document.body.classList.contains('wp-admin') ? 'daytidy-admin-icon' : 'daytidy-fe-icon'

export default function initOfferingEditor($, { root = document } = {})
{
    const $root = $(root);
    const find = (selector) => $root.find(selector).addBack(selector);
    initOfferingTypeLabels($, { root });

    const policySelector = '[data-daytidy-payment-policy]';
    const updateDepositField = function()
    {
        const $policy = $(this);
        const $settings = $policy.closest('[data-daytidy-payment-settings]');
        const showDeposit = ['fixed', 'percentage'].includes($policy.val());
        $settings.find('[data-daytidy-payment-policy-column]')
            .toggleClass('daytidy-col-6', showDeposit)
            .toggleClass('daytidy-col-12', !showDeposit);
        $settings.find('[data-daytidy-payment-deposit]')
            .toggleClass('daytidy-is-hidden', !showDeposit)
            .prop('hidden', !showDeposit)
            .find('input')
            .prop('disabled', !showDeposit);
    };
    $root.off('change.daytidyPaymentPolicy', policySelector)
        .on('change.daytidyPaymentPolicy', policySelector, updateDepositField);
    find(policySelector).each(updateDepositField);

    const $schedules = find('.daytidy-metabox-offering-schedule').filter(function()
    {
        return !$(this).data('daytidyOfferingEditorReady');
    });
    $schedules.each(function()
    {
        const $scope = $(this).closest('.daytidy-dashboard-editor, #post').first();
        const fields = (selector) => $scope.find(selector).addBack(selector);
        $(this).data('daytidyOfferingEditorReady', true);
        let daytidy = new DayTidy();

        /**
         * Repeat Type
         */
        let $freq_dropdown = fields('#daytidy_freq');
        $freq_dropdown.on('change', function()
        {
            display_dependents();
        }).trigger('change');

        function display_dependents()
        {
            let freq = $freq_dropdown.val();

            fields('.daytidy-repeat-type-dependent').addClass('daytidy-is-hidden');
            fields('.daytidy-repeat-type-dependent-for-'+freq).removeClass('daytidy-is-hidden');
        }

        /**
         * Custom Add Session
         */
        function updateSessionEmptyState()
        {
            let $sessionWrapper = fields('#daytidy_recurrence_custom_session_wrapper');

            if(!$sessionWrapper.length) return;

            $sessionWrapper.toggleClass(
                'daytidy-recurrence-session-list-empty',
                !$sessionWrapper.children('.daytidy-recurrence-custom-session').length
            );
        }

        let $sessionButton = fields('#daytidy_recurrence_custom_add_button');
        $sessionButton.on('click', function()
        {
            let $sessionPicker = fields('#daytidy_recurrence_custom_session');
            let session = $sessionPicker.val();

            // Wrapper of custom sessions
            let $sessionWrapper = fields('#daytidy_recurrence_custom_session_wrapper');

            // Session already exists
            if($sessionWrapper.find($('[data-session="'+session+'"]')).length) return;

            $sessionWrapper.append(`<span class="daytidy-list-row daytidy-recurrence-custom-session" data-session="${session}">
                <span class="daytidy-list-row-primary">${session}</span>
                <input type="hidden" name="daytidy[sessions][]" value="${session}">
                <button type="button" class="wui-button daytidy-button wui-button--tertiary daytidy-button--tertiary wui-button--icon daytidy-button--icon daytidy-recurrence-custom-session-remove" aria-label="Remove"><span class="wui daytidy-icon-scope"><span class="wui-icon ${iconClass()} wui-icon--delete" aria-hidden="true"></span></span></button>
            </span>`);

            // Set Listeners
            setSessionListener();
            updateSessionEmptyState();
        });

        function setSessionListener()
        {
            fields('.daytidy-recurrence-custom-session-remove').off('click').on('click', function()
            {
                let $button = $(this);
                let $wrapper = $button.parent();
                let confirmed = $button.data('confirmed');

                // Remove Session
                if(confirmed)
                {
                    $button.parent().remove();
                    updateSessionEmptyState();
                }
                else
                {
                    $wrapper.addClass('daytidy-need-confirm');
                    $button.data('confirmed', 1);

                    setTimeout(() => {
                        $wrapper.removeClass('daytidy-need-confirm');
                        $button.data('confirmed', 0);
                    }, 4000);
                }
            });
        }

        // Set Listeners
        setSessionListener();
        updateSessionEmptyState();

        /**
         * Finish Method
         */
        fields('#daytidy_finish_method').on('change', function()
        {
            let method = $(this).val();
            if(method === 'count')
            {
                fields('#daytidy_recurrence_count').removeClass('daytidy-is-hidden');
                fields('#daytidy_recurrence_until').addClass('daytidy-is-hidden');
            }
            else
            {
                fields('#daytidy_recurrence_until').removeClass('daytidy-is-hidden');
                fields('#daytidy_recurrence_count').addClass('daytidy-is-hidden');
            }
        });

        /**
         * Preview
         */
        let $scheduleInputs = fields('.daytidy-metabox-offering-schedule :input');
        $scheduleInputs.on('change', function()
        {
            preview();
        });

        preview();
        function preview()
        {
            let freq = $freq_dropdown.val();

            // Custom offerings don't need preview
            if(freq === 'custom') return;

            let data = $scheduleInputs.serialize();
            let offering_id = fields('.daytidy-metabox-offering-schedule').data('offering-id');

            $.ajax(
            {
                type: "POST",
                url: daytidy.get('ajaxurl'),
                data: "action=daytidy-recurrence-preview&" + data + "&daytidy[offering_id]=" + offering_id,
                success: (response) =>
                {
                    fields('#daytidy-recurrence-preview').html(response.message);
                }
            });
        }
    });
}
