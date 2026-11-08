<?php
namespace DayTidy\Calendar;

use DayTidy\Kses;
use DayTidy\Posts\Offering;
use WP_Post;

class OfferingFeedMetabox
{
    private AdminLinks $links;

    public function __construct(?AdminLinks $links = null)
    {
        $this->links = $links ?: new AdminLinks();
    }

    public function init(): void
    {
        add_action('add_meta_boxes_' . Offering::PT, [$this, 'add']);
    }

    public function add(WP_Post $post): void
    {
        $html = $this->links->control(
            TokenService::SCOPE_OFFERING,
            (int) $post->ID,
            esc_html__('Subscribe to bookings for this offering.', 'daytidy'),
            get_edit_post_link($post->ID, 'raw') ?: admin_url('edit.php?post_type=' . Offering::PT),
            true
        );

        if ($html === '') return;

        add_meta_box(
            'daytidy-calendar-feed',
            esc_html__('Calendar Feed', 'daytidy'),
            [$this, 'render'],
            Offering::PT,
            'side',
            'default'
        );
    }

    public function render(WP_Post $post): void
    {
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the complete generated feed control, including its URL attributes.
        echo Kses::form($this->links->control(
            TokenService::SCOPE_OFFERING,
            (int) $post->ID,
            esc_html__('Subscribe to bookings for this offering.', 'daytidy'),
            get_edit_post_link($post->ID, 'raw') ?: admin_url('edit.php?post_type=' . Offering::PT),
            true
        ));
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
