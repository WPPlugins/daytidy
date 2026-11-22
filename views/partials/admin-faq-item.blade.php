<?php defined('ABSPATH') || exit; ?>

<details class="daytidy-help-faq-item {{ \DayTidy\Html::get_daytidy_class('accordion') }}" {{ !empty($open) ? 'open' : '' }}>
    @include('partials.admin-accordion-summary', ['accordionTitle' => $question, 'indicatorClass' => 'daytidy-help-faq-toggle'])
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-text-neutral-600">{{ $answer }}</p>
</details>
