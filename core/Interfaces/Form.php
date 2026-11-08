<?php
namespace DayTidy\Interfaces;

use Webilia\WP\Interfaces\Entity;

interface Form
{
    /**
     * @param mixed[] $fields
     * @return Form
     */
    public function fields(array $fields): Form;

    /**
     * @param FormGenerator $generator
     * @return Form
     */
    public function generator(FormGenerator $generator): Form;

    /**
     * @param mixed[] $values
     * @return bool
     */
    public function isQuickEdit(array $values): bool;

    /**
     * @param Entity|null $entity
     * @return string
     */
    public function display(?Entity $entity = null): string;

    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool;
}
