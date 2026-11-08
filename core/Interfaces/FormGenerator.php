<?php
namespace DayTidy\Interfaces;

use Webilia\WP\Interfaces\Entity;

interface FormGenerator
{
    /**
     * Generate Form
     *
     * @param Field[] $fields
     * @param Entity|null $entity
     * @return string
     */
    public function generate(array $fields, ?Entity $entity = null): string;
}
