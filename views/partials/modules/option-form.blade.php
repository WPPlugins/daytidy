<?php defined('ABSPATH') || exit; ?>

@php
    $modal_id = 'daytidy_modules_' . str_replace('/', '_', $module->key) . '_option_form';
    $message_id = $modal_id . '_message';
@endphp

{!! \Webilia\UI\Modal::render([
    'mount_to_body' => true,
    'close_label' => __('Close', 'daytidy'),
    'id' => $modal_id,
    'title' => sprintf(esc_html__('%s Settings', 'daytidy'), $module->name()),
    'class' => 'daytidy-ui daytidy-module-option-form-wrapper',
    'size' => 'large',
    'form' => true,
    'form_attributes' => [
        'class' => 'daytidy-simple-form',
        'data-message' => '#' . $message_id,
        'data-action' => 'daytidy-save-module-options',
    ],
    'body_html' => '<div class="daytidy-module-option-form-fields">' . $form . '</div>',
    'footer_html' => implode('', [
        '<div id="' . esc_attr($message_id) . '" class="daytidy-module-option-message"></div>',
        '<div class="wui-inline">',
        \DayTidy\Form::hidden([
            'name' => 'daytidy[module]',
            'value' => $module->key,
        ]),
        \DayTidy\Form::nonce('daytidy-save-module-options'),
        \DayTidy\Forms\Tags\Button::html([
            'label' => esc_html__('Close', 'daytidy'),
            'class' => 'wui-button wui-button--secondary ',
            'attributes' => [
                'data-wui-modal-close' => 1,
            ],
        ]),
        \DayTidy\Forms\Fields\Submit::html([
            'label' => esc_html__('Save', 'daytidy'),
            'class' => 'wui-button daytidy-form-submit',
        ]),
        '</div>',
    ]),
]) !!}
