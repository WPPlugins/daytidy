<?php
namespace DayTidy\Ajax;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Application\OfferingQueries;
use DayTidy\Capabilities;
use DayTidy\Helpers\Autosuggest as AutosuggestHelper;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;
use DayTidy\Posts\Booking;
use DayTidy\Posts\Coupon;
use DayTidy\Posts\Notification;
use DayTidy\Posts\Offering;
use DayTidy\Posts\View;
use WP_Post;
use WP_Term;
use WP_User;

class Autosuggest extends AjaxHandler implements AjaxHandlerInterface
{
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-autosuggest',
            'request_key' => 'daytidy',
            'nonce_action' => 'daytidy-autosuggest',
        ]);
    }

    /**
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        $term = sanitize_text_field((string) ($data['term'] ?? ''));
        $source = sanitize_key((string) ($data['source'] ?? ''));

        if (strlen($term) < 2)
        {
            return AjaxResult::success('', ['items' => []]);
        }

        if ($source === 'users')
        {
            $items = $this->users($term);
        }
        else if ($source === AutosuggestHelper::GUEST_OFFERINGS)
        {
            $items = array_map(static fn(array $offering): array => [
                'id' => $offering['offering_id'], 'label' => $offering['title'],
            ], (new OfferingQueries())->search($term)->items());
        }
        else if (taxonomy_exists($source))
        {
            $items = $this->terms($term, $source);
        }
        else if (post_type_exists($source))
        {
            $items = $this->posts($term, $source);
        }
        else
        {
            $items = (array) apply_filters(
                'DayTidy/F__DayTidy/Ajax/Autosuggest__items/items',
                [],
                $source,
                $term
            );
        }

        return AjaxResult::success('', ['items' => $items]);
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $source = sanitize_key((string) ($data['source'] ?? ''));

        if (!$source || !$this->allowed($source))
        {
            return AjaxValidationResult::invalid([esc_html__('Autosuggest source is invalid.', 'daytidy')]);
        }

        if (!$this->canSearch($source))
        {
            return AjaxValidationResult::invalid([esc_html__('You cannot access this section.', 'daytidy')]);
        }

        if ($source === AutosuggestHelper::GUEST_OFFERINGS
            && !preg_match('/^.{0,200}$/usD', sanitize_text_field((string) ($data['term'] ?? ''))))
            return AjaxValidationResult::invalid([esc_html__('Search text must be at most 200 characters.', 'daytidy')]);

        return AjaxValidationResult::valid();
    }

    /**
     * @return mixed[]
     */
    private function users(string $term): array
    {
        $items = [];
        $users = get_users([
            'search' => '*' . $term . '*',
            'search_columns' => ['user_email', 'display_name', 'user_login'],
            'number' => 20,
            'fields' => ['ID', 'display_name', 'user_email'],
        ]);

        foreach ($users as $user)
        {
            if (!$user instanceof WP_User && !is_object($user)) continue;

            $items[] = [
                'id' => absint($user->ID),
                'label' => AutosuggestHelper::userLabelFromValues((string) $user->display_name, (string) $user->user_email),
            ];
        }

        return $items;
    }

    /**
     * @return mixed[]
     */
    private function terms(string $term, string $taxonomy): array
    {
        $items = [];
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'number' => 20,
            'search' => $term,
        ]);

        if (is_wp_error($terms)) return [];

        foreach ($terms as $item)
        {
            if (!$item instanceof WP_Term) continue;

            $items[] = [
                'id' => absint($item->term_id),
                'label' => $item->name,
            ];
        }

        return $items;
    }

    /**
     * @return mixed[]
     */
    private function posts(string $term, string $post_type): array
    {
        $items = [];
        $posts = get_posts([
            'post_type' => $post_type,
            'post_status' => 'any',
            'posts_per_page' => 20,
            's' => $term,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        foreach ($posts as $post)
        {
            if (!$post instanceof WP_Post) continue;

            $items[] = [
                'id' => absint($post->ID),
                'label' => $post->post_title ?: sprintf(
                    /* translators: %d: post ID. */
                    esc_html__('Item #%d', 'daytidy'),
                    $post->ID
                ),
            ];
        }

        return $items;
    }

    private function allowed(string $source): bool
    {
        $allowed = in_array($source, ['users', AutosuggestHelper::GUEST_OFFERINGS], true)
            || taxonomy_exists($source) || post_type_exists($source);

        return (bool) apply_filters(
            'DayTidy/F__DayTidy/Ajax/Autosuggest__allowed/allowed',
            $allowed,
            $source
        );
    }

    private function canSearch(string $source): bool
    {
        $allowed = false;

        if (is_user_logged_in())
        {
            if ($source === AutosuggestHelper::GUEST_OFFERINGS)
            {
                $allowed = current_user_can(Capabilities::MANAGE_SETTINGS);
            }
            else if ($source === 'users')
            {
                $allowed = current_user_can(Capabilities::MANAGE_SETTINGS)
                    || current_user_can(Capabilities::MANAGE_RESOURCES);
            }
            else
            {
                $allowed = $this->canSearchDayTidySource($source);
            }
        }

        return (bool) apply_filters(
            'DayTidy/F__DayTidy/Ajax/Autosuggest__can_search/status',
            $allowed,
            $source
        );
    }

    private function canSearchDayTidySource(string $source): bool
    {
        if ($source === Offering::PT)
        {
            return current_user_can(Capabilities::MANAGE_OFFERINGS)
                || current_user_can(Capabilities::MANAGE_BOOKINGS);
        }

        if ($this->isOfferingTaxonomySource($source))
        {
            return Capabilities::canCreateOffering();
        }

        $capability = $this->sourceCapability($source);

        return $capability && current_user_can($capability);
    }

    private function isOfferingTaxonomySource(string $source): bool
    {
        return strpos($source, 'daytidy-offering-') === 0;
    }

    private function sourceCapability(string $source): ?string
    {
        $capabilities = [
            Booking::PT => Capabilities::MANAGE_BOOKINGS,
            Coupon::PT => Capabilities::MANAGE_BOOKINGS,
            Notification::PT => Capabilities::MANAGE_SETTINGS,
            View::PT => Capabilities::MANAGE_OFFERINGS,
        ];

        return $capabilities[$source] ?? null;
    }

}
