<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ServiceError;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\OfferingTypes;
use DayTidy\Data\RepeatTypes;
use DayTidy\Db;
use DayTidy\Entities\Offering;
use DayTidy\Modules;
use DayTidy\Modules\Booking\Offering\Handlers\OfferingOptions;
use DayTidy\Modules\Booking\Offering\Handlers\Options;
use DayTidy\Modules\Offering\Core\Module as OfferingModule;
use DayTidy\OfferingOptions\OfferingOption;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\TimeZone;
use DayTidy\Verticals\Registry;

final class OfferingChanges
{
    private const METHODS = [BookingMethods::DATE_TIME_OPTION, BookingMethods::OPTION_SESSION, BookingMethods::SESSION_OPTION];
    private Db $db;
    private Transaction $transaction;

    public function __construct(Db $db, Transaction $transaction)
    {
        $this->db = $db;
        $this->transaction = $transaction;
    }

    /** @return array<mixed> */
    public function plan(WriteAccess $actor, Command $command, ?ConfigurationProjection $projection, ?PlanState $state = null, bool $live = false): array
    {
        $id = $command->id();
        $input = Input::object($command->values(), ['title', 'type', 'booking', 'schedule', 'options', 'content',
            'featured_image', 'taxonomies', 'term_definitions'], 'offering');
        if ($id && (!$projection || !$actor->offeringAllowed($id))) throw new ServiceError(ServiceError::NOT_FOUND);
        $view = $projection ? $projection->projection() : null;
        $status = $live ? 'publish' : 'draft';
        if ($view && $view['publication_state'] !== $status) Input::invalid('offering', ServiceError::INVALID_STATE);
        if (!$actor->offeringAllowed($id ?? 0)) throw new ServiceError(ServiceError::FORBIDDEN);

        $booked = $id ? $this->bookedOptions($id) : [];
        if (!$live && $booked && array_intersect(array_keys($input), ['booking', 'schedule', 'type']))
            Input::invalid('offering', 'booking_conflict');

        $before = $id ? [] : null;
        $after = [];
        $payload = [];
        if (!$id || array_key_exists('title', $input))
        {
            if ($id) $before['title'] = $view['title']['configured'];
            $payload['title'] = $after['title'] = Input::name($input['title'] ?? null, 'offering.title');
        }

        if (array_key_exists('content', $input))
        {
            if ($id) $before['content'] = OfferingDetails::contentView((string) get_post_field('post_content', $id, 'raw'));
            $payload['content'] = $after['content'] = OfferingDetails::content($input['content']);
        }

        if (array_key_exists('featured_image', $input))
        {
            if ($id) $before['featured_image'] = OfferingDetails::thumbnail((int) get_post_meta($id, '_thumbnail_id', true));
            $payload['featured_image'] = OfferingDetails::intentImage($input['featured_image']);
            $after['featured_image'] = OfferingDetails::thumbnail($payload['featured_image']);
        }

        if (array_key_exists('taxonomies', $input) || array_key_exists('term_definitions', $input))
        {
            $taxonomyPlan = OfferingTaxonomies::plan($id ?? 0, $input['taxonomies'] ?? [], $input['term_definitions'] ?? []);
            if (!$taxonomyPlan['assignments']) Input::invalid('offering.taxonomies');
            $payload['taxonomies'] = $taxonomyPlan;
            [$oldTerms, $newTerms, $definitions] = OfferingTaxonomies::preview($taxonomyPlan);
            if ($id) $before['taxonomies'] = $oldTerms;
            $after['taxonomies'] = $newTerms;
            if ($definitions) $after['term_definitions'] = $definitions;
        }

        $planned = $state ? $state->offering($id) : null;
        $entity = $planned ?? new Offering($id ?? 0, Config::general());
        $this->transaction->check();
        $type = $entity->getType();
        if (!$id || array_key_exists('type', $input))
        {
            $enabled = Registry::enabled(Config::module('offering/core'));
            $type = Input::choice(array_key_exists('type', $input) ? $input['type'] : ($enabled[0] ?? OfferingTypes::DEFAULT),
                OfferingTypes::types(), 'offering.type');
            if (!in_array($type, $enabled, true) && (!$id || $type !== $entity->getType()))
                Input::invalid('offering.type', ServiceError::FEATURE_UNAVAILABLE);
            if ($id) $before['type'] = $view['type']['configured'];
            $payload['type'] = $after['type'] = $type;
        }

        if (array_intersect(array_keys($input), ['options', 'booking']) && !Modules::enabled('booking/core'))
            Input::invalid('offering.booking', ServiceError::FEATURE_UNAVAILABLE);

        $booking = $planned ? $planned->meta_get('daytidy_booking', '') : ($id ? get_post_meta($id, 'daytidy_booking', true) : []);
        $independent = is_array($booking) && !empty($booking['independent_appointments']);
        $method = $entity->getBookingMethod();
        if (array_key_exists('booking', $input))
        {
            if ($booking !== '' && !is_array($booking)) Input::invalid('offering.booking', ServiceError::INVALID_STATE);
            $patch = Input::object($input['booking'], ['method', 'independent_appointments'], 'offering.booking');
            if (!$patch) Input::invalid('offering.booking');
            if ($id) $before['booking'] = [
                'method' => $view['booking_method']['effective'], 'independent_appointments' => $independent,
            ];
            if (array_key_exists('method', $patch))
                $method = Input::choice($patch['method'], self::METHODS, 'offering.booking.method', 'unsupported_mode');
            if (array_key_exists('independent_appointments', $patch))
                $independent = Input::boolean($patch['independent_appointments'], 'offering.booking.independent_appointments');
            $after['booking'] = ['method' => $method, 'independent_appointments' => $independent];
            $payload['booking'] = array_replace((array) $booking, $after['booking']);
        }

        if (array_intersect(array_keys($input), ['booking', 'schedule', 'type', 'options']))
        {
            if (!in_array($method, self::METHODS, true) || ($independent && ($type !== OfferingTypes::APPOINTMENT || $method !== BookingMethods::OPTION_SESSION)))
                Input::invalid('offering.booking', 'unsupported_mode');
        }

        if (array_key_exists('schedule', $input))
        {
            $payload['schedule'] = Schedule::normalize($input['schedule']);
            if ($id) $before['schedule'] = Schedule::display($view['schedule'], $view['timezone']['configured'] ?? 'global');
            $after['schedule'] = Schedule::fromCanonical($payload['schedule']);
        }

        $storedOptions = $planned ? $planned->meta_get('daytidy_offering_options', '')
            : ($id ? get_post_meta($id, 'daytidy_offering_options', true) : []);
        $aliases = [];
        $pools = [];
        $poolRevisions = [];
        if (array_key_exists('options', $input))
        {
            if ($storedOptions !== '' && !is_array($storedOptions)) Input::invalid('offering.options', ServiceError::INVALID_STATE);
            $options = OptionChanges::prepare($actor, $entity, $input['options'], (array) ($storedOptions ?: []), $booked, $independent, $state, $live);
            $payload['options'] = $options['payload'];
            if ($id) $before['options'] = $options['before'];
            $after['options'] = $options['after'];
            $aliases = $options['aliases'];
            $pools = $options['pools'];
            $poolRevisions = $options['pool_revisions'];
        }

        if (isset($payload['booking']))
        {
            $options = $payload['options'] ?? $storedOptions;
            foreach ((array) ($options ?: []) as $option)
            {
                if (!is_array($option)) Input::invalid('offering.options');
                $configured = new OfferingOption($entity, $option);
                if ($independent && $configured->durationMinutes() < 1) Input::invalid('offering.options.scheduling.duration');
                if (!$independent && $configured->requiredResourceIds()) Input::invalid('offering.options.scheduling.required_resource_ids', 'unsupported_mode');
            }
        }

        if (!$payload) Input::invalid('offering');
        $after['publication_state'] = $status;
        if ($id) $before['publication_state'] = $status;
        $this->transaction->check();
        $warnings = array_intersect(array_keys($payload), ['schedule', 'booking', 'options', 'type']) ? ['bookability_changed'] : [];
        $schedule = $payload['schedule'] ?? null;
        if ($type === OfferingTypes::APPOINTMENT && $schedule
            && in_array($schedule['freq'], [RepeatTypes::DAILY, RepeatTypes::WEEKLY, RepeatTypes::MONTHLY, RepeatTypes::YEARLY], true))
        {
            $duration = $schedule['schedule_duration'];
            $minutes = $duration['days'] * 1440 + $duration['hours'] * 60 + $duration['minutes'];
            foreach ((array) ($payload['options'] ?? $storedOptions ?: []) as $option)
            {
                if (!is_array($option)) continue;
                $service = (new OfferingOption($entity, $option))->durationMinutes();
                if ($service > 0 && $service < $minutes)
                {
                    $warnings[] = 'use_intraday_recurrence_for_short_appointments';
                    break;
                }
            }
        }

        return [
            'before' => $before, 'after' => $after, 'payload' => $payload, 'aliases' => $aliases, 'published' => [],
            'pools' => $pools, 'currency' => $entity->getCurrency(),
            'schedule_timezone' => !isset($payload['schedule']) ? null : ($payload['schedule']['timezone'] === 'global'
                ? TimeZone::global()->getName() : $payload['schedule']['timezone']),
            'warnings' => $warnings,
            'dependencies' => [$poolRevisions, $booked, $type, $method, $independent, TimeZone::global()->getName(), $entity->getCurrency(),
                $id ? (int) get_post_field('post_author', $id) : null,
                // A restricted projection can omit dependencies and legacy fields. Bind them privately.
                hash('sha256', serialize([$storedOptions, $booking])),
            ],
        ];
    }

