<?php

namespace DayTidy\Modules\Booking\CustomerPortal;

use DayTidy\Booking\Appointments;
use DayTidy\Assets;

use DayTidy\DateTime as DayTidyDateTime;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Plugin\Profile;
use DayTidy\Resources\Repository as ResourcesRepository;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use Webilia\WP\Traits\View;

class Renderer
{
    use View;

    private UrlService $urls;
    private CancellationPolicy $cancellation;

    public function __construct(?UrlService $urls = null, ?CancellationPolicy $cancellation = null)
    {
        self::$profile = Profile::getInstance();
        $this->urls = $urls ?: new UrlService();
        $this->cancellation = $cancellation ?: new CancellationPolicy();
    }

    /**
     * @param int[] $booking_ids
     */
    public function list(array $booking_ids): string
    {
        Assets::enqueueFrontend(['portal']);
        if (!count($booking_ids))
        {
            return self::view()->render('customer-portal.empty', [
                'message' => esc_html__('No bookings were found for your account.', 'daytidy'),
            ]);
        }

        return self::view()->render('customer-portal.list', [
            'items' => array_map([$this, 'listItem'], $booking_ids),
        ]);
    }

    public function guestRoot(): string
    {
        Assets::enqueueFrontend(['portal']);
        return self::view()->render('customer-portal.guest-root');
    }

    public function invalidAccess(): string
    {
        Assets::enqueueFrontend(['portal']);
        return self::view()->render('customer-portal.guest-root', [
            'tone' => 'danger',
            'message' => esc_html__('We could not find a booking for this portal link.', 'daytidy'),
        ]);
    }

    public function detail(int $booking_id, string $token, bool $can_manage): string
    {
        Assets::enqueueFrontend(['portal']);
        $booking = new BookingEntity($booking_id);
        $can_cancel = $this->cancellation->allowed($booking_id);

        return self::view()->render('customer-portal.detail', [
            'booking_id' => $booking_id,
            'token' => $token,
            'nonce_send' => wp_create_nonce('daytidy-customer-portal-send-code'),
            'nonce_verify' => wp_create_nonce('daytidy-customer-portal-verify-code'),
            'nonce_cancel' => wp_create_nonce('daytidy-customer-portal-cancel'),
            'portal_url' => $this->portalUrl(),
            'can_manage' => $can_manage,
            'can_pay_balance' => \DayTidy\Modules\Booking\Core\InstallmentActions::canPay($booking_id),
            'payment_summary' => \DayTidy\Booking\DepositPayments::amounts($booking_id),
            'can_cancel' => $can_cancel,
            'is_cancelled' => $booking->bookingStatusValue() === 'cancelled',
            'cannot_cancel_reason' => $can_cancel ? '' : $this->cancellation->lastReason(),
            'summary' => $this->summary($booking),
            'sections' => $this->sections($booking),
        ]);
    }

    private function portalUrl(): string
    {
        $page_id = PortalSettings::pageId();
        $url = $page_id ? get_permalink($page_id) : '';

        return $url ?: home_url('/');
    }

    /**
     * @return mixed[]
     */
    private function listItem(int $booking_id): array
    {
        $booking = new BookingEntity($booking_id);

        return [
            'id' => $booking_id,
            'title' => $this->offeringTitle($booking),
            'date' => $this->sessionSummary($booking, 'j F Y · g:i A'),
            'booking_badge' => $booking->bookingBadge(),
            'payment_badge' => $booking->paymentBadge(),
            'url' => $this->urls->bookingUrl($booking_id),
        ];
    }

