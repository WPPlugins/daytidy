<?php
namespace DayTidy\Modules\Notifications;

use DayTidy\Booking\Appointments;
use DayTidy\DateTime as DayTidyDateTime;
use DayTidy\Entities\Booking;
use DayTidy\Modules\Booking\CustomerPortal\UrlService as CustomerPortalUrlService;
use DayTidy\Render\Price;
use Webilia\WP\Formats\Date;
use Webilia\WP\Formats\DateTime;
use Webilia\WP\Formats\Time;

class Renderer
{
    public static function plainText(string $html): string
    {
        $text = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8');

        return trim(str_replace(["\r\n", "\r", "\n"], ' ', $text));
    }

    /** @return list<string> */
    public function examplePlaceholders(): array
    {
        return array_merge(array_keys($this->exampleScalars()), ['recipient_name', 'recipient_email', 'recipient_context'],
            Registry::collectionKeys());
    }

    /** @param array<mixed> $template */
    public function renderExample(array $template, string $context, string $field): string
    {
        $values = $this->exampleScalars();
        $recipient = ['name' => 'Sample recipient', 'email' => 'recipient@example.test', 'context' => $context];
        $items = [
            'participant_list' => [
                'participant_name' => 'Sample participant',
                'participant_email' => 'participant@example.test',
                'participant_fields' => $this->participantFields([['label' => 'Preference', 'value' => 'Unscented products']]),
            ],
            'option_list' => [
                'option_title' => 'Sample service',
                'option_quantity' => '1',
                'option_price' => $values['booking_total'],
            ],
            'session_list' => [
                'session_item' => $values['datetime'], 'date_item' => $values['date'], 'time_item' => $values['time'],
            ],
        ];
        foreach ($items as $key => $item)
            $values[$key] = $this->replaceScalars($this->collectionTemplate($template, $key), null, $recipient, $item + $values);

        return $this->render($template, null, $recipient, $field, $values);
    }

    /** @return array<string, string> */
    private function exampleScalars(): array
    {
        $time = 1925031600;
        $total = esc_html((new Price(75))->render());
        return [
            'site_name' => 'Example Spa',
            'site_url' => 'https://example.test/',
            'admin_email' => 'admin@example.test',
            'date' => esc_html(wp_date(Date::wp(), $time)),
            'time' => esc_html(wp_date(Time::wp(), $time)),
            'datetime' => esc_html(wp_date(DateTime::wp(), $time)),
            'booking_id' => '42',
            'booking_ref' => 'EXAMPLE-42',
            'booking_email' => 'guest@example.test',
            'booking_first_name' => 'Sample',
            'booking_last_name' => 'Guest',
            'booking_total' => $total,
            'booking_payable' => $total,
            'installment_received' => esc_html((new Price(25))->render()),
            'booking_outstanding_balance' => esc_html((new Price(50))->render()),
            'booking_gateway' => 'Pay on site',
            'booking_gateway_ref_id' => 'EXAMPLE-PAYMENT-42',
            'booking_status' => 'confirmed',
            'booking_payment_status' => 'unpaid',
            'booking_coupon' => 'SAMPLE10',
            'booking_portal_url' => 'https://example.test/portal/booking/42/',
            'offering_id' => '24',
            'offering_title' => 'Sample appointment',
            'offering_link' => 'https://example.test/offerings/sample-appointment/',
            'offering_admin_link' => 'https://example.test/wp-admin/post.php?post=24&amp;action=edit',
        ];
    }

    /**
     * @param mixed[] $template
     * @param mixed[] $recipient
     * @param mixed[] $extra
     */
    public function render(array $template, ?Booking $booking, array $recipient = [], string $field = 'content', array $extra = []): string
    {
        $content = (string) ($template[$field] ?? '');
        $content = $this->renderCollections($content, $template, $booking, $recipient, $extra);
        $content = $this->replaceScalars($content, $booking, $recipient, $extra);

        return (string) apply_filters(
            'DayTidy/F__DayTidy/Notifications/Renderer__render/output',
            $content,
            $template,
            $booking,
            $recipient,
            $field
        );
    }

    /**
     * @param mixed[] $template
     * @param mixed[] $recipient
     * @param mixed[] $extra
     */
    private function renderCollections(string $content, array $template, ?Booking $booking, array $recipient, array $extra): string
    {
        $collections = [
            'participant_list' => 'participantList',
            'option_list' => 'optionList',
            'session_list' => 'sessionList',
        ];

        foreach ($collections as $key => $method)
        {
            if (strpos($content, '{' . $key . '}') === false) continue;

            $items = $booking ? $this->{$method}($template, $booking, $recipient) : (string) ($extra[$key] ?? '');
            $content = str_replace('{' . $key . '}', $items, $content);
        }

        return $content;
    }

