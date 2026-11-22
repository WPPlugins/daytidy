<?php

namespace DayTidy\Application;

/**
 * @phpstan-type SelectionItem array{option_id: int, quantity: int, session_starts_at: string, seats?: int, session_ends_at?: string, resource_id?: int}
 */
final class Selection
{
    private int $offering_id;
    private string $gateway;
    /** @var list<SelectionItem> */
    private array $items;
    private string $coupon;
    private ?string $mode;

    /**
     * @param array<int, SelectionItem> $items
     */
    public function __construct(int $offering_id, string $gateway, array $items, string $coupon = '', ?string $mode = null)
    {
        if ($offering_id < 1 || !preg_match('/^.{1,100}$/usD', $gateway) || !preg_match('/^.{0,100}$/usD', $coupon)
            || count($items) < 1 || count($items) > 50)
        {
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        }

        foreach ($items as $item)
        {
            if (!is_array($item) || !is_int($item['option_id'] ?? null) || $item['option_id'] < 1
                || !is_int($item['quantity'] ?? null) || $item['quantity'] < 1
                || !is_string($item['session_starts_at'] ?? null)
                || (array_key_exists('session_ends_at', $item) && !is_string($item['session_ends_at']))
                || array_diff(array_keys($item), ['option_id', 'quantity', 'session_starts_at', 'session_ends_at', 'seats', 'resource_id']))
            {
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            }

            foreach (['seats', 'resource_id'] as $key)
            {
                if (array_key_exists($key, $item) && (!is_int($item[$key]) || $item[$key] < 1))
                    throw new ServiceError(ServiceError::INVALID_ARGUMENT);
            }
        }

        $this->offering_id = $offering_id;
        $this->gateway = $gateway;
        $this->items = array_values($items);
        $this->coupon = $coupon;
        $this->mode = $mode;
    }

    public function offeringId(): int
    {
        return $this->offering_id;
    }

    public function gateway(): string
    {
        return $this->gateway;
    }

    /** @return list<SelectionItem> */
    public function items(): array
    {
        return $this->items;
    }

    public function coupon(): string
    {
        return $this->coupon;
    }

    public function mode(): ?string
    {
        return $this->mode;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $selection = ['offering_id' => $this->offering_id, 'gateway' => $this->gateway, 'items' => $this->items];
        if ($this->coupon !== '') $selection['coupon'] = $this->coupon;
        if ($this->mode !== null) $selection['appointment_mode'] = $this->mode;

        return $selection;
    }
}
