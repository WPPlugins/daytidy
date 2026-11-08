<?php
defined('ABSPATH') || exit;

/**
 * @var array<string, bool> $capabilities
 * @var array<string, mixed> $current_summary
 * @var array<string, mixed> $overview
 * @var array<string, int> $session_activity
 * @var array<int, array<string, string|int>> $top_offerings
 * @var array<int, array<string, string|int>> $upcoming_sessions
 * @var int $upcoming_session_total
 */
?>

@php
    $current_booking_counts = (array) ($current_summary['booking_status_counts'] ?? []);
    $current_payment_counts = (array) ($current_summary['payment_status_counts'] ?? []);
    $current_resources = array_slice((array) ($current_summary['resources'] ?? []), 0, 3);
    $current_customers = array_slice((array) ($current_summary['customers'] ?? []), 0, 3);
    $current_booking_total = (int) ($current_summary['booking_count'] ?? 0);
    $resource_total = (int) ($overview['resources']['total'] ?? 0);
    $resource_active = (int) ($overview['resources']['active'] ?? 0);
    $activity_values = array_values($session_activity);
    $activity_ceiling = max(4, (int) ceil((max($activity_values ?: [0]) / 4)) * 4);
    $activity_total = array_sum($activity_values);
    $resource_max = max(array_map(static function($resource) { return (int) ($resource['booked_minutes'] ?? 0); }, $current_resources) ?: [1]);
@endphp

<div class="daytidy-dashboard-overview">
    <div class="daytidy-dashboard-overview-copy">
        <span class="daytidy-dashboard-eyebrow">{{ esc_html__('DayTidy overview', 'daytidy') }}</span>
        <h1 class="daytidy-heading-1 {{ \DayTidy\Html::get_daytidy_class('heading-1') }}">{{ esc_html__('Your booking overview', 'daytidy') }}</h1>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('The bookings, sessions, and resources that matter right now.', 'daytidy') }}</p>
    </div>
    @if ($capabilities['view_reports'] || $capabilities['manage_offerings'])
        <div class="daytidy-dashboard-overview-action">
            @if ($capabilities['view_reports'])
                <span class="daytidy-dashboard-period-label">{{ esc_html__('Current month', 'daytidy') }}</span>
                <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary" href="{{ esc_url(admin_url('admin.php?page=' . \DayTidy\Menu\Menus\Reports::PAGE)) }}">{{ esc_html__('View reports', 'daytidy') }}</a>
            @endif
            @if ($capabilities['manage_offerings'])
                <a class="wui-button daytidy-button" href="{{ esc_url(admin_url('post-new.php?post_type=' . \DayTidy\Posts\Offering::PT)) }}">{{ esc_html__('New Offering', 'daytidy') }}</a>
            @endif
        </div>
    @endif
</div>

