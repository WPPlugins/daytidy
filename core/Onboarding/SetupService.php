<?php
namespace DayTidy\Onboarding;

use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\OfferingTypes;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\RepeatTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Data\ResourceTypes;
use DayTidy\Data\Weekdays;
use DayTidy\Db\SessionScheduler;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Modules\Booking\Core\PaymentForm;
use DayTidy\Modules\Booking\Offering\Handlers\OfferingOptions as OfferingOptionsHandler;
use DayTidy\Modules\Booking\Offering\Handlers\Options as BookingOptionsHandler;
use DayTidy\Modules\Offering\Core\Handlers\ScheduleMetabox;
use DayTidy\Modules\Offering\Core\Module as OfferingModule;
use DayTidy\Options\General as GeneralOption;
use DayTidy\Options\Payment as PaymentOption;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Recurrence\Factory as RecurrenceFactory;
use DayTidy\Resources\Repository as ResourceRepository;
use DayTidy\Verticals\Registry as VerticalRegistry;
use DateInterval;
use DateTimeImmutable;
use Exception;
use Webilia\WP\TimeZone;
use WP_Error;
use WP_Post;

class SetupService
{
    const PAYMENT_NONE = 'none';
    const PAYMENT_OFFLINE = 'offline';

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $results = AjaxValidationResult::valid();
        $type = sanitize_key((string) ($data['use_case'] ?? ''));

        if (!UseCases::isSupported($type))
        {
            $results->addError(esc_html__('Select a supported DayTidy use case.', 'daytidy'));
        }

        if (trim((string) ($data['offering_title'] ?? '')) === '')
        {
            $results->addError(esc_html__('Enter a title for the first offering.', 'daytidy'));
        }

        $payment = sanitize_key((string) ($data['payment_mode'] ?? self::PAYMENT_NONE));
        if (!in_array($payment, [self::PAYMENT_NONE, self::PAYMENT_OFFLINE], true))
        {
            $results->addError(esc_html__('Select a valid payment mode.', 'daytidy'));
        }

        if ($payment === self::PAYMENT_OFFLINE && (float) ($data['price'] ?? 0) < 0)
        {
            $results->addError(esc_html__('Price cannot be negative.', 'daytidy'));
        }

        $duration = isset($data['duration_minutes']) ? absint($data['duration_minutes']) : 60;
        if ($duration < 15)
        {
            $results->addError(esc_html__('Duration must be at least 15 minutes.', 'daytidy'));
        }

        $start_date = trim((string) ($data['start_date'] ?? ''));
        if (array_key_exists('start_date', $data) && $start_date === '')
        {
            $results->addError(esc_html__('Enter a valid start date.', 'daytidy'));
        }
        else if ($start_date !== '' && !$this->validDate($start_date))
        {
            $results->addError(esc_html__('Enter a valid start date.', 'daytidy'));
        }

        $start_time = trim((string) ($data['start_time'] ?? ''));
        if ($start_time !== '' && !$this->validTime($start_time))
        {
            $results->addError(esc_html__('Enter a valid start time.', 'daytidy'));
        }

        $end_time = trim((string) ($data['end_time'] ?? ''));
        if ($end_time !== '' && !$this->validTime($end_time))
        {
            $results->addError(esc_html__('Enter a valid resource end time.', 'daytidy'));
        }

        $resource_start_time = $start_time !== '' ? $start_time : '10:00';
        $resource_end_time = $end_time !== '' ? $end_time : '17:00';
        if ($this->shouldValidateResourceWindow($type, $data) && $this->validTime($resource_start_time) && $this->validTime($resource_end_time) && $this->timeMinutes($resource_end_time) <= $this->timeMinutes($resource_start_time))
        {
            $results->addError(esc_html__('Resource end time must be after the start time.', 'daytidy'));
        }
        else if ($this->shouldValidateResourceWindow($type, $data) && $this->validTime($resource_start_time) && $this->validTime($resource_end_time) && ($this->timeMinutes($resource_start_time) + $duration) > $this->timeMinutes($resource_end_time))
        {
            $results->addError(esc_html__('Resource availability must cover the full booking duration.', 'daytidy'));
        }

