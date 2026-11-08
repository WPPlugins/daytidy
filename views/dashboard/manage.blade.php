<?php defined('ABSPATH') || exit; ?>
    <div class="daytidy-dashboard daytidy-fe-dashboard" data-daytidy-dashboard-manage-nonce="{{ esc_attr(wp_create_nonce('daytidy-dashboard-offering-manage')) }}">
        <nav class="daytidy-fe-dashboard-nav" aria-label="{{ esc_attr__('Dashboard navigation', 'daytidy') }}">
            {!! \DayTidy\Kses::element($dashboard->tabs()) !!}
        </nav>
        <div class="daytidy-fe-dashboard-main">
            <header class="daytidy-fe-dashboard-intro">
                <h1 class="daytidy-fe-heading-1">{{ esc_html__('My Offerings', 'daytidy-pro') }}</h1>
                <p class="daytidy-fe-body-md daytidy-text-muted">{{ esc_html__('Manage the offerings you own or are authorized to edit.', 'daytidy-pro') }}</p>
            </header>
            <div data-daytidy-dashboard-message aria-live="polite"></div>
            <section class="daytidy-fe-dashboard-card daytidy-fe-dashboard-manage-results" aria-labelledby="daytidy-fe-dashboard-offerings-title">
                @if (count($dashboard->results))
                    <ul class="daytidy-fe-list daytidy-fe-dashboard-offerings">
                        @foreach ($dashboard->results as $item)
                            {!! $dashboard->item($item) !!}
                        @endforeach
                    </ul>
                @else
                    <div class="daytidy-fe-dashboard-empty">
                        <h3 class="daytidy-fe-heading-3">{{ esc_html__('Nothing found', 'daytidy-pro') }}</h3>
                        <p class="daytidy-fe-body-md daytidy-text-muted">{{ esc_html__('Add your first offering to get started.', 'daytidy-pro') }}</p>
                        @if ($dashboard->guest || \DayTidy\Capabilities::canCreateOffering())
                            <a class="wui-button" href="{!! esc_url($dashboard->link()) !!}">{{ esc_html__('Add Offering', 'daytidy-pro') }}</a>
                        @endif
                    </div>
                @endif
            </section>
            @if (count($dashboard->results) && $dashboard->q->max_num_pages > 1)
                <nav class="pagination daytidy-pagination daytidy-fe-dashboard-pagination" aria-label="{{ esc_attr__('Offerings pages', 'daytidy-pro') }}">
                    {!! paginate_links([
                        'base' => str_replace($dashboard->limit, '%#%', esc_url(get_pagenum_link($dashboard->limit))),
                        'format' => '?paged=%#%',
                        'current' => max(1, get_query_var('paged')),
                        'total' => $dashboard->q->max_num_pages,
                        'type' => 'list',
                        'prev_next' => true,
                    ]) !!}
                </nav>
            @endif
        </div>
    </div>
