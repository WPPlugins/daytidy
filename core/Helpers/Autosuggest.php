<?php
namespace DayTidy\Helpers;

use DayTidy\Html;
use DayTidy\Posts\Offering;
use WP_Post;
use WP_Term;
use WP_User;

class Autosuggest
{
    public const GUEST_OFFERINGS = 'daytidy-guest-offerings';

    public static function item(string $name, int $id, string $label, bool $multiple = true): string
    {
        return sprintf(
            '<span class="daytidy-autosuggest-item" data-id="%1$d"><span class="daytidy-autosuggest-item-label">%2$s</span><button type="button" class="daytidy-autosuggest-remove" aria-label="%3$s"><span class="wui daytidy-icon-scope"><span class="wui-icon %5$s wui-icon--dash-circle-fill" aria-hidden="true"></span></span></button><input type="hidden" name="%4$s" value="%1$d"></span>',
            $id,
            esc_html($label),
            esc_attr__('Remove item', 'daytidy'),
            esc_attr($multiple ? $name . '[]' : $name),
            Html::get_daytidy_class('icon')
        );
    }

    public static function label(string $source, int $id): string
    {
        $label = apply_filters(
            'DayTidy/F__DayTidy/Form__autosuggest_label/label',
            '',
            $source,
            $id
        );

        if ($label) return (string) $label;

        if ($source === 'users')
        {
            $user = get_user_by('id', $id);
            if ($user instanceof WP_User) return self::userLabel($user);
        }

        if (taxonomy_exists($source))
        {
            $term = get_term($id, $source);
            if ($term instanceof WP_Term) return $term->name;
        }

        if ($source === self::GUEST_OFFERINGS) $source = Offering::PT;

        if (post_type_exists($source))
        {
            $post = get_post($id);
            if ($post instanceof WP_Post && $post->post_type === $source)
            {
                return $post->post_title ?: self::fallbackLabel($id);
            }
        }

        return self::fallbackLabel($id);
    }

    public static function userLabel(WP_User $user): string
    {
        return self::userLabelFromValues((string) $user->display_name, (string) $user->user_email);
    }

    public static function userLabelFromValues(string $display_name, string $email): string
    {
        $display_name = trim($display_name);

        if ($display_name && $display_name !== $email)
        {
            return $display_name . ' <' . $email . '>';
        }

        return $email;
    }

    private static function fallbackLabel(int $id): string
    {
        return sprintf(
            /* translators: %d: item ID. */
            esc_html__('Item #%d', 'daytidy'),
            $id
        );
    }
}
