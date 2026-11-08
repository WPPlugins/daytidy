<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-faq">
    <section class="daytidy-help-section">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('Frequently Asked Questions', 'daytidy') !!}</h2>
        <div class="daytidy-help-faq-list">
            @foreach ($faq_items as $item)
                <details class="daytidy-help-faq-item {{ \DayTidy\Html::get_daytidy_class('accordion') }}" {{ $loop->first ? 'open' : '' }}>
                    <summary class="{{ \DayTidy\Html::get_daytidy_class('accordion-header') }}"><span class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{!! esc_html($item['question']) !!}</span><span class="daytidy-help-faq-toggle {{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--down-arrow-s"></span></span></span></summary>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">{!! esc_html($item['answer']) !!}</p>
                </details>
            @endforeach
        </div>
    </section>
</div>
