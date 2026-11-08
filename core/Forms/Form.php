<?php
namespace DayTidy\Forms;

use DayTidy\Forms\Generators\Simple;
use DayTidy\Interfaces\FormGenerator;
use DayTidy\Interfaces\Form as FormInterface;
use Webilia\WP\Interfaces\Entity;

abstract class Form implements FormInterface
{
    /**
     * Form Fields
     * @var \DayTidy\Interfaces\Field[]
     */
    protected array $fields;

    protected FormGenerator $generator;

    /**
     * Constructor
     * @param mixed[] $fields
     */
    public function __construct(array $fields = [])
    {
        $this->generator = new Simple();
        $this->fields($fields);
    }

    public function fields(array $fields): FormInterface
    {
        $this->fields = $fields;
        return $this;
    }

    public function generator(FormGenerator $generator): self
    {
        $this->generator = $generator;
        return $this;
    }

    public function display(?Entity $entity = null): string
    {
        $output = $this->generator->generate($this->fields, $entity);

        if ($this->generator instanceof Generator && !$this->generator->supportsStackWrapper())
        {
            return $output;
        }

        return '<div class="wui daytidy-ui wui-stack daytidy-form-stack">' . $output . '</div>';
    }

    public function save(Entity $entity, array $values = []): bool
    {
        return true;
    }

    public function isQuickEdit(array $values): bool
    {
        return false;
    }
}