        if (UseCases::usesWeeklyAvailability($type) && (!$this->hasWeekdays($data) || !count($this->weekdays($data['weekdays'] ?? []))))
        {
            $results->addError(esc_html__('Select at least one weekday.', 'daytidy'));
        }

        if ($this->shouldCreateResourceFromData($type, $data))
        {
            if (!$this->canManageResources())
            {
                $results->addError(esc_html__('You do not have permission to create resources.', 'daytidy'));
            }

            if (array_key_exists('resource_name', $data) && trim((string) $data['resource_name']) === '')
            {
                $results->addError(esc_html__('Enter a resource or staff name.', 'daytidy'));
            }
        }

        $page_mode = sanitize_key((string) ($data['page_mode'] ?? 'create'));
        if (!in_array($page_mode, ['create', 'existing', 'later'], true))
        {
            $results->addError(esc_html__('Select a valid booking page option.', 'daytidy'));
        }

        if ($page_mode === 'existing' && !$this->validExistingPage(absint($data['page_id'] ?? 0)))
        {
            $results->addError(esc_html__('Select a published page you can edit or choose to create a new page.', 'daytidy'));
        }
        else if ($page_mode === 'create' && !$this->canCreatePublishedPage())
        {
            $results->addError(esc_html__('You do not have permission to create a published booking page.', 'daytidy'));
        }

