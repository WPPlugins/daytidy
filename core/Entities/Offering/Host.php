<?php
namespace DayTidy\Entities\Offering;

use DayTidy\Entities\Term;

class Host extends Term
{
    /**
     * Tel
     *
     * @return string
     */
    public function tel(): string
    {
        return (string) $this->meta_get('daytidy_tel', '');
    }

    /**
     * Email
     *
     * @return string
     */
    public function email(): string
    {
        return (string) $this->meta_get('daytidy_email', '');
    }
}
