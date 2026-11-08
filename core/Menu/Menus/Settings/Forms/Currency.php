<?php
namespace DayTidy\Menu\Menus\Settings\Forms;

use DayTidy\Data\GeneralSettings;
use DayTidy\Data\Currencies;
use DayTidy\Forms\Fields\CurrencyPosition as CurrencyPositionField;
use DayTidy\Forms\Fields\Select;
use DayTidy\Forms\Generators\Cols24;
use DayTidy\Interfaces\FormGenerator;

class Currency extends Base
{
    /**
     * Add Module Forms as Accordion to General Settings
     *
     * @param mixed[] $accordions
     * @param GeneralSettings $settings
     * @return mixed[]
     */
    public function accordions(array $accordions, GeneralSettings $settings): array
    {
        $accordions[] = [
            'title' => esc_html__('Currency', 'daytidy'),
            'panel_title' => esc_html__('Currency Options', 'daytidy'),
            'description' => esc_html__('Set the currency used for prices and payments.', 'daytidy'),
            'icon' => 'wui-icon daytidy-admin-icon wui-icon--payment',
            'content' => $this->generate($settings, new Cols24()),
        ];

        return $accordions;
    }

    /**
     * @param GeneralSettings $settings
     * @param FormGenerator $generator
     * @return string
     */
    public function generate(GeneralSettings $settings, FormGenerator $generator): string
    {
        $currencies = Currencies::get();
        $currencies['USD'] = esc_html__('US Dollar ($)', 'daytidy');

        return $generator->generate([
            new CurrencyPositionField([
                'label' => esc_html__('Currency Sign Position', 'daytidy'),
                'name' => 'daytidy[currency_position]',
                'id' => 'daytidy_currency_position',
                'value' => $settings->currencyPosition(),
            ]),
            new Select([
                'label' => esc_html__('Currency', 'daytidy'),
                'name' => 'daytidy[currency]',
                'id' => 'daytidy_currency',
                'value' => $settings->currency(),
                'options' => $currencies,
            ])
        ]);
    }
}
