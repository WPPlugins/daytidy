<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-entity" data-offering-id="{{ $post_id }}">
    <div class="daytidy-row">
        <div class="daytidy-col-12">
            @if (!\DayTidy\Html::is_admin_context())
                <label class="daytidy-fe-fields-label" for="daytidy_title">{{ esc_html__('Title', 'daytidy') }} <span class="daytidy-required-indicator" aria-hidden="true">*</span></label>
            @endif
            {!! \DayTidy\Forms\Fields\Text::html([
            'name' => 'daytidy[title]',
            'id' => 'daytidy_title',
            'placeholder' => esc_html__('Title', 'daytidy'),
            'value' => $post->post_title ?? '',
            'required' => true,
            ]) !!}
        </div>
    </div>
    <div class="daytidy-row">
        <div class="daytidy-col-12">
            @if (!\DayTidy\Html::is_admin_context())
                <label class="daytidy-fe-fields-label" for="daytidy_content">{{ esc_html__('Description', 'daytidy') }}</label>
            @endif
            {!! \DayTidy\Forms\Fields\Editor::html([
            'name' => 'daytidy[content]',
            'id' => 'daytidy_content',
            'value' => $post->post_content ?? '',
            ]) !!}
        </div>
    </div>
</div>