    /**
     * @return mixed[]
     */
    private function summary(BookingEntity $booking): array
    {
        return [
            'ref' => $booking->refId(),
            'offering' => $this->offeringTitle($booking),
            'date' => $this->sessionSummary($booking, 'j F Y · g:i A'),
            'booking_status' => $booking->bookingStatus(),
            'payment_status' => $booking->paymentStatus(),
            'booking_badge' => $booking->bookingBadge(),
            'payment_badge' => $booking->paymentBadge(),
            'total' => $booking->total()->render(),
            'email' => sanitize_email((string) get_post_meta($booking->id(), 'daytidy_email', true)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sections(BookingEntity $booking): array
    {
        return [
            'sessions' => $this->sessions($booking, 'j F Y · g:i A'),
            'options' => $this->options($booking),
            'participants' => $this->participants($booking),
            'resources' => $this->resources($booking),
            'coupon' => $this->coupon($booking),
        ];
    }

    private function offeringTitle(BookingEntity $booking): string
    {
        $offering = $booking->offering();
        $post = $offering ? $offering->get() : null;

        return $post ? (string) $post->post_title : esc_html__('Booking', 'daytidy');
    }

    private function sessionSummary(BookingEntity $booking, string $format = ''): string
    {
        $sessions = $this->sessions($booking, $format);
        if (!count($sessions)) return '';

        return (string) ($sessions[0] ?? '');
    }

    /**
     * @return string[]
     */
    private function sessions(BookingEntity $booking, string $format = ''): array
    {
        $draft = $booking->getData();
        if ($draft->usesAppointments()) return array_values((new Appointments($draft))->labels());
        $offering = $booking->offering();
        $tz = $offering ? $offering->getTimeZone() : null;
        $sessions = [];
        $format = $format ?: DateTimeFormat::wp();

        try
        {
            foreach ($booking->getData()->getAllSessions() as $session)
            {
                $sessions[] = DayTidyDateTime::render($session, $format, $tz);
            }
        }
        catch (\Throwable $e)
        {
            $sessions = [];
        }

        if (!count($sessions))
        {
            $session = (string) get_post_meta($booking->id(), 'daytidy_session', true);
            if ($session) $sessions[] = DayTidyDateTime::render($session, $format, $tz);
        }

        return $sessions;
    }

    /**
     * @return mixed[]
     */
    private function options(BookingEntity $booking): array
    {
        $offering = $booking->offering();
        if (!$offering) return [];

        $items = [];
        try
        {
            foreach ($booking->getData()->getOptions() as $option_id => $quantity)
            {
                $quantity = absint($quantity);
                if ($quantity <= 0) continue;

                $option = $offering->getOptions()->get(absint($option_id));
                if (!$option) continue;

                $items[] = [
                    'title' => $option->title(),
                    'quantity' => $quantity,
                    'price' => $booking->price($option->price())->render(),
                ];
            }
        }
        catch (\Throwable $e)
        {
            $items = [];
        }

        return $items;
    }

    /**
     * @return array<int, array{name: string, role: string}>
     */
    private function resources(BookingEntity $booking): array
    {
        $offering = $booking->offering();
        $repository = new ResourcesRepository();
        $items = [];

        $draft = $booking->getData();
        foreach ($draft->getResources() as $option_id => $resource_id)
        {
            $resource = $repository->resource(absint($resource_id));
            if (!$resource) continue;

            $service_id = $draft->usesAppointments() ? ($draft->getAppointments()[$option_id]['option_id'] ?? 0) : absint($option_id);
            $option = $offering ? $offering->getOptions()->get($service_id) : null;
            $items[] = [
                'name' => $resource->name(),
                'role' => $option ? $option->title() : '',
            ];
        }

        return $items;
    }

    /**
     * @return mixed[]
     */
    private function participants(BookingEntity $booking): array
    {
        $items = [];
        try
        {
            $position = 0;
            foreach ($booking->getData()->getMappedParticipants(true) as $participant)
            {
                $position++;
                if (!is_array($participant)) continue;

                $name = trim($this->field($participant['first_name'] ?? []) . ' ' . $this->field($participant['last_name'] ?? []));
                $email = $this->participantEmail($participant);
                $fields = $this->participantFields($participant);

                if ($name === '' && $email === '' && !count($fields)) continue;

                $items[] = [
                    'label' => $name ?: ($email ?: $this->participantLabel($position)),
                    'email' => $email,
                    'fields' => $fields,
                ];
            }
        }
        catch (\Throwable $e)
        {
            $items = [];
        }

        return $items;
    }

    private function participantLabel(int $position): string
    {
        return sprintf(
            /* translators: %d: participant number. */
            esc_html__('Participant #%d', 'daytidy'),
            $position
        );
    }

    private function coupon(BookingEntity $booking): string
    {
        try
        {
            return (string) $booking->getTransaction()->getCouponCodes();
        }
        catch (\Throwable $e)
        {
            return '';
        }
    }

    /**
     * @param mixed[] $field
     */
    private function field(array $field): string
    {
        return $this->stringify($field['value'] ?? '');
    }

    /**
     * @param mixed[] $participant
     * @return array<int, array{label: string, value: string}>
     */
    private function participantFields(array $participant): array
    {
        $fields = [];
        foreach ($participant as $key => $field)
        {
            if (!is_array($field)) continue;
            if ($this->isPrimaryParticipantField((string) $key, $field)) continue;

            $label = trim(wp_strip_all_tags((string) ($field['label'] ?? '')));
            $value = $this->field($field);
            if ($label === '' || $value === '') continue;

            $fields[] = [
                'label' => $label,
                'value' => $value,
            ];
        }

        return $fields;
    }

    /**
     * @param mixed[] $field
     */
    private function isPrimaryParticipantField(string $key, array $field): bool
    {
        $system = (string) ($field['system'] ?? $key);

        return in_array($system, ['first_name', 'last_name', 'email'], true);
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

    /**
     * @param mixed[] $participant
     */
    private function participantEmail(array $participant): string
    {
        if (isset($participant['email']) && is_array($participant['email'])) return $this->field($participant['email']);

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
}
