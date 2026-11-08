<?php
namespace DayTidy\Forms\Fields;

use DayTidy\Html;
use DayTidy\Forms\Field;
use DayTidy\Interfaces\Field as FieldInterface;
use Webilia\WP\Interfaces\Entity;

class Term extends Field implements FieldInterface
{
    /**
     * Field Type
     */
    const TYPE = 'term';

    public static function html(array $args, ?Entity $entity = null): string
    {
        $taxonomy = $args['taxonomy'];
        return self::checkboxes($taxonomy, $args);
    }

    /**
     * @param mixed[] $args
     * @param mixed[]|null $selected
     * @return string
     */
    public static function checkboxes(array $args, ?array $selected = null): string
    {
        $a = $args;
        foreach (['id', 'name', 'post_id', 'class'] as $key) if (isset($a[$key])) unset($a[$key]);

        // Field Name
        $name = $args['name'] ?? '';
        $pre = $args['pre'] ?? '-';

        // Current Values
        if (is_null($selected)) $selected = isset($args['post_id']) ? wp_get_post_terms($args['post_id'], $args['taxonomy'], ['fields' => 'ids']) : [];

        // Available Terms
        $terms = get_terms($a);

        $prefix = str_repeat($pre, $args['level']);

        $output = '<ul class="daytidy-ul '.($args['level'] > 0 ? 'daytidy-children' : '').'">';
        foreach ($terms as $term)
        {
            $output .= '<li>';
            $output .= '<label class="selectit'.(Html::is_admin_context() ? ' ' . Html::get_daytidy_class('fields-label', 'admin') : '').'"><input value="'.$term->term_id.'" type="checkbox" class="' . Html::get_daytidy_class('fields') . '" name="'.esc_attr($name).'[]" '.(in_array($term->term_id, $selected) ? 'checked="checked"' : '').'> '.esc_html($prefix.(trim($prefix) ? ' ' : '').$term->name).'</label>';

            $children = get_term_children($term->term_id, $args['taxonomy']);
            if (is_array($children) and count($children))
            {
                $a = $args;
                $a['parent'] = $term->term_id;
                $a['level'] = $a['level'] + 1;

                $output .= self::checkboxes($a, $selected);
            }

            $output .= '</li>';
        }

        $output .= '</ul>';
        return $output;
    }

    /**
     * @param mixed[] $args
     * @return string
     */
    public static function dropdown(array $args = []): string
    {
        $a = $args;
        foreach (['id', 'name', 'selected', 'class'] as $key) if (isset($a[$key])) unset($a[$key]);

        $name = $args['name'] ?? '';
        $id = $args['id'] ?? '';
        $class = $args['class'] ?? 'postform';
        if (!in_array(Html::get_daytidy_class('fields'), preg_split('/\s+/', trim((string) $class)) ?: [], true)) $class .= ' ' . Html::get_daytidy_class('fields');
        $selected = $args['selected'] ?? null;
        $multiple = isset($args['multiple']) && $args['multiple'];
        $none = isset($args['none']) && $args['none'];
        $none_label = $args['none_label'] ?? '-----';

        $output = '<select name="'.esc_attr($name).($multiple ? '[]' : '').'" id="'.esc_attr($id).'" class="'.esc_attr($class).'" '.($multiple ? 'multiple' : '').' '.(Html::is_admin_context() ? '' : 'data-enhanced="0"').'>';
        if ($none) $output .= '<option class="level-0" value="">'.$none_label.'</option>';

        $output .= self::options($a, 0, $selected);
        $output .= '</select>';

        return $output;
    }

    /**
     * @param mixed[] $args
     * @param int $parent
     * @param mixed $selected
     * @param int $level
     * @return string
     */
    public static function options(array $args, int $parent = 0, $selected = null, int $level = 0): string
    {
        $args['parent'] = $parent;
        $terms = get_terms($args);

        $prefix = str_repeat('-', $level);

        $output = '';
        foreach ($terms as $term)
        {
            $output .= '<option class="level-'.$level.'" value="'.$term->term_id.'" '.(((is_array($selected) and in_array($term->term_id, $selected)) or (!is_array($selected) and $selected == $term->term_id)) ? 'selected="selected"' : '').'>'.esc_html($prefix.(trim($prefix) ? ' ' : '').$term->name).'</option>';

            $children = get_term_children($term->term_id, $args['taxonomy']);
            if (is_array($children) and count($children))
            {
                $output .= self::options($args, $term->term_id, $selected, $level + 1);
            }
        }

        return $output;
    }
}
