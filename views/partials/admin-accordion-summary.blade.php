<?php defined('ABSPATH') || exit; ?>

<summary class="{{ \DayTidy\Html::get_daytidy_class('accordion-header') }}">
    <span class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{{ $accordionTitle }}</span>
    <span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }} {{ $indicatorClass ?? '' }}" aria-hidden="true">
        <span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--down-arrow-s"></span></span>
    </span>
</summary>
