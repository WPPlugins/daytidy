<?php
namespace DayTidy\Modules\Offering\Midnight;

use DayTidy\AjaxValidationResult;
use DayTidy\Config;
use DayTidy\Interfaces\FormGenerator;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Offering\Midnight\Handlers\Settings;
use Webilia\WP\Helpers\Arr;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/midnight';

    public function name(): string
    {
        return esc_html__('Midnight Hour', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to change midnight hour from 12:00 AM.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Validation
        add_filter('DayTidy/F__DayTidy/Menu/Menus/Settings/AjaxHandlerModuleOptions__validate/results', [$this, 'validateForm'], 10, 2);
    }

    /**
     * @param mixed[] $data
     */
    public function validateForm(AjaxValidationResult $results, array $data): AjaxValidationResult
    {
        // Not this Module
        if (Arr::isset($data, 'module') and $data['module'] !== $this->key) return $results;

        return (new Settings($data))->validate($results);
    }

    public function optionForm(?FormGenerator $generator = null): string
    {
        // General Options
        $settings = Config::general();

        // Initialize Form
        $form = new Settings($settings->all());

        // Set Generator
        if ($generator) $form->generator($generator);

        // Display Form
        return $form->fields($form->inputs())->display();
    }
}
