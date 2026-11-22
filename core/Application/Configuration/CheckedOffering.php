<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ServiceError;
use DayTidy\Entities\Offering;

/** Give the existing metabox and session writers checked WordPress metadata semantics. */
final class CheckedOffering extends Offering
{
    public function meta_save(string $key, $value = null, $prev = null)
    {
        $result = parent::meta_save($key, self::slashStrings($value), $prev);
        $this->assertMetadataQuery();
        $stored = get_post_meta($this->id(), $key, true);
        $this->assertMetadataQuery();
        $same = is_array($value) || is_object($value) ? serialize($stored) === serialize($value)
            : is_scalar($stored) && (string) $stored === (string) $value;
        if (!$same || !metadata_exists('post', $this->id(), $key))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return $result;
    }

    public function meta_store(array $values): bool
    {
        foreach ($values as $key => $value) $this->meta_save($key, $value);
        return true;
    }

    /**
     * Older wp_slash versions coerce non-string leaves, changing typed schedule and option metadata.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function slashStrings($value)
    {
        if (is_array($value)) return array_map([self::class, 'slashStrings'], $value);
        return is_string($value) ? addslashes($value) : $value;
    }

    private function assertMetadataQuery(): void
    {
        global $wpdb;
        if ($wpdb->last_error) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
    }

    public function meta_delete(string $key, $value = null): bool
    {
        $result = parent::meta_delete($key, $value);
        $this->assertMetadataQuery();
        if (metadata_exists('post', $this->id(), $key))
            throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);
        return $result;
    }
}
