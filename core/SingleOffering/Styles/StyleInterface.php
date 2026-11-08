<?php
namespace DayTidy\SingleOffering\Styles;

use DayTidy\SingleOffering\Context;

interface StyleInterface
{
    public function render(Context $context): string;
}
