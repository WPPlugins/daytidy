<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ConfigurationQueries;
use DayTidy\Application\BookingFields;
use DayTidy\Application\OfferingQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Appointments;
use DayTidy\Booking\Records;
use DayTidy\Config;
use DayTidy\Db;
use DayTidy\Data\Gateways;
use DayTidy\Data\OfferingTypes;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Modules;
use DayTidy\Posts\Offering;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\Recurrence\IntradaySchedule;
use DayTidy\Verticals\Registry;

final class Publication
{
    private Db $db;
    private Transaction $transaction;

    public function __construct(Db $db, Transaction $transaction)
    {
        $this->db = $db;
        $this->transaction = $transaction;
    }

    /** @return array{from:string,to:string,fingerprint:string} */
    public function inspect(WriteAccess $actor, int $id, bool $publish, bool $locked = false): array
    {
        if ($locked)
        {
            $type = $this->db->getVar($this->db->prepare('SELECT post_type FROM #__posts WHERE ID=%d FOR UPDATE', $id));
            $this->transaction->check();
            if ($type !== Offering::PT) throw new ServiceError(ServiceError::NOT_FOUND);
            wp_cache_delete($id, 'posts');
            wp_cache_delete($id, 'post_meta');
        }

        $this->authorize($actor, $id);
        $projection = (new ConfigurationQueries($this->db))->offering($actor, $id, true)->projection();
        $from = $publish ? 'draft' : 'publish';
        $to = $publish ? 'publish' : 'draft';
        if ($projection['publication_state'] !== $from) throw new ServiceError(ServiceError::INVALID_STATE);

        if ($publish) $this->assertPublishable($id, $projection);
        else if ($this->hasReservations($id, $locked)) throw new ServiceError('booking_conflict');

        return ['from' => $from, 'to' => $to, 'fingerprint' => ConfigurationProjection::revision([
            $actor->blogId(), $actor->userId(), $id, $from, $to, $projection['revision'], EditorRevision::offering($id),
        ])];
    }

    public function write(WriteAccess $actor, int $id, string $from, string $to): void
    {
        $this->authorize($actor, $id);
        if (get_post_status($id) !== $from) throw new ServiceError('stale_revision');

        $result = wp_update_post(['ID' => $id, 'post_status' => $to], true);
        $this->transaction->assertBoundary();
        $this->transaction->check();
        if (is_wp_error($result) || !$result) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $this->authorize($actor, $id);
        wp_cache_delete($id, 'posts');
        if (get_post_status($id) !== $to) throw new ServiceError(ServiceError::INVALID_STATE);
        EditorRevision::advanceOffering($id);
        $this->transaction->assertBoundary();
    }

    private function authorize(WriteAccess $actor, int $id): void
    {
        $actor->assertConfigurationRead();
        $type = get_post_type_object(Offering::PT);
        if (!$type || get_post_type($id) !== Offering::PT || !$actor->offeringAllowed($id))
            throw new ServiceError(ServiceError::NOT_FOUND);
        if (!current_user_can($type->cap->publish_posts) || !current_user_can('edit_post', $id))
            throw new ServiceError(ServiceError::FORBIDDEN);
    }