<div class="daytidy-dashboard-stat-grid">
    @if ($capabilities['view_reports'])
        <article class="wui-card daytidy-stat-card {{ \DayTidy\Html::get_daytidy_class('stat-card') }}">
            <div class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'stat-card__title']) }} daytidy-stat-card__title">{{ esc_html__('Bookings this month', 'daytidy') }}</div>
            <div class="daytidy-stat-card__body {{ \DayTidy\Html::get_daytidy_class('stat-card__body') }}">
                <strong class="daytidy-stat-card__value {{ \DayTidy\Html::get_daytidy_class('stat-card__value') }}">{{ esc_html(number_format_i18n($current_booking_total)) }}</strong>
                <span class="daytidy-body-sm daytidy-stat-card__description {{ \DayTidy\Html::get_daytidy_class('body-sm') }}">{{ esc_html__('Distinct bookings · Current month', 'daytidy') }}</span>
            </div>
        </article>
        <article class="wui-card daytidy-stat-card {{ \DayTidy\Html::get_daytidy_class('stat-card') }}">
            <div class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'stat-card__title']) }} daytidy-stat-card__title">{{ esc_html__('Upcoming sessions', 'daytidy') }}</div>
            <div class="daytidy-stat-card__body {{ \DayTidy\Html::get_daytidy_class('stat-card__body') }}">
                <strong class="daytidy-stat-card__value {{ \DayTidy\Html::get_daytidy_class('stat-card__value') }}">{{ esc_html(number_format_i18n((int) $upcoming_session_total)) }}</strong>
                <span class="daytidy-body-sm daytidy-stat-card__description {{ \DayTidy\Html::get_daytidy_class('body-sm') }}">{{ esc_html__('Next seven days', 'daytidy') }}</span>
            </div>
        </article>
    @endif
    @if ($capabilities['manage_offerings'])
        <article class="wui-card daytidy-stat-card {{ \DayTidy\Html::get_daytidy_class('stat-card') }}">
            <div class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'stat-card__title']) }} daytidy-stat-card__title">{{ esc_html__('Offerings', 'daytidy') }}</div>
            <div class="daytidy-stat-card__body {{ \DayTidy\Html::get_daytidy_class('stat-card__body') }}">
                <strong class="daytidy-stat-card__value {{ \DayTidy\Html::get_daytidy_class('stat-card__value') }}">{{ esc_html(number_format_i18n((int) ($overview['offerings'] ?? 0))) }}</strong>
                <span class="daytidy-body-sm daytidy-stat-card__description {{ \DayTidy\Html::get_daytidy_class('body-sm') }}">{{ esc_html__('Published and unpublished', 'daytidy') }}</span>
            </div>
        </article>
    @endif
    @if ($capabilities['manage_resources'])
        <article class="wui-card daytidy-stat-card {{ \DayTidy\Html::get_daytidy_class('stat-card') }}">
            <div class="{{ \DayTidy\Html::get_daytidy_class(['title--sm', 'stat-card__title']) }} daytidy-stat-card__title">{{ esc_html__('Resources', 'daytidy') }}</div>
            <div class="daytidy-stat-card__body {{ \DayTidy\Html::get_daytidy_class('stat-card__body') }}">
                <strong class="daytidy-stat-card__value {{ \DayTidy\Html::get_daytidy_class('stat-card__value') }}">{{ esc_html(number_format_i18n($resource_active)) }} / {{ esc_html(number_format_i18n($resource_total)) }}</strong>
                <span class="daytidy-body-sm daytidy-stat-card__description {{ \DayTidy\Html::get_daytidy_class('body-sm') }}">{{ esc_html__('Active / total resources', 'daytidy') }}</span>
            </div>
        </article>
    @endif
</div>

