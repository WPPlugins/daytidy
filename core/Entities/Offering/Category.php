<?php
namespace DayTidy\Entities\Offering;

use DayTidy\Entities\Term;

class Category extends Term
{
    /**
     * Get Parent
     *
     * @return Category|null
     */
    public function parent(): ?Category
    {
        return $this->hasParent() ? new Category($this->parentId()) : null;
    }

    /**
     * Color
     *
     * @return string
     */
    public function color(): string
    {
        return (string) $this->meta_get('daytidy_color', '#1d7ed3');
    }
}