    /**
     * @param mixed[] $recipient
     * @param mixed[] $extra
     */
    private function replaceScalars(string $content, ?Booking $booking, array $recipient = [], array $extra = []): string
    {
        $values = array_merge($this->basePlaceholders($booking, $recipient), $extra);

        $replacements = [];
        foreach ($values as $key => $value)
        {
            $replacements['{' . $key . '}'] = (string) $value;
        }

        return strtr($content, $replacements);
    }

    /**
     * @param mixed[] $recipient
     * @return string[]
     */
    private function basePlaceholders(?Booking $booking, array $recipient): array
    {
        $values = [
            'site_name' => esc_html(get_bloginfo('name')),
            'site_url' => esc_url(home_url('/')),
            'admin_email' => esc_html((string) get_option('admin_email')),
            'date' => esc_html(wp_date(Date::wp())),
            'time' => esc_html(wp_date(Time::wp())),
            'datetime' => esc_html(wp_date(DateTime::wp())),
            'recipient_email' => esc_html((string) ($recipient['email'] ?? '')),
            'recipient_name' => esc_html((string) ($recipient['name'] ?? '')),
            'recipient_context' => esc_html((string) ($recipient['context'] ?? '')),
            'guest_verification_code' => '',
        ];
        if ($booking) $values += $this->bookingPlaceholders($booking);

        return apply_filters('DayTidy/F__DayTidy/Notifications/Renderer__placeholders/values', $values, $booking, $recipient);
    }

    /** @return string[] */
    private function bookingPlaceholders(Booking $booking): array
    {
        $offering = $booking->offering();
        $offering_post = $offering ? $offering->get() : null;
        $draft = null;
        $form = [];

        try
        {
            $draft = $booking->getData();
            $form = $draft->getMappedForm(true);
        }
        catch (\Throwable $e)
        {
            $draft = null;
            $form = [];
        }

        $transaction = null;
        try
        {
            $transaction = $booking->getTransaction();
        }
        catch (\Throwable $e)
        {
            $transaction = null;
        }

        $gateway = '';
        $gateway_ref_id = '';
        $total = $booking->total()->render();
        $payable = $total;
        $coupon = $draft ? $draft->getCoupon() : '';

        if ($transaction)
        {
            try
            {
                $gateway = $transaction->getGateway()->title();
            }
            catch (\Throwable $e)
            {
                $gateway = '';
            }

            $gateway_ref_id = $transaction->getGatewayRefId();
            $total = $booking->price($transaction->getTotal())->render();
            $payable = $booking->price($transaction->getPayable())->render();
            $coupon = $transaction->getCouponCodes() ?: $coupon;
        }

        $amounts = \DayTidy\Booking\DepositPayments::amounts($booking->id());
        $balance = '';
        if ($amounts)
        {
            $total = $booking->total()->render();
            $balance = Price::value($amounts['outstanding_balance'], $amounts['currency']) . ' ' . $amounts['currency'];
        }

        $first_name = $this->field($form['first_name'] ?? []);
        $last_name = $this->field($form['last_name'] ?? []);
        $email = $this->field($form['email'] ?? []);
        if ($email === '') $email = sanitize_email((string) get_post_meta($booking->id(), 'daytidy_email', true));
        $offering_id = $offering ? $offering->id() : 0;
        $booking_status = esc_html($booking->bookingStatus());

        return [
            'booking_id' => (string) $booking->id(),
            'booking_ref' => esc_html($booking->refId()),
            'booking_email' => esc_html($email),
            'booking_first_name' => esc_html($first_name),
            'booking_last_name' => esc_html($last_name),
            'booking_total' => esc_html($total),
            'booking_payable' => esc_html($payable),
            'installment_received' => '',
            'booking_outstanding_balance' => esc_html($balance),
            'booking_gateway' => esc_html($gateway),
            'booking_gateway_ref_id' => esc_html($gateway_ref_id),
            'booking_status' => $booking_status,
            'booking_confirmation_status' => $booking_status,
            'booking_verification_status' => $booking_status,
            'booking_payment_status' => esc_html($booking->paymentStatus()),
            'booking_coupon' => esc_html($coupon),
            'booking_portal_url' => esc_url((new CustomerPortalUrlService())->bookingUrl($booking->id())),
            'booking_verification_code' => '',
            'booking_verification_code_expiry_minutes' => '',
            'offering_id' => (string) $offering_id,
            'offering_title' => esc_html($offering_post ? $offering_post->post_title : ''),
            'offering_link' => $offering_id ? esc_url(get_permalink($offering_id)) : '',
            'offering_admin_link' => $offering_id ? esc_url((string) get_edit_post_link($offering_id, '')) : '',
        ];
    }