@if ($capabilities['view_reports'])
    <div class="daytidy-dashboard-activity-grid">
        <section class="wui-card daytidy-dashboard-panel daytidy-dashboard-chart" aria-labelledby="daytidy-dashboard-chart-title">
            <div class="daytidy-dashboard-panel-heading">
                <h2 id="daytidy-dashboard-chart-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Scheduled session activity', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Booked sessions by local calendar day · Last 28 days', 'daytidy') }}</p>
            </div>
            <div class="daytidy-dashboard-chart-body">
                <div class="daytidy-dashboard-chart-axis" aria-hidden="true">
                    @for ($tick = 4; $tick >= 0; $tick--)
                        <span class="daytidy-dashboard-activity-axis-value">{{ esc_html(number_format_i18n((int) round(($activity_ceiling / 4) * $tick))) }}</span>
                    @endfor
                </div>
                <div class="daytidy-dashboard-chart-plot">
                    <div class="daytidy-dashboard-chart-bars" role="list" aria-label="{{ esc_attr__('Booked sessions for the last 28 days', 'daytidy') }}">
                        @foreach ($session_activity as $date => $count)
                            @php
                                $date_object = new \DateTimeImmutable($date, wp_timezone());
                                $date_label = $date_object->format('j F Y');
                                $height = $activity_ceiling > 0 ? round(($count / $activity_ceiling) * 100, 2) : 0;
                            @endphp
                            <div class="daytidy-dashboard-chart-day" role="listitem">
                                <button type="button" class="daytidy-dashboard-chart-bar {{ $count === 0 ? 'daytidy-dashboard-chart-bar--empty' : '' }}" style="--daytidy-dashboard-bar-percent: {{ esc_attr((string) $height) }}%;" aria-label="{{ esc_attr(sprintf(_n('%1$s: %2$d booked session', '%1$s: %2$d booked sessions', $count, 'daytidy'), $date_label, $count)) }}">
                                    <span class="wui-card daytidy-chart-tooltip {{ \DayTidy\Html::get_daytidy_class('chart-tooltip') }}" role="tooltip">
                                        <span class="daytidy-chart-tooltip__date {{ \DayTidy\Html::get_daytidy_class('chart-tooltip__date') }}">{{ esc_html($date_label) }}</span>
                                        <strong class="daytidy-chart-tooltip__value {{ \DayTidy\Html::get_daytidy_class('chart-tooltip__value') }}">{{ esc_html(sprintf(_n('%d booked session', '%d booked sessions', $count, 'daytidy'), $count)) }}</strong>
                                    </span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <div class="daytidy-dashboard-chart-labels" aria-hidden="true">
                        <span class="daytidy-dashboard-activity-axis-date">{{ esc_html__('28 days ago', 'daytidy') }}</span>
                        <span class="daytidy-dashboard-activity-axis-date">{{ esc_html__('21 days', 'daytidy') }}</span>
                        <span class="daytidy-dashboard-activity-axis-date">{{ esc_html__('14 days', 'daytidy') }}</span>
                        <span class="daytidy-dashboard-activity-axis-date">{{ esc_html__('Today', 'daytidy') }}</span>
                    </div>
                </div>
            </div>
            <p class="daytidy-dashboard-chart-summary {{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html(sprintf(_n('28-day total: %1$s session · Daily range: %2$s–%3$s', '28-day total: %1$s sessions · Daily range: %2$s–%3$s', $activity_total, 'daytidy'), number_format_i18n($activity_total), number_format_i18n(min($activity_values ?: [0])), number_format_i18n(max($activity_values ?: [0])))) }}</p>
        </section>

        <section class="wui-card daytidy-dashboard-panel daytidy-dashboard-upcoming" aria-labelledby="daytidy-dashboard-upcoming-title">
            <div class="daytidy-dashboard-panel-heading">
                <h2 id="daytidy-dashboard-upcoming-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Upcoming sessions', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Next seven days · Local session time', 'daytidy') }}</p>
            </div>
            @if (count($upcoming_sessions))
                <ol class="daytidy-dashboard-upcoming-list">
                    @foreach ($upcoming_sessions as $session)
                        <li>
                            <span class="daytidy-dashboard-upcoming-image">
                                <img src="{{ esc_url(\DayTidy\Plugin\Profile::getInstance()->url() . '/assets/img/dashboard-session.svg') }}" alt="">
                            </span>
                            <span class="daytidy-dashboard-upcoming-copy">
                                <strong class="daytidy-dashboard-session-title">{{ esc_html($session['title']) }}</strong>
                                <span class="daytidy-dashboard-session-date">{{ esc_html($session['date']) }} · {{ esc_html($session['time']) }}</span>
                            </span>
                            <span class="wui-badge daytidy-dashboard-upcoming-badge {{ $session['status'] === \DayTidy\Data\BookingStatus::PENDING ? 'daytidy-dashboard-upcoming-badge--pending' : '' }}">{{ esc_html(\DayTidy\Data\BookingStatus::label($session['status'])) }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No upcoming sessions in the next seven days.', 'daytidy')) !!}
            @endif
            <a class="daytidy-section-title-bar__link daytidy-dashboard-panel-link {{ \DayTidy\Html::get_daytidy_class('section-title-bar__link') }}" href="{{ esc_url(admin_url('edit.php?post_type=' . \DayTidy\Posts\Booking::PT)) }}">{{ esc_html__('View bookings', 'daytidy') }} <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--right-arrow daytidy-dir-flip" aria-hidden="true"></span></span></a>
        </section>
    </div>

    <div class="daytidy-dashboard-status-grid">
        <section class="wui-card daytidy-dashboard-panel" aria-labelledby="daytidy-dashboard-booking-status-title">
            <div class="daytidy-dashboard-panel-heading">
                <h2 id="daytidy-dashboard-booking-status-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Booking status', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Distinct bookings · Current month · Counts may overlap', 'daytidy') }}</p>
            </div>
            @if (array_sum($current_booking_counts))
                <div class="daytidy-dashboard-progress-list">
                    @foreach (\DayTidy\Data\BookingStatus::options() as $status => $label)
                        @php $count = (int) ($current_booking_counts[$status] ?? 0); @endphp
                        @if ($count <= 0) @continue @endif
                        <div class="daytidy-dashboard-progress-row daytidy-dashboard-progress-row--{{ esc_attr(sanitize_html_class($status)) }}">
                            <span class="daytidy-dashboard-progress-label">{{ esc_html($label) }}</span>
                            <span class="daytidy-dashboard-progress-track"><span class="daytidy-dashboard-progress-fill" style="--daytidy-dashboard-progress-percent: {{ esc_attr((string) round(($count / max($current_booking_counts)) * 100, 2)) }}%;"></span></span>
                            <strong class="daytidy-dashboard-progress-count">{{ esc_html(number_format_i18n($count)) }}</strong>
                        </div>
                    @endforeach
                </div>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No bookings are available for the current month yet.', 'daytidy')) !!}
            @endif
        </section>

        <section class="wui-card daytidy-dashboard-panel" aria-labelledby="daytidy-dashboard-payment-status-title">
            <div class="daytidy-dashboard-panel-heading">
                <h2 id="daytidy-dashboard-payment-status-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Payment status', 'daytidy') }}</h2>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Distinct bookings · Current month · Counts may overlap', 'daytidy') }}</p>
            </div>
            @if (array_sum($current_payment_counts))
                <div class="daytidy-dashboard-progress-list">
                    @foreach (\DayTidy\Data\PaymentStatus::options() as $status => $label)
                        @php $count = (int) ($current_payment_counts[$status] ?? 0); @endphp
                        @if ($count <= 0) @continue @endif
                        <div class="daytidy-dashboard-progress-row daytidy-dashboard-progress-row--{{ esc_attr(sanitize_html_class($status)) }}">
                            <span class="daytidy-dashboard-progress-label">{{ esc_html($label) }}</span>
                            <span class="daytidy-dashboard-progress-track"><span class="daytidy-dashboard-progress-fill" style="--daytidy-dashboard-progress-percent: {{ esc_attr((string) round(($count / max($current_payment_counts)) * 100, 2)) }}%;"></span></span>
                            <strong class="daytidy-dashboard-progress-count">{{ esc_html(number_format_i18n($count)) }}</strong>
                        </div>
                    @endforeach
                </div>
            @else
                {!! \DayTidy\EmptyState::info(esc_html__('No payment data is available for the current month yet.', 'daytidy')) !!}
            @endif
        </section>
    </div>

    <div class="daytidy-dashboard-detail-grid">
        @if ($capabilities['manage_offerings'])
            <section class="wui-card daytidy-dashboard-panel" aria-labelledby="daytidy-dashboard-top-offerings-title">
                <div class="daytidy-dashboard-panel-heading">
                    <h2 id="daytidy-dashboard-top-offerings-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Most booked offerings', 'daytidy') }}</h2>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Distinct bookings · Current month', 'daytidy') }}</p>
                </div>
                @if (count($top_offerings))
                    <ol class="daytidy-dashboard-top-list">
                        @foreach ($top_offerings as $offering)
                            <li>
                                <span class="daytidy-dashboard-rank">{{ esc_html((string) $loop->iteration) }}</span>
                                <span class="daytidy-dashboard-popular-offering-details"><strong class="daytidy-dashboard-popular-offering-title">{{ esc_html($offering['title']) }}</strong><small class="daytidy-dashboard-popular-offering-bookings">{{ esc_html(sprintf(_n('%d booking', '%d bookings', $offering['booking_count'], 'daytidy'), $offering['booking_count'])) }}</small></span>
                                <b class="daytidy-dashboard-popular-offering-rank">#{{ esc_html((string) $loop->iteration) }}</b>
                            </li>
                        @endforeach
                    </ol>
                @else
                    {!! \DayTidy\EmptyState::info(esc_html__('No offerings were booked this month.', 'daytidy')) !!}
                @endif
            </section>
        @endif

        @if ($capabilities['manage_resources'])
            <section class="wui-card daytidy-dashboard-panel" aria-labelledby="daytidy-dashboard-resources-title">
                <div class="daytidy-dashboard-panel-heading">
                    <h2 id="daytidy-dashboard-resources-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Resource activity', 'daytidy') }}</h2>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Resource-unit hours · Current month', 'daytidy') }}</p>
                </div>
                @if (count($current_resources))
                    <div class="daytidy-dashboard-resource-list">
                        @foreach ($current_resources as $resource)
                            @php $minutes = (int) ($resource['booked_minutes'] ?? 0); @endphp
                            <div class="daytidy-dashboard-resource-row">
                                <div class="daytidy-dashboard-resource-details"><span class="daytidy-dashboard-resource-name">{{ esc_html($resource['resource_name'] ?? '') }}</span><strong class="daytidy-dashboard-resource-usage">{{ esc_html(number_format_i18n($minutes / 60, 0)) }}h · {{ esc_html(number_format_i18n((int) ($resource['booked_units'] ?? 0))) }} {{ esc_html__('units', 'daytidy') }}</strong></div>
                                <span class="daytidy-dashboard-progress-track"><span class="daytidy-dashboard-progress-fill" style="--daytidy-dashboard-progress-percent: {{ esc_attr((string) round(($minutes / max(1, $resource_max)) * 100, 2)) }}%;"></span></span>
                            </div>
                        @endforeach
                    </div>
                @else
                    {!! \DayTidy\EmptyState::info(esc_html__('No resource activity is available this month.', 'daytidy')) !!}
                @endif
            </section>
        @endif

        @if ($capabilities['manage_customers'])
            <section class="wui-card daytidy-dashboard-panel" aria-labelledby="daytidy-dashboard-customers-title">
                <div class="daytidy-dashboard-panel-heading">
                    <h2 id="daytidy-dashboard-customers-title" class="{{ \DayTidy\Html::get_daytidy_class('title') }}">{{ esc_html__('Top customers', 'daytidy') }}</h2>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description') }}">{{ esc_html__('Distinct bookings · Current month', 'daytidy') }}</p>
                </div>
                @if (count($current_customers))
                    <ol class="daytidy-dashboard-customer-list">
                        @foreach ($current_customers as $customer)
                            @php
                                $name = (string) ($customer['customer_name'] ?? '');
                                $initials = implode('', array_map(static function($part) { return (string) preg_replace('/^(.).*$/us', '$1', $part); }, array_slice(preg_split('/\s+/u', trim($name)) ?: [], 0, 2)));
                            @endphp
                            <li><span class="daytidy-dashboard-customer-avatar" aria-hidden="true">{{ esc_html($initials) }}</span><strong class="daytidy-dashboard-customer-name">{{ esc_html($name) }}</strong><span class="daytidy-dashboard-customer-bookings">{{ esc_html(number_format_i18n((int) ($customer['booking_count'] ?? 0))) }}</span></li>
                        @endforeach
                    </ol>
                @else
                    {!! \DayTidy\EmptyState::info(esc_html__('No customer activity is available this month.', 'daytidy')) !!}
                @endif
            </section>
        @endif
    </div>
@endif
