<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-overview">
    <section class="daytidy-help-section daytidy-help-summary">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('System Health', 'daytidy') !!}</h2>
        <div class="daytidy-help-summary-body wui-stack daytidy-stack-sm">
            @if (count($warnings))
                {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(sprintf(
                    esc_html(_n('%d warning needs attention.', '%d warnings need attention.', count($warnings), 'daytidy')),
                    count($warnings)
                )), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
                <ul class="daytidy-list {{ \DayTidy\Html::get_daytidy_class('list') }}">
                    @foreach ($warnings as $warning)
                        <li class="daytidy-list-row {{ \DayTidy\Html::get_daytidy_class('list-row') }}">
                            <span class="daytidy-list-row-primary {{ \DayTidy\Html::get_daytidy_class('list-row-primary') }}">{!! esc_html($warning['label']) !!}</span>
                            <span class="daytidy-help-warning-message">{!! esc_html($warning['message']) !!}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                {!! \Webilia\UI\Notice::render(['tone' => 'success', 'message_html' => wp_kses_post(esc_html__('No DayTidy system warnings detected.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
            @endif
        </div>
    </section>

    <section class="daytidy-help-section">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('Support Links', 'daytidy') !!}</h2>
        <div class="daytidy-help-link-grid">
            <a class="daytidy-help-link" href="{!! esc_url($links['documentation']) !!}" target="_blank" rel="noopener noreferrer">
                <span class="daytidy-help-link-heading">
                    <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{!! esc_html__('Documentation', 'daytidy') !!}</strong>
                    <span class="wui daytidy-icon-scope"><span class="daytidy-help-link-arrow wui-icon daytidy-admin-icon wui-icon--right-arrow daytidy-dir-flip" aria-hidden="true"></span></span>
                </span>
                <span class="daytidy-help-link-description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-feedback-neutral-700">{!! esc_html__('Browse setup, booking, payment, and troubleshooting guides.', 'daytidy') !!}</span>
            </a>
            <a class="daytidy-help-link" href="{!! esc_url($links['support']) !!}" target="_blank" rel="noopener noreferrer">
                <span class="daytidy-help-link-heading">
                    <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{!! esc_html__('Support', 'daytidy') !!}</strong>
                    <span class="wui daytidy-icon-scope"><span class="daytidy-help-link-arrow wui-icon daytidy-admin-icon wui-icon--right-arrow daytidy-dir-flip" aria-hidden="true"></span></span>
                </span>
                <span class="daytidy-help-link-description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-feedback-neutral-700">{!! esc_html__('Get help from the DayTidy support team.', 'daytidy') !!}</span>
            </a>
            <a class="daytidy-help-link" href="{!! esc_url(admin_url('admin.php?page=daytidy-help-support&tab=debug-info')) !!}">
                <span class="daytidy-help-link-heading">
                    <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{!! esc_html__('Debug Info', 'daytidy') !!}</strong>
                    <span class="wui daytidy-icon-scope"><span class="daytidy-help-link-arrow wui-icon daytidy-admin-icon wui-icon--right-arrow daytidy-dir-flip" aria-hidden="true"></span></span>
                </span>
                <span class="daytidy-help-link-description {{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-feedback-neutral-700">{!! esc_html__('Copy redacted diagnostics before opening a support request.', 'daytidy') !!}</span>
            </a>
        </div>
    </section>

    <section class="daytidy-help-section">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('Copy Debug Info', 'daytidy') !!}</h2>
        {!! \DayTidy\Form::copyableTextarea([
            'value' => $debug_info,
            'class' => 'daytidy-debug-info-copy',
            'copy_label' => esc_html__('Copy debug info', 'daytidy'),
            'rows' => 18,
        ]) !!}
    </section>
</div>
