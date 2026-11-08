export default function initBookingsListCustomerEmails($)
{
    $('body.edit-php.post-type-daytidy-booking #posts-filter .wp-list-table tbody tr').each(function()
    {
        const $row = $(this)
        const $email = $row.find('.column-ref [data-daytidy-booking-customer-email]').first()
        const $title = $row.find('.column-title strong').first()

        if (!$email.length || !$title.length) return

        const name = $email.attr('data-daytidy-booking-customer-name')
        if (name) $title.find('.row-title').first().text(name)

        $email.removeAttr('hidden').insertAfter($title)
    })
}
