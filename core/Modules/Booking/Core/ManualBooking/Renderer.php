<?php
namespace DayTidy\Modules\Booking\Core\ManualBooking;

use DayTidy\Booking\Draft;
use DayTidy\Booking\Id;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\BookingStatus;
use DayTidy\Data\Gateways;
use DayTidy\Data\PaymentStatus;
use DayTidy\Data\ResourceScopes;
use DayTidy\Entities\Booking as BookingEntity;
use DayTidy\Entities\Offering;
use DayTidy\Form;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Payment\Gateway as PaymentGateway;
use DayTidy\Plugin\Profile;
use DayTidy\Render\Price;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use DayTidy\Sessions\Session;
use DateTime;
use DateTimeZone;
use Webilia\WP\Formats\Date as DateFormat;
use Webilia\WP\Formats\DateTime as DateTimeFormat;
use Webilia\WP\Formats\Time as TimeFormat;
use Webilia\WP\Traits\View;

class Renderer
{
    use View;

    private const DATE_BATCH_SIZE = 20;

    private const DATE_MORE_VALUE = '__daytidy_manual_more_dates';

    public function __construct()
    {
        self::$profile = Profile::getInstance();
    }

    public function initial(int $post_id): string
    {
        return self::view()->render('metaboxes.booking.manual', [
            'post_id' => $post_id,
            'nonce' => wp_create_nonce('daytidy-manual-booking'),
            'draft_id' => Id::generate(),
            'empty_state' => self::view()->render('metaboxes.booking.manual-empty'),
            'offering_picker' => Form::autosuggest([
                'source' => \DayTidy\Posts\Offering::PT,
                'name' => 'daytidy_manual[offering]',
                'id' => 'daytidy-manual-booking-offering',
                'label' => '',
                'placeholder' => esc_html__('Search offerings', 'daytidy'),
                'limit' => 1,
                'min_characters' => 1,
            ]),
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function content(array $data): string
    {
        $builder = new DraftBuilder();
        $draft = $builder->build($data);

        if (!$draft)
        {
            return self::view()->render('metaboxes.booking.manual-empty');
        }

        $offering = $draft->getOffering();
        $pricing = $draft->hasOptions() && $draft->hasSessions() ? $draft->getPricing(false, false) : [];
        $is_free_booking = $this->isFreeBooking($pricing);
        $price = (new Price())->byOffering($offering);
        $gateways = $this->gateways($pricing);
        $gateway = sanitize_key((string) ($data['gateway'] ?? $this->defaultGateway($pricing)));
        if (!isset($gateways[$gateway])) $gateway = $this->defaultGateway($pricing);
        $data['gateway'] = $gateway;
        $validation = (new Validator())->validate($draft, $data);
        $statuses = $this->statuses($data, $pricing);
        [$fields] = $offering->getBookingFields();
        $booking_fields = isset($fields['booking']) && is_array($fields['booking']) ? $fields['booking'] : [];
        $participant_fields = isset($fields['participant']) && is_array($fields['participant']) ? $fields['participant'] : [];
        $date_limit = $this->dateLimit($data);
        [$dates, $has_more_dates] = $this->dates($offering, $date_limit);

        return self::view()->render('metaboxes.booking.manual-content', [
            'data' => $data,
            'draft' => $draft,
            'offering' => $offering,
            'method' => $draft->getBookingMethod(),
            'dates' => $dates,
            'date_limit' => $date_limit,
            'date_batch_size' => self::DATE_BATCH_SIZE,
            'date_more_value' => self::DATE_MORE_VALUE,
            'has_more_dates' => $has_more_dates,
            'times' => $this->times($offering, sanitize_text_field((string) ($data['date'] ?? ''))),
            'sessions' => $this->sessions($offering),
            'options' => $this->options($offering, $draft),
            'resources' => $this->resources($draft, $data),
            'booking_fields' => $this->visibleBookingFields($builder, $booking_fields),
            'participant_fields' => $participant_fields,
            'pricing' => $pricing,
            'price' => $price,
            'gateways' => $gateways,
            'gateway' => $gateway,
            'is_free_booking' => $is_free_booking,
            'statuses' => $statuses,
            'warnings' => $validation['warnings'],
            'errors' => $validation['errors'],
            'contact' => $builder->contact($data),
        ]);
    }

    /**
     * @return \DayTidy\OfferingOptions\OfferingOption[]
     */
    private function options(Offering $offering, Draft $draft): array
    {
        if ($draft->getBookingMethod() === BookingMethods::OPTION_SESSION) return $offering->getOptions()->all();

        return $offering->getOptions()->setSessions($draft->getAllSessions())->all();
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    private function resources(Draft $draft, array $data): array
    {
        $requirements = $draft->getResourceRequirements();
        $selected_resources = isset($data['resources']) && is_array($data['resources']) ? $data['resources'] : [];
        $override = !empty($data['allow_conflicts']);
        $repository = null;

        foreach ($requirements as $option_id => $requirement)
        {
            $selected = absint($selected_resources[$option_id] ?? ($requirement['selected'] ?? 0));
            $choices = isset($requirement['choices']) && is_array($requirement['choices']) ? $requirement['choices'] : [];
            $option = $requirement['option'] ?? null;

            if ($override && $option instanceof OfferingOption)
            {
                if (!$repository) $repository = new ResourcesRepository();

                $choices = $this->eligibleResourceChoices($draft, $option, $repository);
                $requirement['choices'] = $choices;
                $requirements[$option_id] = $requirement;
            }

            if ($selected <= 0 || isset($choices[$selected]) || $override) continue;

            if (!$repository) $repository = new ResourcesRepository();

            $resource = $repository->resource($selected);
            if (!$resource) continue;

            $requirement['choices'] = [$selected => $resource->name()] + $choices;
            $requirements[$option_id] = $requirement;
        }

        return $requirements;
    }

    /**
     * @return array<int, string>
     */
    private function eligibleResourceChoices(
        Draft $draft,
        OfferingOption $option,
        ResourcesRepository $repository
    ): array
    {
        $resources = $repository->resources([
            'scope' => ResourceScopes::GLOBAL,
            'active' => true,
            'limit' => 0,
        ]);

        if (ResourceScopes::enabled(ResourceScopes::OFFERING))
        {
            $resources = array_merge($resources, $repository->resources([
                'scope' => ResourceScopes::OFFERING,
                'offering_id' => $draft->getOffering()->id(),
                'active' => true,
                'limit' => 0,
            ]));
        }

        $eligible_ids = $option->eligibleResourceIds();
        $choices = [];

        foreach ($resources as $resource)
        {
            if (!$resource instanceof Resource) continue;
            if (count($eligible_ids) && !in_array($resource->id(), $eligible_ids, true)) continue;

            $choices[$resource->id()] = $resource->name();
        }

        return $choices;
    }

    /**
     * @param mixed[] $fields
     * @return mixed[]
     */
    private function visibleBookingFields(DraftBuilder $builder, array $fields): array
    {
        $system_field_ids = array_values($builder->systemFieldIds($fields));
        if (!count($system_field_ids)) return $fields;

        return array_diff_key($fields, array_flip($system_field_ids));
    }

    public function edit(int $post_id): string
    {
        $booking = new BookingEntity($post_id);

        return self::view()->render('metaboxes.booking.manual-edit', [
            'booking' => $booking,
            'transaction' => $booking->getTransaction(),
        ]);
    }

    /**
     * @param mixed[] $pricing
     * @return array<string, string>
     */
    private function gateways(array $pricing): array
    {
        if ($this->isFreeBooking($pricing))
        {
            return [
                Gateways::FREE => esc_html__('Free', 'daytidy'),
            ];
        }

        $gateways = [];

        foreach ([Gateways::ONSITE, Gateways::WIRE_TRANSFER, Gateways::WOO_CART] as $key)
        {
            $gateway = PaymentGateway::get($key);
            if ($gateway && $gateway->enabled()) $gateways[$key] = $gateway->name();
        }

        return $gateways;
    }

    /**
     * @param mixed[] $pricing
     */
    private function defaultGateway(array $pricing): string
    {
        if ($this->isFreeBooking($pricing)) return Gateways::FREE;

        $gateways = $this->gateways($pricing);

        foreach ([Gateways::ONSITE, Gateways::WIRE_TRANSFER, Gateways::WOO_CART] as $gateway)
        {
            if (isset($gateways[$gateway])) return $gateway;
        }

        return '';
    }

    /**
     * @param mixed[] $pricing
     */
    private function isFreeBooking(array $pricing): bool
    {
        return empty($pricing) || (float) ($pricing['payable'] ?? 0) <= 0;
    }

    /**
     * @param mixed[] $data
     * @param mixed[] $pricing
     * @return array{booking_status: string, payment_status: string}
     */
    private function statuses(array $data, array $pricing): array
    {
        $payment = isset($data['payment_status'])
            ? PaymentStatus::normalize((string) $data['payment_status'])
            : PaymentStatus::UNPAID;
        if (!empty($pricing) && $this->isFreeBooking($pricing)) $payment = PaymentStatus::PAID;

        return [
            'booking_status' => isset($data['booking_status'])
                ? sanitize_key((string) $data['booking_status'])
                : BookingStatus::CONFIRMED,
            'payment_status' => $payment,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function sessions(Offering $offering): array
    {
        $sessions = [];

        foreach ($offering->getUpcomingSessions(100) as $session)
        {
            $value = $session->startDateTime(DateTimeFormat::tech(), new \DateTimeZone('UTC'));
            $sessions[$value] = $session->periodDateTime();
        }

        return $sessions;
    }

    /**
     * @param mixed[] $data
     */
    private function dateLimit(array $data): int
    {
        $limit = absint($data['date_limit'] ?? self::DATE_BATCH_SIZE);
        if ($limit <= self::DATE_BATCH_SIZE) return self::DATE_BATCH_SIZE;

        return (int) (ceil($limit / self::DATE_BATCH_SIZE) * self::DATE_BATCH_SIZE);
    }

    /**
     * @return array{0: array<string, string>, 1: bool}
     */
    private function dates(Offering $offering, int $limit): array
    {
        $dates = [];
        $available_dates = $offering->getUpcomingDates($limit + 1);

        foreach (array_slice($available_dates, 0, $limit) as $session)
        {
            $value = $session->startDate(DateFormat::tech());
            $dates[$value] = $session->startDate(DateFormat::wp());
        }

        return [$dates, count($available_dates) > $limit];
    }

    /**
     * @return array<string, string>
     */
    private function times(Offering $offering, string $date): array
    {
        if (!$date) return [];

        $times = [];
        try
        {
            $datetime = new DateTime($date, $offering->getTimeZone());
        }
        catch (\Exception $e)
        {
            return [];
        }

        $utc = new DateTimeZone('UTC');
        $now = new DateTime('now', $utc);

        foreach ($offering->getDateSessions($datetime, false) as $session)
        {
            if (!($session instanceof Session)) continue;
            if ($this->sessionHasEnded($session, $now, $utc)) continue;
            $times[$session->startTime(TimeFormat::tech())] = $session->startTime(TimeFormat::wp());
        }

        return $times;
    }

    private function sessionHasEnded(Session $session, DateTime $now, DateTimeZone $utc): bool
    {
        try
        {
            $end = new DateTime($session->endDateTime(DateTimeFormat::tech(), $utc), $utc);
        }
        catch (\Exception $e)
        {
            return true;
        }

        return $end <= $now;
    }
}
