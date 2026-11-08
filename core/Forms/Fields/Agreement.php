<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use DayTidy\Kses;
use Webilia\WP\Interfaces\Entity;

class Agreement extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'agreement';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $value = $args['value'] ?? null;
        $required = isset($args['required']) && $args['required'];
        $checked = isset($args['checked']) && $args['checked'];
        $label = self::resolvedLabel($args);

        // Agreement is unchecked by value
        if (!is_null($value) && !$value) $checked = false;

        return '<div class="daytidy-field-agreement">
            <label class="' . (Html::is_admin_context() ? Html::get_daytidy_class('fields-label', 'admin') : '') . '">
                <input type="hidden" name="' . (isset($args['name']) ? esc_attr($args['name']) : '') . '" value="0">
                <input type="checkbox" class="' . Html::get_daytidy_class('fields') . '" name="' . (isset($args['name']) ? esc_attr($args['name']) : '') . '" ' . ($required ? 'required' : '') . ' value="1" ' . ($checked ? 'checked' : '') . '>
                <span class="daytidy-agreement-label"> ' . Kses::element($label) . ' </span>
            </label>
        </div>';
    }

    /**
     * @param mixed[] $args
     */
    public static function resolvedLabel(array $args, bool $linked = true): string
    {
        $label = (string) ($args['label'] ?? esc_html__('I do agree with terms and conditions.', 'daytidy'));
        if (strpos($label, '%s') === false) return $label;

        $replacement = esc_html__('terms and conditions', 'daytidy');
        $page_id = absint($args['page'] ?? 0);

        if ($page_id)
        {
            $page = get_post($page_id);

            if ($page)
            {
                $title = strtolower($page->post_title);
                $replacement = $linked
                    ? sprintf(
                        '<a class="daytidy-agreement-link" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                        esc_url(get_permalink($page_id)),
                        esc_html($title)
                    )
                    : $title;
            }
        }

        return str_replace('%s', $replacement, $label);
    }
}
