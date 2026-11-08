<?php defined('ABSPATH') || exit; ?>
    <div class="daytidy-dashboard daytidy-fe-dashboard">
        <nav class="daytidy-fe-dashboard-nav" aria-label="{{ esc_attr__('Dashboard navigation', 'daytidy') }}">
            {!! \DayTidy\Kses::element($dashboard->tabs()) !!}
        </nav>
        <div class="daytidy-fe-dashboard-main">
            <form method="post" action="{{ esc_url(admin_url('admin-ajax.php')) }}" class="daytidy-dashboard-editor daytidy-fe-dashboard-editor" id="daytidy-dashboard-editor" enctype="multipart/form-data">
                <div class="daytidy-fe-dashboard-editor-grid">
                    <div class="daytidy-fe-dashboard-editor-content">
                        <header class="daytidy-fe-dashboard-intro">
                            <h1 class="daytidy-fe-heading-1">{{ $post->ID ? esc_html__('Edit Offering', 'daytidy-pro') : esc_html__('Add Offering', 'daytidy-pro') }}</h1>
                            <p class="daytidy-fe-body-md daytidy-text-muted">{{ $post->ID ? esc_html__('Update and configure this offering.', 'daytidy-pro') : esc_html__('Create and configure a new offering.', 'daytidy-pro') }}</p>
                        </header>
                        <div id="daytidy-dashboard-editor-message" aria-live="polite"></div>
                        <div class="daytidy-fe-dashboard-card daytidy-fe-dashboard-editor-main">
                            <div class="daytidy-fe-dashboard-offering-type">
                                @include('partials.offering-type-selector', [
                                    'id' => 'daytidy-dashboard-offering-type',
                                    'post_id' => (int) $post->ID,
                                    'data' => $data,
                                    'type' => $offering_type,
                                    'class' => 'daytidy-offering-type-context-dashboard',
                                ])
                            </div>
                            {!! $generator->display($PT, $post, $generator::SECTION_MAIN, $offering_type) !!}
                        </div>
                    </div>
                    <aside class="daytidy-fe-dashboard-editor-side" aria-label="{{ esc_attr__('Offering settings', 'daytidy-pro') }}">
                        {!! $generator->display($PT, $post, $generator::SECTION_SIDE) !!}
                    </aside>
                </div>
            </form>
        </div>
    </div>
