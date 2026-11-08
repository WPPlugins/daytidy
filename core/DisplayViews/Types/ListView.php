<?php
namespace DayTidy\DisplayViews\Types;

class ListView extends AbstractView
{
    public function render(): string
    {
        return self::renderView('views.list.default', $this->pageArgs($this->page()));
    }
}
