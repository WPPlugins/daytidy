<?php
namespace DayTidy\Entities;

use DayTidy\Booking\Appointments;
use Webilia\UI\Badge;

use DayTidy\Booking\Draft;
use DayTidy\Booking\Refund;
use DayTidy\Booking\StateService;
use DayTidy\Booking\Transaction;
use DayTidy\Config;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\GeneralSettings;
use DayTidy\Data\PaymentStatus;
use DayTidy\DateTime;
use DayTidy\Interfaces\PaymentGateway\Gateway;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Render\Price;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use Webilia\WP\Entities\Post;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use WP_Post;

class Booking extends Post
{
    public const REF_META_KEY = 'daytidy_ref';

    private GeneralSettings $settings;

    /**
     * Constructor
     *
     * @param int $id
     */
    public function __construct(int $id)
    {
        parent::__construct($id);

        // General Settings
        $this->settings = Config::general();
    }

    /**
     * @return Offering|null
     */
    public function offering(): ?Offering
    {
        // Offering ID
        $offering_id = $this->meta_get('daytidy_offering_id', 0);

        // Offering Entity
        return $offering_id ? new Offering($offering_id, $this->settings) : null;
    }

    public function total(): Price
    {
        $terms = \DayTidy\Booking\DepositPayments::terms($this->id());
        if ($terms) return new Price(\DayTidy\Booking\DepositPolicy::amount($terms['total'], $terms['currency']),
            $terms['currency'], $this->offering() ? $this->offering()->getCurrencyPosition() : $this->settings->currencyPosition());
        $total = $this->meta_get('daytidy_total', 0);
        return $this->price($total);
    }

    public function getGateway(): Gateway
    {
        return $this->getTransaction()
            ->getGateway();
    }

    /**
     * @param float $price
     * @return Price
     */
    public function price(float $price): Price
    {
        $offering = $this->offering();
        if ($offering)
        {
            $currency = $offering->getCurrency();
            $currency_position = $offering->getCurrencyPosition();
        }
        else
        {
            $currency = $this->settings->currency();
            $currency_position = $this->settings->currencyPosition();
        }

        return new Price($price, $currency, $currency_position);
    }

    public function bookingStatus(): string
    {
        return BookingStatus::label($this->bookingStatusValue());
    }

    public function paymentStatus(): string
    {
        return PaymentStatus::label($this->paymentStatusValue());
    }

    public function bookingBadge(): string
    {
        $status = $this->bookingStatusValue();
        return '<span class="wui daytidy-ui">' . Badge::render(['class' => $this->badgeClasses($status, 'booking'), 'label' => $this->bookingStatus(), 'tone' => $this->badgeTone($status, 'booking')]) . '</span>';
    }

    public function paymentBadge(): string
    {
        $status = $this->paymentStatusValue();
        return '<span class="wui daytidy-ui">' . Badge::render(['class' => $this->badgeClasses($status, 'payment'), 'label' => $this->paymentStatus(), 'tone' => $this->badgeTone($status, 'payment')]) . '</span>';
    }

    private function badgeTone(string $status, string $dimension): string
    {
        if (in_array($status, ['confirmed', 'completed', 'paid', 'not_required'], true)) return 'success';
        if (in_array($status, ['declined', 'cancelled', 'expired', 'failed', 'refunded', 'partially_refunded'], true)) return 'danger';
        if ($dimension === 'payment' && in_array($status, ['pending', 'partially_paid'], true)) return 'warning';
        return 'neutral';
    }

    private function badgeClasses(string $status, string $dimension): string
    {
        $classes = [
            'daytidy-booking-status-badge',
            'daytidy-booking-status-badge-' . sanitize_html_class($dimension),
            'daytidy-booking-status-badge-' . sanitize_html_class(str_replace('_', '-', $status)),
            'daytidy-booking-status-badge-' . sanitize_html_class($status),
        ];

        return implode(' ', array_unique($classes));
    }

    public function statusBadges(): string
    {
        return '<div class="daytidy-booking-status-badges">
            ' . $this->bookingBadge() . $this->paymentBadge() . '
        </div>';
    }

    public function bookingStatusValue(): string
    {
        return (new StateService())->status($this->id(), StateService::DIMENSION_BOOKING);
    }

    public function paymentStatusValue(): string
    {
        return (new StateService())->status($this->id(), StateService::DIMENSION_PAYMENT);
    }