    /**
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function save(Command $command, array $plan, callable $trackPost, WriteAccess $actor, callable $trackTerm): array
    {
        $actor->assertConfigurationRead();
        $payload = $plan['payload'];
        $id = $command->id();
        if (!$actor->offeringAllowed($id ?? 0)) throw new ServiceError(ServiceError::FORBIDDEN);
        $post = new OfferingPost();
        if ($id) $trackPost($id);
        if (!$id || isset($payload['title']) || isset($payload['content']))
        {
            $id = $post->writeConfigurationDraft($id, $payload['title'] ?? null, $actor, $payload['content'] ?? null);
            $trackPost($id);
            $this->transaction->assertBoundary();
            $this->transaction->check();
            $actor->assertConfigurationRead();
            $stored = get_post($id);
            if (!$stored || (isset($payload['title']) && $stored->post_title !== $payload['title'])
                || (isset($payload['content']) && $stored->post_content !== $payload['content'])
                || (!$command->id() && (int) $stored->post_author !== $actor->userId()))
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        $entity = new CheckedOffering($id, Config::general());
        if (isset($payload['type']))
        {
            (new OfferingModule())->storeOfferingType($entity, ['offering_type' => $payload['type'], 'id' => $command->id() ?? 0]);
            $this->transaction->check();
            if (get_post_meta($id, OfferingModule::OFFERING_TYPE_META, true) !== $payload['type'])
                throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        }

        if (isset($payload['booking'])) (new Options())->save($entity, ['booking' => $payload['booking']]);
        if (isset($payload['options'])) (new OfferingOptions())->storeOptions($entity, $payload['options']);
        if (isset($payload['schedule'])) Schedule::save($entity, $payload['schedule']);
        $terms = isset($payload['taxonomies'])
            ? OfferingTaxonomies::save($entity, $payload['taxonomies'], $this->transaction, $trackTerm, $actor) : null;
        if (isset($payload['featured_image']))
        {
            $actor->assertConfigurationRead();
            if (!$actor->offeringAllowed($id)) throw new ServiceError(ServiceError::FORBIDDEN);
            if (get_post_status($id) !== 'draft') throw new ServiceError(ServiceError::INVALID_STATE);
            OfferingDetails::setThumbnail($id, $payload['featured_image'], $this->transaction);
        }

        $this->transaction->check();
        return ['id' => $id, 'term_ids' => $terms['aliases'] ?? [], 'taxonomy_state' => $terms['expected'] ?? []];
    }

    /**
     * @param array<mixed> $plan
     * @param array<mixed> $taxonomyState
     */
    public function verify(int $id, array $plan, array $taxonomyState): void
    {
        $payload = $plan['payload'];
        if (isset($payload['content']) && get_post_field('post_content', $id, 'raw') !== $payload['content'])
            throw new ServiceError('configuration_conflict');
        if (isset($payload['featured_image']))
        {
            if ((int) get_post_meta($id, '_thumbnail_id', true) !== $payload['featured_image'])
                throw new ServiceError('configuration_conflict');
            if ($payload['featured_image']) OfferingDetails::image($payload['featured_image']);
        }

        OfferingTaxonomies::verify($id, $taxonomyState);
        if (isset($payload['schedule'])) Schedule::verify(new CheckedOffering($id, Config::general()), $payload['schedule']);
        $this->transaction->check();
    }

    /** @return array<mixed> */
    private function bookedOptions(int $offering): array
    {
        $ids = $this->db->getCol($this->db->prepare(
            'SELECT DISTINCT option_id FROM `#__daytidy_booking_lines` WHERE offering_id=%d ORDER BY option_id',
            $offering
        ));
        $this->transaction->check();
        return array_map('intval', $ids);
    }
}
