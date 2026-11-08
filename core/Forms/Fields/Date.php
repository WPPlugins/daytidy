<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Assets;
use DayTidy\Form;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Date extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'date';

    public function assets()
    {
        // Include Date Picker Assets
        (new Assets())->datepicker();
    }

    public static function html(array $args, ?Entity $entity = null): string
    {
        // Include Assets
        (new self())->assets();

        // Attributes
        if (Arr::notset($args, 'attributes')) $args['attributes'] = [];

        // Default
        $empty = Arr::isset($args, 'default') && $args['default'] === '';

        // Picker Type
        $date_type = $empty ? 'date-empty' : 'date';

        if (static::class === DateTime::class) $date_type = $empty ? 'datetime-empty' : 'datetime';
        else if (static::class === DateRange::class) $date_type = $empty ? 'date-range-empty' : 'date-range';
        else if (static::class === DateTimeRange::class) $date_type = $empty ? 'datetime-range-empty' : 'datetime-range';

        // Date is Default
        if (Arr::notset($args['attributes'], 'data-daytidy')) $args['attributes']['data-daytidy'] = $date_type;

        $args['class'] = trim('wui-input' . (Html::is_admin_context() ? ' daytidy-input ' . Html::get_daytidy_class('fields', 'admin') : '') . ' ' . (string) ($args['class'] ?? ''));
        return Form::datepicker($args);
    }
}
