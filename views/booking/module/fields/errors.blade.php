<?php defined('ABSPATH') || exit; ?>

@if ($errors && count($errors))
    <div class="daytidy-booking-field-errors">
        {!! \Webilia\UI\Notice::render(['tone' => 'danger', 'message_html' => wp_kses_post('<ul class="daytidy-ul"><li>' . implode('</li><li>', $errors) . '</li></ul>'), 'dismissible' => true, 'dismiss_label' => esc_html__('Dismiss notice', 'daytidy')]) !!}
    </div>
@endif
