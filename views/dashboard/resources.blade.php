<?php defined('ABSPATH') || exit; ?>
    <div class="daytidy-dashboard daytidy-fe-dashboard">
        <nav class="daytidy-fe-dashboard-nav" aria-label="{{ esc_attr__('Dashboard navigation', 'daytidy') }}">
            {!! \DayTidy\Kses::element($dashboard->tabs()) !!}
        </nav>
        <div class="daytidy-fe-dashboard-main">
            <header class="daytidy-fe-dashboard-intro">
                <h1 class="daytidy-fe-heading-1">{{ esc_html__('Resources', 'daytidy-pro') }}</h1>
                <p class="daytidy-fe-body-md daytidy-text-muted">{{ esc_html__('Manage staff, rooms, equipment and other assets by offering.', 'daytidy-pro') }}</p>
            </header>
            {!! $message !!}
            <section class="daytidy-fe-dashboard-card daytidy-dashboard-resources daytidy-fe-dashboard-resources">
                @if (count($offerings))
                    @php
                        // GET submissions replace the query string in the dashboard permalink.
                        wp_parse_str((string) wp_parse_url($dashboard->url, PHP_URL_QUERY), $page_query);
                        unset($page_query['mode'], $page_query['offering_id']);
                    @endphp
                    <form method="get" action="{!! esc_url($dashboard->url) !!}" class="daytidy-fe-dashboard-resource-picker">
                        @foreach (array_filter($page_query, 'is_scalar') as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{!! esc_attr($value) !!}">
                        @endforeach
                        <input type="hidden" name="mode" value="resources">
                        <label class="daytidy-fe-fields-label" for="daytidy-dashboard-resource-offering">{{ esc_html__('Offering', 'daytidy') }}</label>
                        <div class="daytidy-cluster">
                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="wui-select daytidy-select daytidy-fe-fields" id="daytidy-dashboard-resource-offering" name="offering_id">
                                @foreach ($offerings as $id => $title)
                                    <option value="{!! esc_attr($id) !!}" {{ selected((int) $offering_id, (int) $id, false) }}>{!! esc_html($title) !!}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="wui-button wui-button--secondary">{{ esc_html__('Load', 'daytidy') }}</button>
                        </div>
                    </form>
                    <form method="post" action="{{ esc_url(admin_url('admin-post.php')) }}" class="daytidy-fe-dashboard-resources-form" id="daytidy-dashboard-resources-form">
                        <input type="hidden" name="action" value="daytidy_dashboard_resources_save">
                        <input type="hidden" name="offering_id" value="{!! esc_attr($offering_id) !!}">
                        {!! wp_nonce_field(\DayTidyPro\Modules\Resources\Groups\Handlers\DashboardResources::ACTION, '_wpnonce', true, false) !!}
                        {!! $resource_editor !!}
                        @if ($resource_editor)
                            <div class="daytidy-cluster daytidy-flex-content-end">
                                <button type="submit" class="wui-button">{{ esc_html__('Save Resources', 'daytidy') }}</button>
                            </div>
                        @endif
                    </form>
                @else
                    {!! \DayTidy\EmptyState::info(
                        sprintf(
                            esc_html__('No manageable offerings found. %s your first offering now.', 'daytidy'),
                            '<a class="daytidy-fe-dashboard-add-offering-link" href="' . esc_url($dashboard->link()) . '">' . esc_html__('Add', 'daytidy') . '</a>'
                        )
                    ) !!}
                @endif
            </section>
        </div>
    </div>