    /**
     * @param mixed[] $template
     * @param mixed[] $recipient
     */
    private function participantList(array $template, Booking $booking, array $recipient): string
    {
        $item_template = $this->collectionTemplate($template, 'participant_list');
        $output = '';

        foreach ($booking->getData()->getMappedParticipants(true) as $participant)
        {
            if (!is_array($participant)) continue;

            $first = $this->field($participant['first_name'] ?? []);
            $last = $this->field($participant['last_name'] ?? []);
            $email = $this->participantEmail($participant);
            $name = trim($first . ' ' . $last);

            $output .= $this->replaceScalars($item_template, $booking, $recipient, [
                'participant_name' => esc_html($name ?: $email),
                'participant_email' => esc_html($email),
                'participant_fields' => $this->participantFields($participant),
            ]);
        }

        return $output;
    }

    /**
     * @param mixed[] $template
     * @param mixed[] $recipient
     */
    private function optionList(array $template, Booking $booking, array $recipient): string
    {
        $offering = $booking->offering();
        if (!$offering) return '';

        $item_template = $this->collectionTemplate($template, 'option_list');
        $output = '';

        foreach ($booking->getData()->getOptions() as $option_id => $quantity)
        {
            $quantity = (int) $quantity;
            if ($quantity <= 0) continue;

            $option = $offering->getOptions()->get((int) $option_id);
            if (!$option) continue;

            $output .= $this->replaceScalars($item_template, $booking, $recipient, [
                'option_title' => esc_html($option->title()),
                'option_quantity' => (string) $quantity,
                'option_price' => esc_html($booking->price($option->price())->render()),
            ]);
        }

        return $output;
    }

    /**
     * @param mixed[] $template
     * @param mixed[] $recipient
     */
    private function sessionList(array $template, Booking $booking, array $recipient): string
    {
        $offering = $booking->offering();
        $tz = $offering ? $offering->getTimeZone() : null;
        $item_template = $this->collectionTemplate($template, 'session_list');
        $output = '';

        $draft = $booking->getData();
        if ($draft->usesAppointments())
        {
            foreach ((new Appointments($draft))->labels() as $label)
                $output .= $this->replaceScalars($item_template, $booking, $recipient, [
                    'session_item' => esc_html($label), 'date_item' => esc_html($label), 'time_item' => esc_html($label),
                ]);
            return $output;
        }

        foreach ($booking->getData()->getAllSessions() as $session)
        {
            $output .= $this->replaceScalars($item_template, $booking, $recipient, [
                'session_item' => esc_html(DayTidyDateTime::render($session, DateTime::wp(), $tz)),
                'date_item' => esc_html(DayTidyDateTime::render($session, Date::wp(), $tz)),
                'time_item' => esc_html(DayTidyDateTime::render($session, Time::wp(), $tz)),
            ]);
        }

        return $output;
    }

    /**
     * @param mixed[] $template
     */
    private function collectionTemplate(array $template, string $key): string
    {
        $collections = isset($template['collections']) && is_array($template['collections'])
            ? $template['collections']
            : [];

        $defaults = Defaults::collectionTemplates();
        $item_template = (string) ($collections[$key] ?? $defaults[$key] ?? '');

        return $this->removeCollectionPlaceholders($item_template);
    }

    private function removeCollectionPlaceholders(string $template): string
    {
        foreach (Registry::collectionKeys() as $key)
        {
            $template = str_replace('{' . $key . '}', '', $template);
        }

        return $template;
    }

    /**
     * @param mixed[] $participant
     */
    private function participantEmail(array $participant): string
    {
        if (isset($participant['email']) && is_array($participant['email']))
        {
            return $this->field($participant['email']);
        }

        foreach ($participant as $field)
        {
            if (!is_array($field)) continue;

            $value = $this->field($field);
            $type = (string) ($field['type'] ?? '');

            if ($type === 'email' && is_email($value)) return $value;
            if (is_email($value)) return $value;
        }

        return '';
    }

    /**
     * @param mixed[] $participant
     */
    private function participantFields(array $participant): string
    {
        $items = '';
        foreach ($participant as $field)
        {
            if (!is_array($field)) continue;

            $label = (string) ($field['label'] ?? '');
            $value = $this->field($field);
            if ($label === '' || $value === '') continue;

            $items .= '<dt class="daytidy-notification-participant-field-label">' . esc_html($label) . '</dt><dd class="daytidy-notification-participant-field-value">' . esc_html($value) . '</dd>';
        }

        return $items ? '<dl class="daytidy-notification-participant-fields">' . $items . '</dl>' : '';
    }

    /**
     * @param mixed[] $field
     */
    private function field(array $field): string
    {
        return $this->stringify($field['value'] ?? '');
    }

    /**
     * @param mixed $value
     */
    private function stringify($value): string
    {
        if (is_array($value))
        {
            $parts = [];
            foreach ($value as $item) $parts[] = $this->stringify($item);

            return implode(', ', array_filter($parts));
        }

        return trim(wp_strip_all_tags((string) $value));
    }
}
