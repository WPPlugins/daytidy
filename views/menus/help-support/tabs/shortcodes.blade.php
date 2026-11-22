<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-stack daytidy-stack-xl">
    <section class="wui-card daytidy-stack daytidy-stack-md">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ __('How to use shortcodes', 'daytidy') }}</h2>
        <div class="daytidy-stack daytidy-stack-md">
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ __('Add a Shortcode block to a WordPress page, paste the shortcode, and save the page. In a page builder, use its Shortcode widget. Replace any ID placeholder before publishing.', 'daytidy') }}</p>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ __('Only shortcodes from enabled modules are listed. Pro shortcodes appear when their modules are available and enabled. Segments without configured content may display nothing.', 'daytidy') }}</p>
        </div>
    </section>
    <section class="wui-card daytidy-stack daytidy-stack-md">
        <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ __('Single offering shortcodes', 'daytidy') }}</h2>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ __('Replace OFFERING_ID with the offering post ID, shown as post=123 in the offering editor URL. Use an explicit offering ID when embedding on a homepage or another page.', 'daytidy') }}</p>
        @include('partials.shortcodes', ['shortcodes' => $offering_shortcodes])
        @if (shortcode_exists('daytidy-booking'))
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed', 'admin') }}">{{ __('Use daytidy-booking for the booking form. The alternative name daytidy-seg-booking is also supported. Both names accept layout="form"; omitting layout keeps the default presentation.', 'daytidy') }}</p>
        @endif
    </section>
    @if (count($page_shortcodes))
        <section class="wui-card daytidy-stack daytidy-stack-md">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--md', 'admin') }}">{{ __('Views and booking pages', 'daytidy') }}</h2>
            @include('partials.shortcodes', ['shortcodes' => $page_shortcodes])
        </section>
    @endif
</div>
