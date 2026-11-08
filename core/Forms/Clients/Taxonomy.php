<?php
namespace DayTidy\Forms\Clients;

use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Forms\Form;
use Webilia\WP\Interfaces\Entity;

class Taxonomy extends Form implements FormInterface
{
    protected string $quickedit = '';

    public function __construct(string $quickedit = '')
    {
        parent::__construct();

        $this->quickedit = $quickedit;
    }

    public function save(Entity $entity, array $values = []): bool
    {
        // Loop Through Fields
        foreach ($this->fields as $field)
        {
            $name = $field->name();
            $key = $field->key();

            // Field is not valid
            if (!$name or !$key) continue;

            // Field Value
            $value = $field->pick($values);

            // Sanitize
            $value = $field->sanitize($value);

            // Save Field Data
            $entity->meta_save($key, $value);
        }

        return true;
    }

    /**
     * Is Quick Edit?
     * @param mixed[] $values
     * @return bool
     */
    public function isQuickEdit(array $values): bool
    {
        // It's quick edit
        if ($this->quickedit and !Arr::isset($values, $this->quickedit)) return true;

        return false;
    }
}