    /** @return array<mixed> */
    public function readiness(WriteAccess $actor, int $id): array
    {
        $actor->assertConfigurationRead();
        $view = (new ConfigurationQueries($this->db))->offering($actor, $id, true)->projection();
        $offering = new OfferingEntity($id, Config::general());
        $engine = AvailabilityEngine::snapshot();
        $blocking = [];
        $warnings = [];
        foreach ($view['warnings'] as $warning)
        {
            if (in_array($warning['code'], ['invalid_identifier', 'invalid_value', 'invalid_interval',
                'invalid_quantity', 'missing_schedule', 'inconsistent_duration', 'unsupported_mode'], true)) $blocking[] = $warning;
            else $warnings[] = $warning;
        }

        if (empty($view['title']['configured'])) $blocking[] = ['code' => 'missing_title', 'path' => 'title'];
        if (!in_array($view['type']['effective'], Registry::enabled(Config::module('offering/core')), true))
            $blocking[] = ['code' => 'vertical_unavailable', 'path' => 'type'];

        $index = IntradaySchedule::read($offering);
        $upcoming = $index ? $index->hasUpcoming() : $this->db->getVar($this->db->prepare(
            'SELECT id FROM #__daytidy_sessions WHERE offering_id=%d AND starts_at_utc>=UTC_TIMESTAMP() LIMIT 1', $id
        ));
        $this->transaction->check();
        if (!$upcoming) $blocking[] = ['code' => 'schedule_exhausted', 'path' => 'schedule'];
        if (Modules::enabled('booking/core'))
        {
            $options = $offering->getOptions()->all();
            if (!$options) $blocking[] = ['code' => 'missing_options', 'path' => 'options'];
            $priced = false;
            $appointments = Appointments::enabled($offering, $offering->getBookingMethod());
            $checkAvailability = [];
            foreach ($options as $option)
            {
                $path = 'options.' . $option->id();
                $validDuration = !$appointments || $option->durationMinutes() > 0;
                $hasPrimary = $option->requiresResource() && $engine->resourcesForOption($offering, $option);
                $hasRequired = count($engine->requiredResourcesForOption($offering, $option)) === count($option->requiredResourceIds());
                if (!$validDuration)
                    $blocking[] = ['code' => 'service_duration_required', 'path' => $path . '.duration'];
                if ($option->requiresResource() && !$hasPrimary)
                    $blocking[] = ['code' => 'resource_not_eligible', 'path' => $path . '.eligible_resource_ids'];
                if (!$hasRequired)
                    $blocking[] = ['code' => 'resource_not_eligible', 'path' => $path . '.required_resource_ids'];
                if ($validDuration && $hasPrimary && $hasRequired) $checkAvailability[] = $option;
                $priced = $priced || $option->price() > 0;
            }

            if ($upcoming && $offering->getType() === OfferingTypes::APPOINTMENT)
            {
                foreach ((new OfferingQueries())->appointmentReadiness($offering, $checkAvailability) as $optionId => $code)
                {
                    $issue = ['code' => $code, 'path' => 'options.' . $optionId . '.availability'];
                    if ($code === 'appointment_availability_impossible') $blocking[] = $issue;
                    else $warnings[] = $issue;
                }
            }

            if ($priced && !Gateways::paid()) $blocking[] = ['code' => 'payment_method_required', 'path' => 'payment'];
            if ((new BookingFields($offering))->requiresBrowser())
                $warnings[] = ['code' => 'browser_form_required', 'path' => 'booking_form'];
        }

        $coverage = IntradaySchedule::coverage($offering);
        if ($coverage && $coverage['refill_at_utc'] <= gmdate('Y-m-d H:i:s'))
            $warnings[] = ['code' => 'schedule_horizon_near', 'path' => 'schedule'];
        return ['offering_id' => $id, 'ready' => !$blocking, 'blockers' => $blocking, 'warnings' => $warnings, 'schedule_coverage' => $coverage];
    }

    /** @param array<string, mixed> $view */
    private function assertPublishable(int $id, array $view): void
    {
        Input::name($view['title']['configured'], 'title');
        if (!in_array($view['type']['effective'], Registry::enabled(Config::module('offering/core')), true))
            Input::invalid('type', ServiceError::FEATURE_UNAVAILABLE);

        if (!Modules::enabled('booking/core')) return;
        foreach ($view['warnings'] as $warning)
            if (in_array($warning['code'], ['invalid_identifier', 'invalid_value', 'unsupported_mode'], true))
                Input::invalid('configuration', ServiceError::INVALID_STATE);

        $offering = new OfferingEntity($id, Config::general());
        $engine = new AvailabilityEngine(null, $this->db);
        foreach ($offering->getOptions()->all() as $option)
            if (($option->requiresResource() && !$engine->resourcesForOption($offering, $option))
                || count($engine->requiredResourcesForOption($offering, $option)) !== count($option->requiredResourceIds()))
                throw new ServiceError('booking_conflict');
        $this->transaction->check();
    }

    private function hasReservations(int $id, bool $locked): bool
    {
        $capacity = Records::ACTIVE_CAPACITY;
        $suffix = $locked ? ' FOR UPDATE' : '';
        $bookingIds = $this->db->getCol($this->db->prepare(
            "SELECT booking_post_id FROM #__daytidy_booking_lines WHERE offering_id=%d AND session_ends_at > UTC_TIMESTAMP()
             AND {$capacity} LIMIT 1{$suffix}", $id
        ));
        $this->transaction->check();
        if ($bookingIds) return true;

        return CheckoutReservation::hasActiveHoldForOffering($this->db, $id, $locked);
    }
}
