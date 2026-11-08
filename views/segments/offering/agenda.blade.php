<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-agenda">
    <ul class="daytidy-ul">
        @foreach ($agenda as $day)
        <li class="daytidy-agenda-day">
            <h4 class="daytidy-agenda-day-title {{ \DayTidy\Html::get_daytidy_class('title--md', 'fe') }}">{{ $day['title'] ?? '' }}</h4>

            @if (\Webilia\WP\Helpers\Arr::isset($day, 'rows') && \Webilia\WP\Helpers\Arr::filled($day, 'rows'))
            <ul class="daytidy-ul">
                @foreach ($day['rows'] as $row)
                <li class="daytidy-agenda-day-row">
                    @if (\DayTidy\SingleOffering\Context::current())
                        <span class="daytidy-single-offering-detail-icon wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon wui-icon--time-half-pass daytidy-fe-icon"></i></span>
                    @endif
                    <div class="daytidy-agenda-day-row-information">
                        <h5 class="daytidy-agenda-day-row-title">{{ $row['title'] ?? '' }}</h5>
                        <div class="daytidy-agenda-day-row-time">
                            <span class="daytidy-agenda-day-row-start">{{ $row['start'] ?? '' }}</span>
                            <span class="daytidy-agenda-day-row-end">{{ $row['end'] ?? '' }}</span>
                        </div>
                        <div class="daytidy-agenda-day-row-content">
                            <span class="daytidy-agenda-day-row-description">{!! $row['description'] ?? '' !!}</span>
                        </div>
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </li>
        @endforeach
    </ul>
</div>
