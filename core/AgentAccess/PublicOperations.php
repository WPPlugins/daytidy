<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\BookingCommands;
use DayTidy\Application\OfferingQueries;
use DayTidy\Application\Selection;
use DayTidy\Application\ServiceError;

final class PublicOperations
{
    private Store $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
    }

    /**
     * @param array<string, string> $input
     * @return array{0:array<string,mixed>,1:string}
     */
    public function query(string $operation, array $input, string $offering): array
    {
        if (isset($input['locale']) && strlen($input['locale']) > 30)
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        [$locale, $language] = PublicLocale::resolve($input['locale'] ?? null);
        $switched = self::switchLocale($locale);
        try { return [$this->project($operation, $input, $offering, $locale), $language]; }
        finally { if ($switched) restore_previous_locale(); }
    }

    /** @return array<string, mixed> */
    public function quote(Selection $selection, Activity $activity): array
    {
        [$locale] = PublicLocale::resolve(null);
        $switched = self::switchLocale($locale);
        try
        {
            $result = (new BookingCommands())->quote($selection);
            $this->store->atomic(function () use ($activity): void
            {
                if (!Site::available($this->store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
                $activity->audit('quote_create', 'allowed');
            });
            $quote = $result->toArray();
            if (GuestSettings::enabled($this->store))
                $quote['next_action'] = ['type' => 'guest_quote_required', 'url' => Site::endpoint('guest/quotes')];
            else $quote['participant_rows'] = [];
            return $quote;
        }
        finally { if ($switched) restore_previous_locale(); }
    }

    private static function switchLocale(string $locale): bool
    {
        if (determine_locale() === $locale) return false;
        if (!switch_to_locale($locale)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return true;
    }

    /**
     * @param array<string, string> $input
     * @return array<string, mixed>
     */
    private function project(string $operation, array $input, string $offering, string $locale): array
    {
        $queries = new OfferingQueries();
        if ($operation === 'findAvailableSlots') return $this->search($queries, $input, $offering, $locale);

        $limit = PublicRequest::limit($input['limit'] ?? null);
        if ($operation === 'listOfferings')
        {
            $search = $input['query'] ?? '';
            $cursor = new PublicCursor($this->store, 'offerings/id-asc', $locale, $limit, [$search]);
            $after = $cursor->decode($input['cursor'] ?? null);
            $page = $queries->search($search, $limit, $after === null ? 0 : PublicRequest::id($after));

            return ['items' => $page->items(), 'page' => ['next_cursor' => $cursor->encode($page->nextPosition())]];
        }

        $offering = PublicRequest::id($offering);
        if ($operation === 'getOffering')
        {
            $detail = $queries->detail($offering);
            $detail['availability_search'] = [
                'operation_id' => 'findAvailableSlots',
                'rest_url' => Site::endpoint('offerings/' . $offering . '/availability/search'),
            ];
            if (Site::a2aStatus($this->store) === 'available')
                $detail['availability_search']['a2a_operation'] = 'availability.search';

            return $detail;
        }

        $option = PublicRequest::id($input['option_id'] ?? '');
        $quantity = PublicRequest::id($input['quantity'] ?? '1');
        $resource = isset($input['resource_id']) ? PublicRequest::id($input['resource_id']) : null;
        $range = PublicRequest::range($input);
        $cursor = new PublicCursor($this->store, 'availability/start-asc', $locale, $limit, [
            $offering, $option, $quantity, $resource, $range->toArray(),
        ]);
        $page = $queries->availability($offering, $option, $range, $quantity, $resource, $limit,
            $cursor->decode($input['cursor'] ?? null));

        return $page->projection() + ['page' => ['next_cursor' => $cursor->encode($page->slots()->nextPosition())]];
    }
    /**
     * @param array<string, string> $input
     * @return array<string, mixed>
     */
    private function search(OfferingQueries $queries, array $input, string $offering, string $locale): array
    {
        $offering_id = PublicRequest::id($offering);
        $option = PublicRequest::id($input['option_id'] ?? '');
        $quantity = PublicRequest::id($input['quantity'] ?? '1');
        $resource = isset($input['resource_id']) ? PublicRequest::id($input['resource_id']) : null;
        $limit = PublicRequest::id($input['limit'] ?? '3');
        if ($limit > 20) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        $entity = $queries->published($offering_id);
        $timezone = $entity->getTimeZone();
        $search = PublicRequest::availabilitySearch($input, $timezone);
        $cursor = new PublicCursor($this->store, 'availability/search-start-asc', $locale, $limit, [
            $offering_id, $option, $quantity, $resource, $search->filters(),
        ]);
        $position = $cursor->decode($input['cursor'] ?? null);
        $had_match = $position !== null && substr($position, 0, 1) === '1';
        $public = [];
        $page = $queries->findAvailableSlots($entity, $option, $search, $quantity, $resource, $limit,
            $position === null ? null : substr($position, 1), $public);
        $slots = $page->items();
        $next = $page->nextPosition();
        $had_match = $had_match || count($slots) > 0;
        $result = [
            'offering_id' => $offering_id, 'option_id' => $option, 'timezone' => $timezone->getName(),
            'slots' => $slots, 'search_complete' => $next === null,
            'next_cursor' => $cursor->encode($next === null ? null : ($had_match ? '1' : '0') . $next),
        ];
        if ($resource !== null) $result['resource_id'] = $resource;
        $resources = [];
        foreach ($slots as $slot)
            foreach (($slot['resource_ids'] ?? []) as $id) $resources[$id] = $public[$id];
        if ($resources) $result['resources'] = array_values($resources);
        if ($next === null && !$had_match) $result['next_action'] = ['type' => 'expand_search'];

        return $result;
    }

}
