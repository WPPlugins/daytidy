<?php
namespace DayTidy\Entities\Offering;

use DayTidy\Entities\Term;

class Label extends Term
{
    /**
     * Color
     *
     * @return string
     */
    public function color(): string
    {
        return (string) $this->meta_get('daytidy_color', '#1d7ed3');
    }

    /**
     * Display Method
     *
     * @return string
     */
    public function displayMethod(): string
    {
        return (string) $this->meta_get('daytidy_method', 'normal');
    }
}
