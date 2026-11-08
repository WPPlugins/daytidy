<?php
namespace DayTidy\Interfaces;

use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;

interface AjaxHandler
{
    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult;

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult;
}
