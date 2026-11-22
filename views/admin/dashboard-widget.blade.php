<div class="daytidy-dashboard-widget">
    {!! \DayTidy\Admin\CampaignBanners::render('dashboard-widget') !!}

    <h3 class="daytidy-dashboard-widget-heading">{{ __('News & Updates', 'daytidy') }}</h3>
    @if ($error)
        <p>{{ $error }}</p>
    @else
        <ul class="daytidy-dashboard-widget-news">
            @foreach ($items as $item)
                <li>
                    <div>
                        <a href="{!! esc_url($item['url']) !!}" target="_blank" rel="noopener noreferrer">{!! esc_html($item['title']) !!}</a>
                        @if ($item['date'] !== '')
                            <div class="rss-date">{!! esc_html($item['date']) !!}</div>
                        @endif
                    </div>
                    <p>{!! esc_html($item['description']) !!}</p>
                </li>
            @endforeach
        </ul>
        <div class="daytidy-dashboard-widget-links">
            <a href="https://docs.webilia.com/daytidy/" target="_blank" rel="noopener noreferrer">
                {{ __('Documentation', 'daytidy') }}
                <span aria-hidden="true" class="dashicons dashicons-external"></span>
            </a>
            <a href="https://daytidy.com/support/" target="_blank" rel="noopener noreferrer">
                {{ __('Support', 'daytidy') }}
                <span aria-hidden="true" class="dashicons dashicons-external"></span>
            </a>
            @if (!$is_pro)
                <a href="https://api.webilia.com/go/daytidy-pro" target="_blank" rel="noopener noreferrer">
                    {{ __('Go Pro', 'daytidy') }}
                    <span aria-hidden="true" class="dashicons dashicons-external"></span>
                </a>
            @endif
        </div>
    @endif
</div>
