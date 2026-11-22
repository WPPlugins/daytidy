<?php
namespace DayTidy\Data;

use DayTidy\Forms\Fields\Agreement;
use DayTidy\Forms\Fields\Checkbox;
use DayTidy\Forms\Fields\Date;
use DayTidy\Forms\Fields\Email;
use DayTidy\Forms\Fields\Number;
use DayTidy\Forms\Fields\Radio;
use DayTidy\Forms\Fields\Select;
use DayTidy\Forms\Fields\Separator;
use DayTidy\Forms\Fields\Tel;
use DayTidy\Forms\Fields\Text;
use DayTidy\Forms\Fields\Textarea;
use DayTidy\Forms\Fields\Time;
use DayTidy\Forms\Fields\Url;

class Form
{
    /**
     * @return string[]
     */
    public static function builderFields(): array
    {
        $fields = [
            Text::TYPE => __('Text', 'daytidy'),
            Number::TYPE => __('Number', 'daytidy'),
            Url::TYPE => __('URL', 'daytidy'),
            Email::TYPE => __('Email', 'daytidy'),
            Tel::TYPE => __('Telephone', 'daytidy'),
            Date::TYPE => __('Date', 'daytidy'),
            Time::TYPE => __('Time', 'daytidy'),
            Select::TYPE => __('Dropdown', 'daytidy'),
            Radio::TYPE => __('Radio', 'daytidy'),
            Textarea::TYPE => __('Text Area', 'daytidy'),
            Checkbox::TYPE => __('Checkbox', 'daytidy'),
            Separator::TYPE => __('Separator', 'daytidy'),
            Agreement::TYPE => __('Agreement', 'daytidy'),
        ];

        return (array) apply_filters('DayTidy/F__DayTidy/Data/Form__builderFields/fields', $fields);
    }
}
