<?php
namespace DayTidy\Modules\Offering\Currency\Handlers;

use DayTidy\Config;
use DayTidy\Forms\Fields\Heading;
use DayTidy\Forms\Fields\Switcher;
use DayTidy\Forms\Fields\Wrapper;
use DayTidy\Forms\Form;
use DayTidy\Forms\Generators\Simple as FormGenerator;
use DayTidy\Menu\Menus\Settings\Forms\Currency as CurrencySettingsForm;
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
        // General Options
        $settings = Config::general();

        // Merge Offering Settings
        $settings->merge([
            'currency_position' => Arr::truthy($this->data, 'daytidy_currency_position') ? $this->data['daytidy_currency_position'] : $settings->currencyPosition(),
            'currency' => Arr::truthy($this->data, 'daytidy_currency') ? $this->data['daytidy_currency'] : $settings->currency(),
        ]);

        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Currency/Handlers/Metabox__inputs/fields', [
            new Heading([
                'subject' => esc_html__('Currency Options', 'daytidy'),
                'sub-heading' => esc_html__('You can override the global currency options for this offering if needed.', 'daytidy'),
            ]),
            new Switcher([
                'label' => esc_html__('Inherit from global options', 'daytidy'),
                'name' => 'daytidy[currency_inherit]',
                'id' => 'daytidy_currency_inherit',
                'toggle' => '#daytidy-currency-options-wrapper',
                'value' => Arr::ternary($this->data, 'daytidy_currency_inherit', 1),
            ]),
            new Wrapper([
                'id' => 'daytidy-currency-options-wrapper',
                'class' => Arr::ternary($this->data, 'daytidy_currency_inherit', 1) ? 'daytidy-is-hidden' : '',
                'generator' => $this->generator,
                'html' => (new CurrencySettingsForm())->generate($settings, $this->generator),
            ]),
        ]);
    }

    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool
    {
        // Inheritance
        $inherit = Arr::ternary($values, 'currency_inherit', 1);

        // Currency Position
        $position = Arr::ternary($values, 'currency_position', '');

        // Currency
        $currency = Arr::ternary($values, 'currency', '');

        // Inherit from Global Options
        if ($inherit)
        {
            $position = '';
            $currency = '';
        }

        // Meta Handler
        $entity->meta_store([
            'daytidy_currency_inherit' => sanitize_text_field($inherit),
            'daytidy_currency_position' => sanitize_text_field($position),
            'daytidy_currency' => sanitize_text_field($currency),
        ]);

        return true;
    }
}
