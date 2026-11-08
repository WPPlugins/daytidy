<?php
namespace DayTidy\Modules\Offering\Midnight\Handlers;

use DayTidy\AjaxValidationResult;
use DayTidy\Forms\Fields\Dropdown;
use DayTidy\Forms\Form;
use DayTidy\Forms\Generators\Simple as FormGenerator;
use Webilia\WP\Helpers\Arr;

class Settings extends Form
{
    /**
     * @var mixed[]
     */
    protected array $data;

    /**
     * Constructor
     * @param mixed[] $config
     */
    public function __construct(array $config)
    {
        parent::__construct();

        // Form Data
        $this->data = $config;

        // Form Generator
        $this->generator = new FormGenerator();
    }

    /**
     * @return mixed[]
     */
    public function inputs(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Midnight/Handlers/Settings__inputs/fields', [
            new Dropdown([
                'label' => esc_html__('Midnight Hour', 'daytidy'),
                'description' => esc_html__('Change the midnight hour if you hold offerings after the standard midnight hour; otherwise, your offerings will be considered multi-day offerings.', 'daytidy'),
                'name' => 'daytidy[midnight]',
                'id' => 'daytidy_midnight',
                'value' => Arr::isset($this->data, 'midnight') ? (int) $this->data['midnight'] : 12,
                'options' => [
                    12 => esc_html__('12:00 AM', 'daytidy'),
                    1 => esc_html__('1:00 AM', 'daytidy'),
                    2 => esc_html__('2:00 AM', 'daytidy'),
                    3 => esc_html__('3:00 AM', 'daytidy'),
                    4 => esc_html__('4:00 AM', 'daytidy'),
                ],
            ])
        ]);
    }

    public function validate(AjaxValidationResult $results): AjaxValidationResult
    {
        // Midnight Hour
        $midnight = (int) Arr::ternary($this->data, 'midnight', 0);

        if (Arr::falsy($this->data, 'midnight'))
        {
            $results->addError(esc_html__('Midnight hour is missing.', 'daytidy'));
        }

        if (!in_array($midnight, [12, 1, 2, 3, 4]))
        {
            $results->addError(esc_html__('Midnight hour is not valid.', 'daytidy'));
        }

        return $results;
    }
}
