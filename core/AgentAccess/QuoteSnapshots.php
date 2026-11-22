<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\BookingFields;
use DayTidy\Application\OfferingQueries;
use DayTidy\Application\Quote;
use DayTidy\Application\Selection;
use DayTidy\Application\ServiceError;

final class QuoteSnapshots
{
    private Store $store;

    public function __construct(Store $store) { $this->store = $store; }

    /** @return array<string, mixed> */
    public function quoteSnapshot(Quote $quote): array
    {
        if ($quote->blogId() !== $this->store->blog()) throw new ServiceError(ServiceError::FORBIDDEN);
        $data = $quote->toArray();
        $expires = (int) strtotime($data['expires_at']);
        if ($expires <= time()) throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        $offering = (new OfferingQueries())->published($quote->selection()->offeringId());
        $identity = $this->store->identity();
        return [
            'kind' => 'quote', 'data' => $data, 'method' => $quote->method(), 'expires' => $expires,
            'fields_hash' => (new BookingFields($offering))->configurationHash(),
            'audience' => Site::resource(), 'key_version' => $identity['key_version'],
        ];
    }

    /** @param array<mixed> $snapshot */
    public function quote(array $snapshot): Quote
    {
        if (($snapshot['audience'] ?? '') !== Site::resource()
            || ($snapshot['key_version'] ?? null) !== $this->store->identity()['key_version'])
            throw new ServiceError(ServiceError::QUOTE_EXPIRED);
        $data = $snapshot['data'];
        $selection = $data['selection'];
        unset($data['selection']);
        return new Quote($this->store->blog(), new Selection($selection['offering_id'], $selection['gateway'],
            $selection['items'], $selection['coupon'] ?? '', $selection['appointment_mode'] ?? null), $data, $snapshot['method']);
    }
}
