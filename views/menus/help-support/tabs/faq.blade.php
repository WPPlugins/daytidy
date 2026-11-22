<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-faq">
    <section class="daytidy-help-section">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{!! esc_html__('Frequently Asked Questions', 'daytidy') !!}</h2>
        <div class="daytidy-help-faq-list">
            @foreach ($faq_items as $item)
                @include('partials.admin-faq-item', ['question' => $item['question'], 'answer' => $item['answer'], 'open' => $loop->first])
            @endforeach
        </div>
    </section>
</div>