        return $results;
    }

    /**
     * @param mixed[] $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $validation = $this->validate($data);
        if (!$validation->validRequest())
        {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Validation failures are diagnostic exception text, not rendered HTML.
            throw new Exception(implode(' ', array_unique($validation->errors())));
        }

        $request = $this->normalize($data);
        $this->ensureVerticalEnabled($request['use_case']);

        $offering_id = $this->createOffering($request);
        $resource_id = $this->maybeCreateResource($offering_id, $request);

        $this->storeSchedule($offering_id, $request);
        $this->generateSessions($offering_id);
        $this->storeBookingData($offering_id, $request, $resource_id);
        $this->maybeUseOfflinePayments($request);

        $page_id = $this->ensureBookingPage($offering_id, $request);

        (new State())->complete([
            'use_case' => $request['use_case'],
            'offering_id' => $offering_id,
            'page_id' => $page_id,
        ]);

        $booking_shortcode_available = $this->bookingShortcodeAvailable();

        return [
            'offering_id' => $offering_id,
            'page_id' => $page_id,
            'resource_id' => $resource_id,
            'edit_url' => get_edit_post_link($offering_id, 'raw'),
            'page_edit_url' => $page_id > 0 ? get_edit_post_link($page_id, 'raw') : '',
            'page_url' => $page_id > 0 ? get_permalink($page_id) : '',
            'settings_url' => admin_url('admin.php?page=daytidy-settings&tab=modules'),
            'payments_url' => $booking_shortcode_available ? admin_url('admin.php?page=daytidy-settings&tab=' . PaymentForm::TAB) : '',
            'booking_module_enabled' => $booking_shortcode_available,
        ];
    }

    /**
     * @param mixed[] $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $type = OfferingTypes::normalize((string) ($data['use_case'] ?? OfferingTypes::EVENT));
        $preset = VerticalRegistry::onboardingPresets()[$type] ?? VerticalRegistry::all()[$type] ?? [];
        $labels = is_array($preset['labels'] ?? null) ? $preset['labels'] : [];
        $resource = is_array($preset['resources'] ?? null) ? $preset['resources'] : [];
        $duration = $this->durationMinutes((string) ($preset['duration'] ?? 'PT1H'));
        $payment = sanitize_key((string) ($data['payment_mode'] ?? self::PAYMENT_NONE));
        if (!in_array($payment, [self::PAYMENT_NONE, self::PAYMENT_OFFLINE], true)) $payment = self::PAYMENT_NONE;

        return [
            'use_case' => $type,
            'preset' => $preset,
            'offering_title' => sanitize_text_field((string) ($data['offering_title'] ?? $this->defaultOfferingTitle($type))),
            'option_title' => sanitize_text_field((string) ($data['option_title'] ?? ($labels['option'] ?? esc_html__('Standard', 'daytidy')))),
            'resource_name' => sanitize_text_field((string) ($data['resource_name'] ?? ($resource['label'] ?? esc_html__('Provider', 'daytidy')))),
            'create_resource' => $this->shouldCreateResource($type, $data, $resource),
            'payment_mode' => $payment,
            'price' => $payment === self::PAYMENT_OFFLINE ? max(0, (float) ($data['price'] ?? 25)) : 0,
            'capacity' => max(1, absint($data['capacity'] ?? ($preset['capacity'] ?? 10))),
            'duration_minutes' => max(15, absint($data['duration_minutes'] ?? $duration)),
            'start_date' => sanitize_text_field((string) ($data['start_date'] ?? $this->defaultStartDate($type))),
            'start_time' => $this->time((string) ($data['start_time'] ?? '10:00'), '10:00'),
            'end_time' => $this->time((string) ($data['end_time'] ?? '17:00'), '17:00'),
            'weekdays' => $this->requestWeekdays($data),
            'page_mode' => sanitize_key((string) ($data['page_mode'] ?? 'create')),
            'page_id' => absint($data['page_id'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $request
     */
    private function createOffering(array $request): int
    {
        $post_id = wp_insert_post([
            'post_type' => OfferingPost::PT,
            'post_status' => 'publish',
            'post_title' => $request['offering_title'],
            'post_content' => '',
            'post_author' => get_current_user_id(),
        ], true);

        if ($post_id instanceof WP_Error || absint($post_id) <= 0)
        {
            throw new Exception(esc_html__('The first offering could not be created.', 'daytidy'));
        }

        $offering_id = absint($post_id);
        update_post_meta($offering_id, OfferingModule::OFFERING_TYPE_META, $request['use_case']);

        return $offering_id;
    }

    /**
     * @param array<string, mixed> $request
     */
    private function storeSchedule(int $offering_id, array $request): void
    {
        $entity = new OfferingEntity($offering_id, Config::general());
        $schedule = $this->scheduleData($request);

        (new ScheduleMetabox())->save($entity, $schedule);
        $this->storeRecurrence($entity, $schedule);
    }

    /**
     * @param array<string, mixed> $schedule
     */
    private function storeRecurrence(OfferingEntity $entity, array $schedule): void
    {
        $recurrence = RecurrenceFactory::recurrence($schedule, (new TimeZone($schedule['timezone'] ?? $entity->id()))->get());
        if (!$recurrence)
        {
            $entity->meta_delete('daytidy_recurrence_rule');
            $entity->meta_delete('daytidy_dtstart');

            return;
        }

        $entity->meta_store([
            'daytidy_recurrence_rule' => $recurrence->rfcString(),
            'daytidy_dtstart' => $recurrence->getDTStartRule(),
        ]);
    }

    private function generateSessions(int $offering_id): void
    {
        $entity = new OfferingEntity($offering_id, Config::general());
        $frequency = (string) $entity->meta_get('daytidy_freq', RepeatTypes::CUSTOM);

        (new SessionScheduler())->reschedule($entity, SessionScheduler::getMaximum($frequency));
    }

    /**
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function scheduleData(array $request): array
    {
        if (UseCases::usesWeeklyAvailability((string) $request['use_case']))
        {
            return [
                'timezone' => 'global',
                'freq' => RepeatTypes::WEEKLY,
                'schedule_start' => $request['start_date'] . ' ' . $request['start_time'],
                'schedule_duration' => $this->durationParts($request['duration_minutes']),
                'interval' => 1,
                'finish_method' => 'until',
                'count' => 1,
                'schedule_until' => $this->scheduleUntil($request),
                'days' => $request['weekdays'],
                'sessions' => [],
            ];
        }

        $session = $this->sessionRange($request['start_date'], $request['start_time'], $request['duration_minutes']);

        return [
            'timezone' => 'global',
            'freq' => RepeatTypes::CUSTOM,
            'sessions' => [$session],
            'schedule_start' => $request['start_date'] . ' ' . $request['start_time'],
            'schedule_duration' => $this->durationParts($request['duration_minutes']),
            'interval' => 1,
            'finish_method' => 'count',
            'count' => 1,
            'schedule_until' => $this->scheduleUntil($request),
        ];
    }

    /**
     * @param array<string, mixed> $request
     */
    private function storeBookingData(int $offering_id, array $request, int $resource_id): void
    {
        $entity = new OfferingEntity($offering_id, Config::general());
        $fields = $this->presetFields($request['preset']['fields'] ?? []);

        (new OfferingOptionsHandler())->save($entity, [
            'options' => [
                1 => $this->optionData($request, $resource_id),
            ],
        ]);

        (new BookingOptionsHandler())->save($entity, [
            'booking' => [
                'method' => BookingMethods::DATE_TIME_OPTION,
                'auto_confirm' => 'global',
                'inherit_fields_from_global_options' => 0,
                'fields' => [
                    'booking' => $this->contactFields(),
                    'participant' => $fields,
                ],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function optionData(array $request, int $resource_id): array
    {
        $requires_resource = $resource_id > 0;

        return [
            'id' => 1,
            'title' => $request['option_title'],
            'price' => $request['price'],
            'count' => $request['capacity'],
            'min_buy' => 1,
            'max_buy' => '',
            'seats' => 1,
            'public_description' => '',
            'private_description' => '',
            'scheduling' => [
                'duration' => $this->durationParts($request['duration_minutes']),
                'duration_minutes' => $request['duration_minutes'],
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'resource_selection_mode' => $requires_resource ? ResourceSelectionModes::AUTO : ResourceSelectionModes::NONE,
                'eligible_resource_ids' => $requires_resource ? [$resource_id] : [],
                'capacity_behavior' => $requires_resource ? OptionCapacityBehaviors::OPTION_AND_RESOURCE : OptionCapacityBehaviors::OPTION_COUNT,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $request
     */
    private function maybeCreateResource(int $offering_id, array $request): int
    {
        if (!$request['create_resource']) return 0;

        if (!$this->canManageResources())
        {
            throw new Exception(esc_html__('You do not have permission to create resources.', 'daytidy'));
        }

        $repository = new ResourceRepository();
        $scope = ResourceScopes::enabled(ResourceScopes::OFFERING) ? ResourceScopes::OFFERING : ResourceScopes::GLOBAL;
        if ($repository->duplicateResourceId(
            (string) $request['resource_name'],
            $scope,
            $scope === ResourceScopes::OFFERING ? $offering_id : null
        ))
        {
            throw new Exception(esc_html__('A resource with this name already exists in this scope.', 'daytidy'));
        }

        $resource_id = $repository->createResource([
            'name' => $request['resource_name'],
            'type' => $request['use_case'] === OfferingTypes::APPOINTMENT ? ResourceTypes::STAFF : ResourceTypes::GENERIC,
            'scope' => $scope,
            'offering_id' => $scope === ResourceScopes::OFFERING ? $offering_id : null,
            'owner_user_id' => get_current_user_id(),
            'timezone' => wp_timezone_string(),
            'capacity' => $request['capacity'],
            'active' => 1,
        ]);

        if ($resource_id <= 0)
        {
            throw new Exception(esc_html__('The resource could not be created.', 'daytidy'));
        }

        $availability = [];
        foreach ($request['weekdays'] as $weekday)
        {
            $availability[] = [
                'weekday' => $weekday,
                'starts_at' => $request['start_time'],
                'ends_at' => $request['end_time'],
                'capacity' => $request['capacity'],
                'active' => 1,
            ];
        }

        $repository->replaceAvailability($resource_id, $availability);

        return $resource_id;
    }

    /**
     * @param array<string, mixed> $request
     */
    private function ensureBookingPage(int $offering_id, array $request): int
    {
        if ($request['page_mode'] === 'later') return 0;

        $shortcode = '[daytidy-booking id="' . $offering_id . '"]';
        if ($request['page_mode'] !== 'existing')
        {
            if (!$this->canCreatePublishedPage())
            {
                throw new Exception(esc_html__('You do not have permission to create a published booking page.', 'daytidy'));
            }

            $page_id = wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'publish',
                // translators: Placeholder values.
                'post_title' => sprintf(esc_html__('%s Booking', 'daytidy'), $request['offering_title']),
                'post_content' => $shortcode,
                'post_author' => get_current_user_id(),
            ], true);
        }
        else
        {
            $page_id = absint($request['page_id']);
            $page = get_post($page_id);
            if (!$this->isEditablePublicPage($page))
            {
                throw new Exception(esc_html__('The selected booking page is not available.', 'daytidy'));
            }

            $content = (string) $page->post_content;
            if (strpos($content, $shortcode) === false)
            {
                $content = trim($content);
                $content .= ($content === '' ? '' : "\n\n") . $shortcode;
            }

            $page_id = wp_update_post([
                'ID' => $page_id,
                'post_content' => wp_slash($content),
            ], true);
        }

        if ($page_id instanceof WP_Error || absint($page_id) <= 0)
        {
            throw new Exception(esc_html__('The booking page could not be created.', 'daytidy'));
        }

        return absint($page_id);
    }

    /**
     * @param array<string, mixed> $request
     */
    private function maybeUseOfflinePayments(array $request): void
    {
        if ($request['payment_mode'] !== self::PAYMENT_OFFLINE) return;

        $option = new PaymentOption();
        $payment = $option->get();
        if (!is_array($payment)) $payment = $option->default();

        $payment['method'] = 'gateways';
        update_option($option->key(), $payment, false);
    }

    private function ensureVerticalEnabled(string $type): void
    {
        $settings_option = new GeneralOption();
        $settings = $settings_option->get();
        $settings = is_array($settings) ? $settings : [];
        $modules = isset($settings['modules']) && is_array($settings['modules']) ? $settings['modules'] : [];
        $offering = isset($modules['offering/core']) && is_array($modules['offering/core']) ? $modules['offering/core'] : [];
        $enabled = VerticalRegistry::normalizeEnabled($offering[VerticalRegistry::SETTING_ENABLED_VERTICALS] ?? VerticalRegistry::defaultEnabled());

        if (!in_array($type, $enabled, true)) $enabled[] = $type;

        $offering[VerticalRegistry::SETTING_ENABLED_VERTICALS] = array_values(array_unique($enabled));
        $settings_option->merge([
            'modules' => [
                'offering/core' => $offering,
            ],
        ]);
    }

    /**
     * @param mixed $raw
     * @return array<int, array<string, mixed>>
     */
    private function presetFields($raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $fields = [];

        foreach (array_values($raw) as $index => $field)
        {
            if (!is_array($field)) continue;

            $id = $index + 1;
            $fields[$id] = [
                'type' => sanitize_key((string) ($field['type'] ?? 'text')),
                'label' => sanitize_text_field((string) ($field['label'] ?? '')),
                'required' => !empty($field['required']) ? 1 : 0,
            ];
        }

        return $fields;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function contactFields(): array
    {
        return [
            1 => [
                'type' => 'text',
                'label' => esc_html__('First Name', 'daytidy'),
                'required' => 1,
                'system' => 'first_name',
            ],
            2 => [
                'type' => 'text',
                'label' => esc_html__('Last Name', 'daytidy'),
                'required' => 1,
                'system' => 'last_name',
            ],
            3 => [
                'type' => 'email',
                'label' => esc_html__('Email', 'daytidy'),
                'required' => 1,
                'system' => 'email',
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function durationParts(int $minutes): array
    {
        $days = intdiv($minutes, 1440);
        $minutes -= $days * 1440;
        $hours = intdiv($minutes, 60);
        $minutes -= $hours * 60;

        return [
            'days' => $days,
            'hours' => $hours,
            'minutes' => $minutes,
        ];
    }

    private function durationMinutes(string $duration): int
    {
        try
        {
            $interval = new DateInterval($duration);

            return ($interval->d * 1440) + ($interval->h * 60) + $interval->i;
        }
        catch (Exception $e)
        {
            return 60;
        }
    }

    private function sessionRange(string $date, string $time, int $duration_minutes): string
    {
        $start = new DateTimeImmutable($date . ' ' . $time, wp_timezone());
        $end = $start->modify('+' . $duration_minutes . ' minutes');

        return $start->format('Y/m/d H:i') . ' - ' . $end->format('Y/m/d H:i');
    }

    /**
     * @param array<string, mixed> $request
     */
    private function scheduleUntil(array $request): string
    {
        return (new DateTimeImmutable($request['start_date'] . ' ' . $request['start_time'], wp_timezone()))
            ->modify('+1 year')
            ->format('Y-m-d H:i');
    }

    private function defaultOfferingTitle(string $type): string
    {
        return OfferingTypes::label($type, 'main');
    }

    private function defaultStartDate(string $type): string
    {
        $days = in_array($type, [OfferingTypes::APPOINTMENT, OfferingTypes::SERVICE], true) ? 1 : 7;

        return (new DateTimeImmutable('now', wp_timezone()))->modify('+' . $days . ' days')->format('Y-m-d');
    }

    private function time(string $value, string $default): string
    {
        return $this->validTime($value) ? $value : $default;
    }

    /**
     * @param mixed $raw
     * @return string[]
     */
    private function weekdays($raw): array
    {
        $allowed = array_keys(Weekdays::get());
        $raw = is_array($raw) ? $raw : [];
        $weekdays = [];

        foreach ($raw as $weekday)
        {
            $weekday = strtoupper(sanitize_text_field((string) $weekday));
            if (in_array($weekday, $allowed, true)) $weekdays[] = $weekday;
        }

        return array_values(array_unique($weekdays));
    }

    /**
     * @param array<string, mixed> $data
     * @return string[]
     */
    private function requestWeekdays(array $data): array
    {
        $weekdays = $this->weekdays($data['weekdays'] ?? []);
        if (count($weekdays)) return $weekdays;

        return [
            Weekdays::MONDAY,
            Weekdays::TUESDAY,
            Weekdays::WEDNESDAY,
            Weekdays::THURSDAY,
            Weekdays::FRIDAY,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hasWeekdays(array $data): bool
    {
        return array_key_exists('weekdays', $data) && is_array($data['weekdays']);
    }

    /**
     * @param mixed[] $data
     * @param mixed[] $resource
     */
    private function shouldCreateResource(string $type, array $data, array $resource): bool
    {
        if (!OfferingTypes::isResourceManaged($type)) return false;
        if (array_key_exists('create_resource', $data)) return !empty($data['create_resource']);

        return !empty($resource['enabled']);
    }

    private function validDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        $valid = $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;

        if (is_array($errors))
        {
            $valid = $valid && (int) $errors['warning_count'] === 0 && (int) $errors['error_count'] === 0;
        }

        return $valid;
    }

    private function validTime(string $value): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    private function timeMinutes(string $value): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $value));

        return ($hours * 60) + $minutes;
    }

    /**
     * @param mixed[] $data
     */
    private function shouldValidateResourceWindow(string $type, array $data): bool
    {
        return $this->shouldCreateResourceFromData($type, $data);
    }

    /**
     * @param mixed[] $data
     */
    private function shouldCreateResourceFromData(string $type, array $data): bool
    {
        $preset = VerticalRegistry::onboardingPresets()[$type] ?? VerticalRegistry::all()[$type] ?? [];
        $resource = is_array($preset['resources'] ?? null) ? $preset['resources'] : [];

        return $this->shouldCreateResource($type, $data, $resource);
    }

    private function validExistingPage(int $page_id): bool
    {
        return $this->isEditablePublicPage($page_id > 0 ? get_post($page_id) : null);
    }

    private function canCreatePublishedPage(): bool
    {
        if (!function_exists('current_user_can')) return true;

        return current_user_can('edit_pages') && current_user_can('publish_pages');
    }

    private function canManageResources(): bool
    {
        if (!function_exists('current_user_can')) return true;

        return current_user_can(Capabilities::MANAGE_RESOURCES);
    }

    private function bookingShortcodeAvailable(): bool
    {
        return function_exists('shortcode_exists') && shortcode_exists('daytidy-booking');
    }

    private function isEditablePublicPage(?WP_Post $page): bool
    {
        return $page instanceof WP_Post && $page->post_type === 'page' && $page->post_status === 'publish' && current_user_can('edit_post', $page->ID);
    }
}
