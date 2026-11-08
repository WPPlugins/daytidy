<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-debug">
    <section class="daytidy-help-section">
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }} daytidy-text-feedback-neutral-700">{!! esc_html__('This diagnostic output is redacted and safe to share with DayTidy support.', 'daytidy') !!}</p>
        {!! \DayTidy\Form::copyableTextarea([
            'value' => $debug_info,
            'class' => 'daytidy-debug-info-copy',
            'copy_label' => esc_html__('Copy debug info', 'daytidy'),
            'rows' => 18,
        ]) !!}
    </section>
</div>
