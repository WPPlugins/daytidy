<?php
namespace DayTidy\Entities\Offering;

use DayTidy\Entities\Term;

class Location extends Term
{
    /**
     * Address
     *
     * @return string
     */
    public function address(): string
    {
        return (string) $this->meta_get('daytidy_address', '');
    }

    /**
     * Latitude
     *
     * @return float
     */
    public function latitude(): float
    {
        return (float) $this->meta_get('daytidy_latitude', 0);
    }

    /**
     * Longitude
     *
     * @return float
     */
    public function longitude(): float
    {
        return (float) $this->meta_get('daytidy_longitude', 0);
    }

    /**
     * Longitude
     *
     * @return float[]
     */
    public function geoPoint(): array
    {
        return [$this->latitude(), $this->longitude()];
    }

    /**
     * URL
     *
     * @return string
     */
    public function url(): string
    {
        return (string) $this->meta_get('daytidy_url', '');
    }
}
