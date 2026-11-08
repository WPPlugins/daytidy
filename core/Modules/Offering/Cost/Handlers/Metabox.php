<?php
namespace DayTidy\Modules\Offering\Cost\Handlers;

use DayTidy\Forms\Fields\Heading;
use DayTidy\Forms\Fields\Number;
use DayTidy\Forms\Form;
use DayTidy\Forms\Generators\Simple as FormGenerator;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Metabox extends Form
{
    /**
     * @var mixed[]
     */
    protected array $data;

    /**
     * Constructor
     * @param mixed[] $data
     */
    public function __construct(array $data)
    {
        parent::__construct();

        // Form Data
        $this->data = $data;

        // Form Generator
        $this->generator = new FormGenerator();

        // Fields
        $this->fields($this->inputs());
    }

    /**
     * @return mixed[]
     */
    public function inputs(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Cost/Handlers/Metabox__inputs/fields', [
            new Heading([
                'subject' => esc_html__('Offering Cost', 'daytidy'),
            ]),
            new Number([
                'label' => esc_html__('Cost', 'daytidy'),
                'description' => esc_html__('Please enter a numeric value. You can enter 0 for free offerings.', 'daytidy'),
                'name' => 'daytidy[cost]',
                'id' => 'daytidy_cost',
                'value' => Arr::isset($this->data, 'daytidy_cost') ? $this->data['daytidy_cost'] : null,
                'attributes' => [
                    'min' => 0,
                    'step' => 0.01
                ]
            ])
        ]);
    }

    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool
    {
        // Offering Cost
        $cost = Arr::isset($values, 'cost') ? sanitize_text_field($values['cost']) : null;

        // Meta Handler
        $entity->meta_store([
            'daytidy_cost' => $cost
        ]);

        return true;
    }
}
