<?php defined('ABSPATH') || exit; ?>

@if (!empty($appointment_summary))
    <section class="wui-card daytidy-appointment-summary">
        <div class="daytidy-appointment-summary-heading">
            <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--checkmark-circle"></span></span>
            <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--md', $context) }}">{{ $appointment_summary_heading ?? __('Selected appointments', 'daytidy') }}</h3>
        </div>
        <ol class="daytidy-ul daytidy-appointment-summary-list" role="list">
            @foreach ($appointment_summary as $appointment)
                <li class="daytidy-appointment-summary-item">
                    <span class="daytidy-appointment-summary-number" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div class="daytidy-appointment-summary-content">
                        <strong class="daytidy-appointment-summary-title">{{ $appointment['title'] }}</strong>
                        <div class="daytidy-appointment-summary-detail">
                            <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--clipboard-clock"></span></span>
                            <span>{{ $appointment['schedule'] }}</span>
                        </div>
                        @if ($appointment['resource'] !== '')
                            <div class="daytidy-appointment-summary-detail">
                                <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon', $context) }} wui-icon--user-circle"></span></span>
                                <span>{{ $appointment['resource'] }}</span>
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endif
