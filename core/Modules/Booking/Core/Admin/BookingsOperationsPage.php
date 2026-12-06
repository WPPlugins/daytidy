<?php
namespace DayTidy\Modules\Booking\Core\Admin;

use DayTidy\Kses;
use DayTidy\Html;
use DayTidy\Capabilities;
use DayTidy\Booking\StateService;
use Webilia\UI\Modal;
use DayTidy\Posts\Booking as BookingPost;

class BookingsOperationsPage
{
    public const EVENTS_ACTION = 'daytidy-admin-bookings-calendar-events';
    public const PREFERENCES_ACTION = 'daytidy-admin-bookings-preferences';
    public const STATUS_ACTION = 'daytidy-admin-bookings-status';
    public const NONCE_ACTION = 'daytidy-admin-bookings';
    public const PREFERENCES_META = 'daytidy_admin_bookings_preferences';

    /**
     * @var string[]
     */
    private const VIEWS = ['table', 'calendar'];

    /**
     * @var string[]
     */
    private const MODES = ['month', 'week', 'day'];

    /**
     * @var string[]
     */
    private const FILTER_REQUEST_KEYS = [
        'daytidy_offering',
        StateService::META_BOOKING_STATUS,
        StateService::META_PAYMENT_STATUS,
        'author',
        'm',
        's',
    ];

    /**
     * @var array<string, string[]>
     */
    private const EMPTY_FILTER_VALUES = [
        'author' => ['0'],
        'm' => ['0'],
    ];

    public function init(): void
    {
        add_action('all_admin_notices', [$this, 'render'], 0);
        add_filter('admin_body_class', [$this, 'bodyClass']);
    }

    public function bodyClass(string $classes): string
    {
        if (!$this->isCalendarListScreen()) return $classes;

        $preferences = self::preferences();
        if ($preferences['view'] === 'calendar') $classes .= ' daytidy-bookings-view-calendar';

        return $classes;
    }

    public function render(): void
    {
        if (!$this->isCalendarListScreen() || !current_user_can(Capabilities::MANAGE_BOOKINGS)) return;

        $preferences = self::preferences();
        $view = $preferences['view'];
        $mode = $preferences['mode'];
        $nonce = wp_create_nonce(self::NONCE_ACTION);
        $calendar_hidden = $view === 'calendar' ? '' : ' daytidy-is-hidden';
        $status_options = wp_json_encode(BookingsCalendarEvents::statusOptions());
        $status_options = is_string($status_options) ? $status_options : '{}';
        ?>
        <div
            class="wui daytidy-ui daytidy-bookings-operations daytidy-is-hidden"
            aria-hidden="true"
            data-daytidy-bookings-operations
            data-daytidy-bookings-view="<?php echo esc_attr($view); ?>"
            data-daytidy-bookings-mode="<?php echo esc_attr($mode); ?>"
            data-daytidy-bookings-nonce="<?php echo esc_attr($nonce); ?>"
            data-daytidy-bookings-events-action="<?php echo esc_attr(self::EVENTS_ACTION); ?>"
            data-daytidy-bookings-preferences-action="<?php echo esc_attr(self::PREFERENCES_ACTION); ?>"
            data-daytidy-bookings-status-action="<?php echo esc_attr(self::STATUS_ACTION); ?>"
            data-daytidy-bookings-status-options="<?php echo esc_attr($status_options); ?>"
        >
            <div class="daytidy-bookings-operations-toolbar wui-inline">
                <div class="daytidy-bookings-view-toggle" role="group" aria-label="<?php echo esc_attr__('Bookings view', 'daytidy'); ?>">
                    <?php $this->viewButton('table', esc_html__('Table', 'daytidy'), 'wui-icon daytidy-admin-icon wui-icon--list-view', $view); ?>
                    <?php $this->viewButton('calendar', esc_html__('Calendar', 'daytidy'), 'wui-icon daytidy-admin-icon wui-icon--clipboard-clock', $view); ?>
                </div>
                <div class="daytidy-bookings-mode-toggle daytidy-sub-tabs<?php echo esc_attr($calendar_hidden); ?>" role="group" aria-label="<?php echo esc_attr__('Calendar mode', 'daytidy'); ?>">
                    <?php $this->modeButton('month', esc_html__('Month', 'daytidy'), $mode); ?>
                    <?php $this->modeButton('week', esc_html__('Week', 'daytidy'), $mode); ?>
                    <?php $this->modeButton('day', esc_html__('Day', 'daytidy'), $mode); ?>
                </div>
            </div>
            <div class="daytidy-bookings-calendar-panel<?php echo esc_attr($calendar_hidden); ?>" data-daytidy-bookings-calendar-panel>
                <div class="daytidy-bookings-calendar" data-daytidy-bookings-calendar></div>
                <?php $this->calendarLegend(); ?>
                <p class="<?php echo esc_attr(Html::get_daytidy_class('description', 'admin')); ?> daytidy-bookings-calendar-limit daytidy-is-hidden" data-daytidy-bookings-calendar-limit role="status" aria-live="polite">
                    <?php echo esc_html__('Only the first set of bookings for this date range is shown. Narrow the calendar window to see more.', 'daytidy'); ?>
                </p>
            </div>
        </div>
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated modal markup.
        echo Kses::page(Modal::render([
                'mount_to_body' => true,
                'close_label' => __('Close', 'daytidy'),
                'class' => 'daytidy-ui',
            'id' => 'daytidy-booking-calendar-detail-modal',
            'title' => esc_html__('Booking details', 'daytidy'),
            'size' => 'medium',
            'body_html' => '<div class="daytidy-bookings-detail" data-daytidy-bookings-detail-body></div>',
            'footer_html' => sprintf(
                '<a class="wui-button daytidy-button" href="#" data-daytidy-bookings-detail-link><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--link-square" aria-hidden="true"></span></span><span class="daytidy-bookings-detail-link-label">%s</span></a><button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" data-wui-modal-close>%s</button>',
                esc_html__('View details', 'daytidy'),
                esc_html__('Close', 'daytidy')
            ),
        ]));
    }

