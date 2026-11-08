<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-status">
    @if (count($warnings))
        {!! \Webilia\UI\Notice::render(['tone' => 'warning', 'message_html' => wp_kses_post(sprintf(
            esc_html(_n('%d warning detected.', '%d warnings detected.', count($warnings), 'daytidy')),
            count($warnings)
        )), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
    @else
        {!! \Webilia\UI\Notice::render(['tone' => 'success', 'message_html' => wp_kses_post(esc_html__('All monitored DayTidy checks look healthy.', 'daytidy')), 'dismissible' => true, 'dismiss_label' => __('Dismiss notice', 'daytidy')]) !!}
    @endif

    @foreach ($sections as $section)
        <section class="daytidy-help-section daytidy-help-status-section">
            <h2 id="daytidy-status-section-{{ $loop->index }}" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html($section['label'] ?? '') !!}</h2>
            <div class="daytidy-scrollable-content daytidy-scrollable-content-horizontal {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-horizontal']) }}">
                <table class="{{ \DayTidy\Html::get_daytidy_class('table') }}" aria-labelledby="daytidy-status-section-{{ $loop->index }}">
                    <tbody>
                    @foreach ((array) ($section['rows'] ?? []) as $row)
                        <tr class="daytidy-help-status-{!! esc_attr($row['status'] ?? 'ok') !!}">
                            <th scope="row">{!! esc_html($row['label'] ?? '') !!}</th>
                            <td>
                                <div class="daytidy-help-status-value">
                                    <span class="daytidy-system-status-value">{!! esc_html($row['value'] ?? '') !!}</span>
                                    @if (!empty($row['message']))
                                        <span class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">{!! esc_html($row['message']) !!}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
