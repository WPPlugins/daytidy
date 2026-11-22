<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ConfigurationQueries;
use DayTidy\Application\ServiceError;
use DayTidy\Booking\CheckoutReservation;
use DayTidy\Booking\Records;
use DayTidy\Config;
use DayTidy\Db;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Modules;
use DayTidy\Posts\Offering;
use DayTidy\Resources\AvailabilityEngine;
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
            if ($option->requiresResource() && !$engine->resourcesForOption($offering, $option))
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