    private function calendarLegend(): void
    {
        ?>
        <div class="daytidy-bookings-calendar-legend" aria-label="<?php echo esc_attr__('Calendar legend', 'daytidy'); ?>">
            <div class="daytidy-bookings-calendar-legend-group">
                <span class="<?php echo esc_attr(Html::get_daytidy_class('title', 'admin')); ?> daytidy-bookings-calendar-legend-title"><?php echo esc_html__('Background: booking status', 'daytidy'); ?></span>
                <ul class="daytidy-bookings-calendar-legend-list">
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--confirmed', esc_html__('Confirmed / Completed', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--waiting', esc_html__('Pending', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--declined', esc_html__('Declined / Cancelled / Failed', 'daytidy')); ?>
                </ul>
            </div>
            <div class="daytidy-bookings-calendar-legend-group">
                <span class="<?php echo esc_attr(Html::get_daytidy_class('title', 'admin')); ?> daytidy-bookings-calendar-legend-title"><?php echo esc_html__('Left border: payment', 'daytidy'); ?></span>
                <ul class="daytidy-bookings-calendar-legend-list">
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--paid', esc_html__('Paid', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--unpaid', esc_html__('Unpaid', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--pending', esc_html__('Pending / Partially Paid', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--failed', esc_html__('Failed / Refunded', 'daytidy')); ?>
                    <?php $this->legendItem('daytidy-bookings-calendar-legend-swatch--not-required', esc_html__('Not Required', 'daytidy')); ?>
                </ul>
            </div>
        </div>
        <?php
    }

    private function legendItem(string $class, string $label): void
    {
        ?>
        <li class="daytidy-bookings-calendar-legend-item">
            <span class="daytidy-bookings-calendar-legend-swatch <?php echo esc_attr($class); ?>" aria-hidden="true"></span>
            <span class="<?php echo esc_attr(Html::get_daytidy_class('description--sm-relaxed', 'admin')); ?> daytidy-text-content-muted"><?php echo esc_html($label); ?></span>
        </li>
        <?php
    }

    public static function sanitizeView(string $view): string
    {
        return in_array($view, self::VIEWS, true) ? $view : 'table';
    }

    public static function sanitizeMode(string $mode): string
    {
        return in_array($mode, self::MODES, true) ? $mode : 'month';
    }

    /**
     * @return array{view: string, mode: string}
     */
    public static function preferences(?int $user_id = null): array
    {
        $user_id = $user_id ?: get_current_user_id();
        $stored = $user_id > 0 ? get_user_meta($user_id, self::PREFERENCES_META, true) : [];
        $stored = is_array($stored) ? $stored : [];

        return [
            'view' => self::sanitizeView((string) ($stored['view'] ?? 'table')),
            'mode' => self::sanitizeMode((string) ($stored['mode'] ?? 'month')),
        ];
    }

    /**
     * @return array{view: string, mode: string}
     */
    public static function updatePreferences(string $view, string $mode, ?int $user_id = null): array
    {
        $user_id = $user_id ?: get_current_user_id();
        $preferences = [
            'view' => self::sanitizeView($view),
            'mode' => self::sanitizeMode($mode),
        ];

        if ($user_id > 0) update_user_meta($user_id, self::PREFERENCES_META, $preferences);

        return $preferences;
    }

    /**
     * @param array<string, mixed>|null $request
     */
    public static function isFilteredListRequest(?array $request = null): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $request = $request ?? $_REQUEST;

        if (self::isStatusFilteredRequest($request)) return true;

        foreach (self::FILTER_REQUEST_KEYS as $key)
        {
            if (self::hasFilledRequestValue($request, $key)) return true;
        }

        return false;
    }

