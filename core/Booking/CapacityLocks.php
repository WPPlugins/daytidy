<?php

namespace DayTidy\Booking;

use Closure;
use DayTidy\Db;

class CapacityLocks
{
    private Db $db;

    /**
     * @var string[]
     */
    private array $locks = [];

    /** @var array<int, int> */
    private static array $held = [];

    /** @var array<int, list<Closure>> */
    private static array $after_release = [];

    public function __construct(?Db $db = null)
    {
        $this->db = $db ?: new Db();
    }

    public function acquire(Draft $draft, int $timeout = 5, bool $preserve_existing_assignments = false): bool
    {
        return $this->acquireMany([$draft], $timeout, $preserve_existing_assignments);
    }

    /**
     * @param Draft[] $drafts
     */
    public function acquireMany(array $drafts, int $timeout = 5, bool $preserve_existing_assignments = false): bool
    {
        foreach ($drafts as $draft)
        {
            if (!$draft instanceof Draft) continue;

            $draft->lockResourceAssignments(!$preserve_existing_assignments);
        }

        return $this->acquireKeys($this->lockKeys($drafts), $timeout);
    }

    public function acquireOffering(int $id, int $timeout = 5): bool
    {
        return $this->acquireKeys([$this->lockKey('offering:' . $id)], $timeout);
    }

    /**
     * @param list<int> $offerings @param list<int> $resources
     * @param array<mixed> $resources
     */
    public function acquireConfiguration(array $offerings, array $resources, int $timeout = 5): bool
    {
        $keys = array_merge(
            array_map(fn(int $id): string => $this->lockKey('offering:' . $id), $offerings),
            array_map(fn(int $id): string => $this->lockKey('resource:' . $id), $resources)
        );
        $keys = array_values(array_unique($keys));
        sort($keys);
        return $this->acquireKeys($keys, $timeout);
    }

    public function acquireCouponConfiguration(int $timeout = 5): bool
    {
        return $this->acquireKeys([$this->lockKey('coupon-module')], $timeout);
    }

    public function acquireGlobalBookingForm(int $timeout = 5): bool
    {
        return $this->acquireKeys([$this->lockKey('booking-form')], $timeout);
    }

    /** @param list<string> $codes */
    public function acquireCoupons(array $codes, int $timeout = 5): bool
    {
        $keys = array_map(fn(string $code): string => $this->lockKey('coupon:' . strtolower(trim($code))), $codes);
        $keys = array_values(array_unique($keys));
        sort($keys);
        return $this->acquireKeys($keys, $timeout);
    }

    /** @param list<int> $resourceIds */
    public function acquireResources(array $resourceIds, int $timeout = 5): bool
    {
        $keys = array_map(fn(int $id): string => $this->lockKey('resource:' . $id), $resourceIds);
        $keys = array_values(array_unique($keys));
        sort($keys);
        return $this->acquireKeys($keys, $timeout);
    }

    /** @param list<int> $resourceIds */
    public function ownsResources(array $resourceIds): bool
    {
        foreach ($resourceIds as $id)
            if ((int) $this->db->getVar($this->db->prepare('SELECT IS_USED_LOCK(%s)=CONNECTION_ID()', $this->lockKey('resource:' . $id))) !== 1)
                return false;
        return true;
    }

    /** @param list<string> $keys */
    private function acquireKeys(array $keys, int $timeout): bool
    {
        foreach ($keys as $key)
        {
            $locked = (int) $this->db->getVar(
                $this->db->prepare('SELECT GET_LOCK(%s, %d)', $key, $timeout)
            );

            if ($locked !== 1)
            {
                $this->release();

                return false;
            }

            $this->locks[] = $key;
            $connection = spl_object_id($this->db->wpdb());
            self::$held[$connection] = (self::$held[$connection] ?? 0) + 1;
        }

        return true;
    }

    public function release(): void
    {
        $connection = spl_object_id($this->db->wpdb());
        foreach (array_reverse($this->locks) as $key)
        {
            $this->db->getVar(
                $this->db->prepare('SELECT RELEASE_LOCK(%s)', $key)
            );
            self::$held[$connection]--;
        }

        $this->locks = [];
        if (!empty(self::$held[$connection])) return;

        $effects = self::$after_release[$connection] ?? [];
        unset(self::$held[$connection], self::$after_release[$connection]);
        foreach ($effects as $effect) $effect();
    }

    /** Run a committed effect after the last enclosing capacity lock is released. */
    public function afterRelease(Closure $effect): void
    {
        $connection = spl_object_id($this->db->wpdb());
        if (empty(self::$held[$connection])) $effect();
        else self::$after_release[$connection][] = $effect;
    }

    /**
     * @param Draft[] $drafts
     * @return string[]
     */
    private function lockKeys(array $drafts): array
    {
        $keys = [];

        foreach ($drafts as $draft)
        {
            if (!$draft instanceof Draft) continue;

            $keys[] = $this->lockKey('draft:' . $draft->getId());
            $keys[] = $this->lockKey('offering:' . $draft->getOffering()->id());
            if ($draft->usesGlobalBookingForm()) $keys[] = $this->lockKey('booking-form');
            if ($draft->getCoupon() !== '')
            {
                $keys[] = $this->lockKey('coupon-module');
                $keys[] = $this->lockKey('coupon:' . strtolower(trim($draft->getCoupon())));
            }

            foreach ($this->optionSessionKeys($draft) as $key) $keys[] = $key;
            foreach ($this->resourceKeys($draft) as $key) $keys[] = $key;
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /**
     * @return string[]
     */
    private function optionSessionKeys(Draft $draft): array
    {
        $keys = [];
        $offering_id = $draft->getOffering()->id();

        foreach ($draft->getOptions() as $option_id => $quantity)
        {
            if (absint($quantity) <= 0) continue;

            foreach ($draft->sessionsForOption(absint($option_id)) as $session)
            {
                $keys[] = $this->lockKey('option:' . $offering_id . ':' . absint($option_id) . ':' . $session);
            }
        }

        return $keys;
    }

    /**
     * @return string[]
     */
    private function resourceKeys(Draft $draft): array
    {
        $keys = [];

        foreach ($draft->getResources() as $resource_id)
        {
            $resource_id = absint($resource_id);
            if ($resource_id <= 0) continue;

            $keys[] = $this->lockKey('resource:' . $resource_id);
        }

        if ($draft->usesAppointments())
            foreach ($draft->getAppointments() as $item)
            {
                $option = $draft->getOffering()->getOptions()->get($item['option_id']);
                foreach (array_unique(array_merge($item['required_resource_ids'] ?? [], $option ? $option->requiredResourceIds() : [])) as $resource)
                    $keys[] = $this->lockKey('resource:' . $resource);
            }

        return $keys;
    }

    private function lockKey(string $identity): string
    {
        return 'bu_' . substr(md5($this->db->wpdb()->prefix), 0, 8) . '_' . md5($identity);
    }
}
