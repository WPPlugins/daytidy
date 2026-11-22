<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-booking-module {{ $form_only ? 'daytidy-booking-module--form' : 'wui-card' }} {{ $show_intro ? '' : 'daytidy-booking-module--no-intro' }} {{ $progress_class }} wui-stack daytidy-booking-date-time-option daytidy-scrollable-content daytidy-scrollable-content-vertical">
    <form class="daytidy-booking-module-form daytidy-form-stack" method="POST" enctype="multipart/form-data" autocomplete="on" novalidate>
        {!! $steps->start() !!}
    </form>
    <div class="daytidy-booking-message"></div>
</div>