    /**
     * @param array<string, mixed>|null $request
     */
    public static function isStatusFilteredRequest(?array $request = null): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $request = $request ?? $_REQUEST;

        if (!array_key_exists('post_status', $request)) return false;

        $post_status = wp_unslash($request['post_status']);
        if (is_array($post_status)) return self::hasFilledArrayValue($post_status, 'post_status');

        $post_status = sanitize_key((string) $post_status);

        return $post_status !== '' && $post_status !== 'all';
    }

    private function isBookingsListScreen(): bool
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen) return false;

        return $screen->base === 'edit' && $screen->post_type === BookingPost::PT;
    }

    private function isCalendarListScreen(): bool
    {
        return $this->isBookingsListScreen() && !self::isFilteredListRequest();
    }

    /**
     * @param array<string, mixed> $request
     */
    private static function hasFilledRequestValue(array $request, string $key): bool
    {
        if (!array_key_exists($key, $request)) return false;

        $value = wp_unslash($request[$key]);
        if (is_array($value)) return self::hasFilledArrayValue($value, $key);

        return is_scalar($value) && self::hasFilledFilterValue($key, (string) $value);
    }

    /**
     * @param mixed[] $values
     */
    private static function hasFilledArrayValue(array $values, string $key): bool
    {
        foreach ($values as $value)
        {
            if (is_array($value) && self::hasFilledArrayValue($value, $key)) return true;
            if (is_scalar($value) && self::hasFilledFilterValue($key, (string) $value)) return true;
        }

        return false;
    }

    private static function hasFilledFilterValue(string $key, string $value): bool
    {
        $value = trim($value);
        if ($value === '') return false;

        return !in_array($value, self::EMPTY_FILTER_VALUES[$key] ?? [], true);
    }

    private function viewButton(string $view, string $label, string $icon, string $current): void
    {
        $active = $view === $current;
        ?>
        <button
            type="button"
            class="daytidy-horizontal-tab daytidy-bookings-toggle-button<?php echo $active ? ' daytidy-is-active' : ''; ?>"
            data-daytidy-bookings-view-button="<?php echo esc_attr($view); ?>"
            aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"
        >
            <span class="wui daytidy-icon-scope"><span class="<?php echo esc_attr($icon); ?>" aria-hidden="true"></span></span>
            <span class="daytidy-bookings-view-label"><?php echo esc_html($label); ?></span>
        </button>
        <?php
    }

    private function modeButton(string $mode, string $label, string $current): void
    {
        $active = $mode === $current;
        ?>
        <button
            type="button"
            class="daytidy-sub-tab daytidy-bookings-toggle-button<?php echo $active ? ' daytidy-is-active' : ''; ?>"
            data-daytidy-bookings-mode-button="<?php echo esc_attr($mode); ?>"
            aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"
        >
            <span class="daytidy-bookings-mode-label"><?php echo esc_html($label); ?></span>
        </button>
        <?php
    }
}
