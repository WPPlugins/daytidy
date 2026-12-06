<?php

namespace DayTidy\Admin;

use DayTidy\Application\Configuration\EditorRevision;
use DayTidy\Application\Configuration\WriteLock;
use DayTidy\Application\ServiceError;
use DayTidy\Posts\Coupon;
use DayTidy\Posts\Notification;
use DayTidy\Posts\View;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Taxonomies\Offering\Host;
use DayTidy\Taxonomies\Offering\Label;
use DayTidy\Taxonomies\Offering\Location;
use DayTidy\Taxonomies\Offering\Tag;
use WP_Post;
use WP_Term;

/** Coordinate the WordPress editors with native catalog configuration writes. */
final class CatalogEdits
{
    private const POST_TYPES = [Coupon::PT, Notification::PT, View::PT];
    private const TAXONOMIES = [Category::TAX, Host::TAX, Label::TAX, Location::TAX, Tag::TAX];

    public function init(): void
    {
        add_action('edit_form_top', [$this, 'postField']);
        add_action('admin_action_editpost', [$this, 'postSave']);
        add_action('admin_action_editedtag', [$this, 'termSave']);
        add_action('wp_ajax_inline-save', [$this, 'quickPostSave'], 0);
        add_action('wp_ajax_inline-save-tax', [$this, 'quickTermSave'], 0);
        foreach (self::TAXONOMIES as $taxonomy)
            add_action($taxonomy . '_term_edit_form_top', [$this, 'termField']);
    }

    public function postField(WP_Post $post): void
    {
        if (in_array($post->post_type, self::POST_TYPES, true))
            $this->field(EditorRevision::catalogPost($post->ID));
    }

    public function termField(WP_Term $term): void
    {
        $this->field(EditorRevision::catalogTerm($term->term_id, $term->taxonomy));
    }

    public function postSave(): void
    {
        $id = (int) $this->input('post_ID');
        if ($this->isPostTarget($id) && wp_verify_nonce($this->input('_wpnonce'), 'update-post_' . $id))
            $this->lockPost($id, false);
    }

    public function termSave(): void
    {
        $id = (int) $this->input('tag_ID');
        $taxonomy = $this->input('taxonomy');
        if ($this->isTermTarget($id, $taxonomy) && wp_verify_nonce($this->input('_wpnonce'), 'update-tag_' . $id))
            $this->lockTerm($id, $taxonomy, false);
    }

    public function quickPostSave(): void
    {
        $id = (int) $this->input('post_ID');
        if ($this->isPostTarget($id) && wp_verify_nonce($this->input('_inline_edit'), 'inlineeditnonce'))
            $this->lockPost($id, true);
    }

    public function quickTermSave(): void
    {
        $id = (int) $this->input('tax_ID');
        $taxonomy = $this->input('taxonomy');
        if ($this->isTermTarget($id, $taxonomy) && wp_verify_nonce($this->input('_inline_edit'), 'taxinlineeditnonce'))
            $this->lockTerm($id, $taxonomy, true);
    }

    private function isPostTarget(int $id): bool
    {
        return $id > 0 && in_array(get_post_type($id), self::POST_TYPES, true) && current_user_can('edit_post', $id);
    }

    private function lockPost(int $id, bool $quick): void
    {
        $this->hold($quick ? null : fn(): string => EditorRevision::catalogPost($id), $quick);
        wp_cache_delete($id, 'posts');
        wp_cache_delete($id, 'post_meta');
    }

    private function lockTerm(int $id, string $taxonomy, bool $quick): void
    {
        $this->hold($quick ? null : fn(): string => EditorRevision::catalogTerm($id, $taxonomy), $quick);
        wp_cache_delete($id, 'terms');
        wp_cache_delete($id, 'term_meta');
    }

    private function isTermTarget(int $id, string $taxonomy): bool
    {
        return $id > 0 && in_array($taxonomy, self::TAXONOMIES, true)
            && get_term($id, $taxonomy) instanceof WP_Term && current_user_can('edit_term', $id);
    }

    private function field(string $revision): void
    {
        printf('<input type="hidden" name="%s" value="%s">', esc_attr(EditorRevision::FIELD), esc_attr($revision));
    }

    private function hold(?callable $revision, bool $quick = false): void
    {
        try
        {
            (new WriteLock())->holdForRequest($revision ? function () use ($revision): void
            {
                if (!EditorRevision::matches($this->input(EditorRevision::FIELD), $revision()))
                    throw new ServiceError('stale_revision');
            } : null);
        }
        catch (ServiceError $error)
        {
            $message = $error->reason() === 'stale_revision'
                ? __('This item changed while you were editing. Reload the editor and review the current values before saving.', 'daytidy')
                : __('This item is being updated. Try saving again in a moment.', 'daytidy');
            wp_die(esc_html($message), '', ['response' => $quick ? 200 : 409, 'back_link' => !$quick]);
        }
    }

    private function input(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? wp_unslash($value) : '';
    }
}