    public function optionsSummary(): string
    {
        $offering = $this->offering();
        $post = $offering ? $offering->get() : null;
        if (!$post instanceof WP_Post || $post->post_type !== OfferingPost::PT)
        {
            return esc_html__('Unknown offering', 'daytidy');
        }

        $data = $this->getData();

        $options_str = '';
        $options = $data->getOptions();

        foreach ($options as $option_id => $count)
        {
            if (!$count) continue;

            $option = $offering->getOptions()->get($option_id);
            if (!$option) continue;

            $count_str = $count > 1 ? ' <span class="daytidy-booking-option-count">(' . $count . ')</span>' : '';

            $options_str .= '<li>' . $option->title() . $count_str . '</li>';
        }

        $option_count = $data->getTotalOptions();
        $option_count_str = $option_count > 1 ? ' <span class="daytidy-booking-total-option-count">(' . $option_count . ')</span>' : '';
        $title = esc_html($post->post_title);
        $url = get_permalink($post);
        if ($url) $title = '<a href="' . esc_url($url) . '">' . $title . '</a>';

        return '<div class="daytidy-booking-options-summary">
            <div class="daytidy-bts-top">' . $title . $option_count_str . '</div>
            <div class="daytidy-bts-bottom">
                <ul class="daytidy-bts-options">' . $options_str . '</ul>
            </div>
        </div>';
    }

    public function sessionSummary(): string
    {
        $data = $this->getData();
        if ($data->usesAppointments())
            return '<ul class="daytidy-ul">' . implode('', array_map(static fn(string $label): string => '<li>' . esc_html($label) . '</li>', (new Appointments($data))->labels())) . '</ul>';

        $session_str = '';
        $sessions = $data->getAllSessions();

        foreach ($sessions as $session)
        {
            $session_str .= '<li>' . DateTime::render($session, DateTimeFormat::wp(), $this->offering()->getTimeZone()) . '</li>';
        }

        return '<div class="daytidy-booking-session-summary">
            <ul class="daytidy-bds-sessions daytidy-ul">' . $session_str . '</ul>
        </div>';
    }

    public function resourcesSummary(): string
    {
        $data = $this->getData();
        if ($data->usesAppointments())
        {
            $repository = new ResourcesRepository();
            $items = '';
            foreach ($data->getAppointments() as $id => $item)
            {
                $resource = $repository->resource($item['resource_id']);
                $option = $data->getOffering()->getOptions()->get($item['option_id']);
                if ($resource && $option) $items .= '<li>' . esc_html($option->title() . ' #' . explode('_', $id)[1] . ': ' . $resource->name()) . '</li>';
            }

            return $items ? '<ul class="daytidy-ul">' . $items . '</ul>' : '';
        }

        $resources = $data->getResources();
        if (!count($resources)) return '';

        $offering = $this->offering();
        $repository = new ResourcesRepository();
        $items = '';

        foreach ($resources as $option_id => $resource_id)
        {
            $resource = $repository->resource(absint($resource_id));
            if (!$resource instanceof Resource) continue;

            $option_label = '';
            if ($offering)
            {
                $option = $offering->getOptions()->get(absint($option_id));
                if ($option) $option_label = '<span class="daytidy-booking-resource-option-label">' . esc_html($option->title()) . ':</span> ';
            }

            $items .= '<li>' . $option_label . esc_html($resource->name()) . '</li>';
        }

        if (!$items) return '';

        return '<div class="daytidy-booking-resource-summary">
            <ul class="daytidy-bds-resources daytidy-ul">' . $items . '</ul>
        </div>';
    }

    public function refId(): string
    {
        return $this->meta_get(self::REF_META_KEY, '');
    }

    public function getData(): Draft
    {
        return (new Draft())->byJson(
            $this->meta_get('daytidy_booking', '{}')
        );
    }

    public function getTransaction(): Transaction
    {
        return (new Transaction())->byJson(
            $this->meta_get('daytidy_transaction', '{}')
        );
    }

    public function refundableAmount(): float
    {
        return Refund::defaultAmount($this);
    }

    public function refundCurrency(): string
    {
        return Refund::currency($this);
    }

    public function canRefundCharge(): bool
    {
        try
        {
            $transaction = $this->getTransaction();
            if (!$transaction->getGatewayRefId()) return false;

            return Refund::supportsGateway($transaction->getGateway());
        }
        catch (\Throwable $e)
        {
            return false;
        }
    }
}
