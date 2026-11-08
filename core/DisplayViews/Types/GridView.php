<?php
namespace DayTidy\DisplayViews\Types;

class GridView extends AbstractView
{
    public function render(): string
    {
        return self::renderView('views.grid.default', $this->pageArgs($this->page()));
    }
}
